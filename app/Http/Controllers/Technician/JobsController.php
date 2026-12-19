<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\ExpenseCategory;
use App\Models\GeofenceOverrideRequest;
use App\Models\HoldReason;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestExpense;
use App\Models\ServiceRequestPunch;
use App\Models\SrNote;
use App\Services\Dispatch\ClashCheck;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JobsController extends Controller
{
    private function authorizeTech(ServiceRequest $sr): void
    {
        $this->hideTradesOfOthers($sr);
        abort_unless((int) $sr->assigned_tech_user_id === (int) auth()->id(), 403);
    }

    /** MTR-05 / D6: a master, or a trade that is not yours, does not exist for a field user (404, not 403). */
    private function hideTradesOfOthers(ServiceRequest $sr): void
    {
        if ($sr->is_master_sr || $sr->parent_sr_id) {
            $mine = (int) $sr->assigned_tech_user_id === (int) auth()->id()
                || ($sr->team_lead_user_id && (int) $sr->team_lead_user_id === (int) auth()->id());
            abort_unless($mine && ! $sr->is_master_sr, 404);
        }
    }

    private function authorizeView(ServiceRequest $sr): void
{
    $this->hideTradesOfOthers($sr);
    $uid = auth()->id();
    $isAssignedTech = (int) $sr->assigned_tech_user_id === (int) $uid;
    $isOwnTeamLead  = $sr->team_lead_user_id && (int) $sr->team_lead_user_id === (int) $uid;

    abort_unless($isAssignedTech || $isOwnTeamLead, 403);
}
    private function alreadyApplied(int $srId, string $punchType, string $uuid): bool
    {
        return ServiceRequestPunch::where('service_request_id', $srId)
            ->where('punch_type', $punchType)
            ->where('client_event_uuid', $uuid)
            ->exists();
    }

    private function missingProof(ServiceRequest $sr): array
{
    $rules = is_array($sr->proof_rules_snapshot)
        ? $sr->proof_rules_snapshot
        : (json_decode($sr->proof_rules_snapshot ?? '', true) ?? []);

    $missing = [];

    if (! empty($rules['require_before_photo'])) {
        $has = Attachment::where('attachable_type', ServiceRequest::class)
            ->where('attachable_id', $sr->id)
            ->where('kind', 'before_photo')->exists();
        if (! $has) $missing[] = 'a before photo';
    }

    if (! empty($rules['require_after_photo'])) {
        $has = Attachment::where('attachable_type', ServiceRequest::class)
            ->where('attachable_id', $sr->id)
            ->where('kind', 'after_photo')->exists();
        if (! $has) $missing[] = 'an after photo';
    }

    if (! empty($rules['require_signature'])
        && ! $sr->customer_signature_attachment_id
        && ! $sr->signature_waiver_otp_id) {
        $missing[] = $sr->allow_signature_waiver
            ? 'a customer signature or a verified waiver code'
            : 'a customer signature';
    }

    return $missing;
}

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earth * $c;
    }

    private function approvedOverride(ServiceRequest $sr): ?GeofenceOverrideRequest
    {
        return GeofenceOverrideRequest::where('service_request_id', $sr->id)
            ->where('technician_user_id', auth()->id())
            ->where('status', 'approved')
            ->whereNull('used_punch_id')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))
            ->latest('id')->first();
    }

    private function evaluateGeofence(ServiceRequest $sr, array $data): array
    {
        $result = ['within' => true, 'block' => false, 'distance' => null, 'gps_status' => 'ok', 'message' => null, 'override' => null];

        if (empty($data['gps_lat']) || empty($data['gps_lng'])) {
            $result['gps_status'] = 'denied';
            if ($sr->enforce_geofence) {
                $result['block'] = true;
                $result['message'] = 'Location is required for this job. Enable location and try again.';
            }
            return $result;
        }

        if (! empty($data['gps_accuracy']) && $data['gps_accuracy'] > 150) {
            $result['gps_status'] = 'low_accuracy';
            if ($sr->enforce_geofence) {
                // An approved geofence override also covers a weak GPS signal.
                $override = $this->approvedOverride($sr);
                if ($override) {
                    $result['override'] = $override;
                    $result['within'] = false;
                    $site = $sr->site;
                    if ($site && $site->lat && $site->lng) {
                        $result['distance'] = (int) round($this->haversineMeters((float) $data['gps_lat'], (float) $data['gps_lng'], (float) $site->lat, (float) $site->lng));
                    }
                    return $result;
                }
                $result['block'] = true;
                $result['message'] = 'GPS signal is too weak (accuracy over 150m). Move to an open area and try again.';
            }
            return $result;
        }

        if (! $sr->enforce_geofence) {
            return $result;
        }

        $site = $sr->site;
        if (! $site || ! $site->lat || ! $site->lng) {
            return $result;
        }

        $distance = $this->haversineMeters((float) $data['gps_lat'], (float) $data['gps_lng'], (float) $site->lat, (float) $site->lng);
        $result['distance'] = (int) round($distance);
        $radius = $site->geofence_radius_meters ?? 150;

        if ($distance <= $radius) {
            return $result;
        }

        $result['within'] = false;

        $override = $this->approvedOverride($sr);

        if ($override) {
            $result['override'] = $override;
            return $result;
        }

        $result['block'] = true;
        $result['message'] = "You're {$result['distance']}m from the site (allowed: {$radius}m). Request a geofence override to continue.";
        return $result;
    }

    /**
     * Shared "my jobs" data for both the mobile Today view and the desktop Jobs
     * dashboard — same underlying lists, two different layouts.
     */
    public function index(Request $request)
    {
        $me = auth()->id();
        $now = now();
        $todayDate = $now->toDateString();

        $base = fn () => ServiceRequest::with(['client', 'site'])->where('assigned_tech_user_id', $me);

        $todayJobs = $base()
            ->whereIn('status', ['assigned', 'in_progress', 'rework', 'completed', 'cancelled'])
            ->where(function ($q) use ($todayDate, $now) {
                $q->whereDate('scheduled_eta_at', $todayDate)
                    ->orWhere('status', 'in_progress')
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereIn('status', ['assigned', 'rework'])->where('scheduled_eta_at', '<', $now);
                    });
            })
            ->get()
            ->sort(function ($a, $b) {
                $pa = $a->status === 'in_progress' ? 0 : 1;
                $pb = $b->status === 'in_progress' ? 0 : 1;
                if ($pa !== $pb) return $pa <=> $pb;
                return ($a->scheduled_eta_at ?? now()) <=> ($b->scheduled_eta_at ?? now());
            })
            ->values();

        $review = $base()
            ->where('status', 'pending_review')
            ->where('last_punch_out_at', '>', $now->copy()->subDay())
            ->orderByDesc('last_punch_out_at')
            ->get();

        $upcoming = $base()
            ->whereIn('status', ['assigned', 'rework'])
            ->whereDate('scheduled_eta_at', '>', $todayDate)
            ->orderBy('scheduled_eta_at')
            ->get();

        $todayIds = $todayJobs->pluck('id');
        $history = $base()
            ->whereIn('status', ['completed', 'cancelled'])
            ->whereNotIn('id', $todayIds)
            ->orderByDesc(DB::raw('COALESCE(last_punch_out_at, scheduled_eta_at)'))
            ->limit(30)
            ->get();

        $total = $todayJobs->count();
        $done = $todayJobs->where('status', 'completed')->count();
        $active = $todayJobs->where('status', 'in_progress')->count();
        $upcomingCount = max(0, $total - $done - $active);
        $progressPct = $total > 0 ? (int) round($done / $total * 100) : 0;

        $data = compact(
            'todayJobs', 'review', 'upcoming', 'history',
            'total', 'done', 'active', 'upcomingCount', 'progressPct'
        );

       return view('technician.jobs.index', $data);
    }

    public function all(Request $request)
    {
        $tab = $request->get('tab', 'active');
        $search = $request->get('q');

        $query = ServiceRequest::with(['client', 'site'])
            ->where('assigned_tech_user_id', auth()->id())
            ->search($search);

        $query = match ($tab) {
            'review' => $query->whereIn('status', ['pending_review', 'rework']),
            'done'   => $query->where('status', 'completed'),
            default  => $query->whereIn('status', ['assigned', 'in_progress']),
        };

        $jobs = $query->orderByDesc('scheduled_eta_at')->paginate(20)->withQueryString();

        return view('technician.jobs.all', compact('jobs', 'tab', 'search'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorizeView($serviceRequest);
        $serviceRequest->load(['client', 'site', 'holdReason']);
        $holdReasons = HoldReason::active()->orderBy('label')->get();
        $pendingOverride = GeofenceOverrideRequest::where('service_request_id', $serviceRequest->id)
            ->where('technician_user_id', auth()->id())
            ->latest('id')->first();
        $missingProof = $serviceRequest->status === 'in_progress' ? $this->missingProof($serviceRequest) : [];
        $blockers     = $serviceRequest->status === 'in_progress' ? app(\App\Services\Forms\Checklists::class)->blockers($serviceRequest) : [];
        $batchRows    = \App\Models\ServiceRequestAsset::where('service_request_id', $serviceRequest->id)->get();
        $hasChecklist = $serviceRequest->form_template_version_id && $batchRows->isEmpty() && app(\App\Services\Forms\FormTemplates::class)->enabled(\App\Models\Tenant::find($serviceRequest->tenant_id));

        return view('technician.jobs.show', compact('serviceRequest', 'holdReasons', 'pendingOverride', 'missingProof', 'blockers', 'batchRows', 'hasChecklist'));
    }

    /**
     * Null when $at is free of this technician's accepted jobs; otherwise a redirect back that names the clashing
     * jobs, offers the next free time and links to each clashing job's Reschedule form.
     */
    private function refuseClash(ServiceRequest $sr, Carbon $at, string $field)
    {
        $check   = app(ClashCheck::class);
        $clashes = $check->clashes((int) $sr->tenant_id, (int) $sr->assigned_tech_user_id, $at, $sr->id);
        if ($clashes->isEmpty()) {
            return null;
        }

        $first = $clashes->first();
        $free  = $check->nextFree((int) $sr->tenant_id, (int) $sr->assigned_tech_user_id, $at, $sr->id);

        return back()->withInput()
            ->withErrors([$field => 'That time clashes with job ' . $first->sr_number . ' at ' . Carbon::parse($first->scheduled_eta_at)->format('D, j M \a\t g:ia')
                . '. Choose another time, or change that job\'s time first.'])
            ->with('clashes', $check->describe($clashes))
            ->with('free_at', $free->format('Y-m-d\TH:i'));
    }

    /** JSON for the time picker: this technician's accepted jobs on the chosen day, flagged when they clash, and the next free time. */
    public function day(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        try {
            $at = Carbon::parse((string) $request->query('at'));
        } catch (\Throwable $e) {
            abort(422);
        }

        $check  = app(ClashCheck::class);
        $tenant = (int) $serviceRequest->tenant_id;
        $tech   = (int) $serviceRequest->assigned_tech_user_id;
        $jobs   = $check->dayJobs($tenant, $tech, $at, $serviceRequest->id);
        $clash  = $jobs->contains('clash', true);

        return response()->json([
            'jobs'    => $jobs->map(fn ($j) => $j + ['url' => route('technician.jobs.show', $j['id']) . '#reschedule'])->values(),
            'clash'   => $clash,
            'free_at' => $clash ? $check->nextFree($tenant, $tech, $at, $serviceRequest->id)->format('Y-m-d\TH:i') : null,
        ]);
    }

    public function accept(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate(['arrival_time' => ['nullable', 'date']]);

        if ($serviceRequest->tech_accepted_at) {
            return back()->with('success', 'Job accepted.');
        }

        $at = ! empty($data['arrival_time']) ? Carbon::parse($data['arrival_time']) : $serviceRequest->scheduled_eta_at;
        if ($at) {
            if ($refused = $this->refuseClash($serviceRequest, Carbon::parse($at), 'arrival_time')) {
                return $refused;
            }
            // A changed time is recorded like any technician reschedule.
            $old = $serviceRequest->scheduled_eta_at;
            if (! empty($data['arrival_time']) && (! $old || ! Carbon::parse($old)->equalTo($at))) {
                DB::table('sr_reschedules')->insert([
                    'tenant_id'              => $serviceRequest->tenant_id,
                    'service_request_id'     => $serviceRequest->id,
                    'previous_eta_at'        => $old,
                    'new_eta_at'             => $at,
                    'reason'                 => 'Time chosen when accepting',
                    'source'                 => 'technician_request',
                    'rescheduled_by_user_id' => auth()->id(),
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ]);
                $serviceRequest->update(['scheduled_eta_at' => $at]);
            }
        }

        $serviceRequest->update(['tech_accepted_at' => now()]);
        return back()->with('success', 'Job accepted.');
    }

    public function changeTime(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate([
            'new_eta_at' => ['required', 'date'],
            'reason'     => ['nullable', 'string', 'max:255'],
        ]);

        if ($refused = $this->refuseClash($serviceRequest, Carbon::parse($data['new_eta_at']), 'new_eta_at')) {
            return $refused;
        }

        DB::table('sr_reschedules')->insert([
            'tenant_id'              => $serviceRequest->tenant_id,
            'service_request_id'     => $serviceRequest->id,
            'previous_eta_at'        => $serviceRequest->scheduled_eta_at,
            'new_eta_at'             => $data['new_eta_at'],
            'reason'                 => $data['reason'] ?? null,
            'source'                 => 'technician_request',
            'rescheduled_by_user_id' => auth()->id(),
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);

        $serviceRequest->update(['scheduled_eta_at' => $data['new_eta_at']]);

        return back()->with('success', 'Time updated.');
    }

    public function punchIn(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);

        $data = $request->validate([
            'client_event_uuid' => ['required', 'uuid'],
            'gps_lat'            => ['nullable', 'numeric'],
            'gps_lng'            => ['nullable', 'numeric'],
            'gps_accuracy'       => ['nullable', 'numeric'],
        ]);

        if ($this->alreadyApplied($serviceRequest->id, 'punch_in', $data['client_event_uuid'])) {
            return back()->with('success', 'Already punched in.');
        }

        if ($serviceRequest->status === 'in_progress' && ! $serviceRequest->is_on_hold) {
            return back()->withErrors(['identifier' => 'Already punched in.']);
        }

        $geo = $this->evaluateGeofence($serviceRequest, $data);
        if ($geo['block']) {
            return back()->withErrors(['identifier' => $geo['message']])
                ->with('last_gps', [
                    'lat'      => $data['gps_lat'] ?? null,
                    'lng'      => $data['gps_lng'] ?? null,
                    'accuracy' => $data['gps_accuracy'] ?? null,
                ]);
        }

        $punch = ServiceRequestPunch::create([
            'tenant_id'                     => $serviceRequest->tenant_id,
            'service_request_id'           => $serviceRequest->id,
            'technician_user_id'            => auth()->id(),
            'client_event_uuid'             => $data['client_event_uuid'],
            'punch_type'                    => 'punch_in',
            'recorded_at_device'            => now(),
            'synced_to_server_at'           => now(),
            'is_offline_sync'               => false,
            'clock_drift_seconds'           => 0,
            'gps_lat'                       => $data['gps_lat'] ?? null,
            'gps_lng'                       => $data['gps_lng'] ?? null,
            'gps_accuracy_meters'           => $data['gps_accuracy'] ?? null,
            'gps_status'                    => $geo['gps_status'],
            'site_distance_meters'          => $geo['distance'],
            'is_within_geofence'            => $geo['within'],
            'geofence_override_reason'      => $geo['override']?->reason,
            'geofence_override_by_user_id'  => $geo['override']?->decided_by_user_id,
            'sync_status'                   => 'synced',
            'device_info'                   => substr((string) $request->userAgent(), 0, 255),
        ]);

        if ($geo['override']) {
            $geo['override']->update(['used_punch_id' => $punch->id, 'status' => 'used']);
        }

        $earlyWarning = null;
        if ($serviceRequest->scheduled_eta_at
            && now()->lt($serviceRequest->scheduled_eta_at->copy()->startOfDay())) {
            $earlyWarning = "Heads up: {$serviceRequest->sr_number} is scheduled for "
                . $serviceRequest->scheduled_eta_at->format('d M Y') . " — you're punching in early.";
        }

        $serviceRequest->update([
            'status'            => 'in_progress',
            'first_punch_in_at' => $serviceRequest->first_punch_in_at ?? now(),
            'is_on_hold'         => false,
        ]);

        $response = back()->with('success', 'Punched in.');
        return $earlyWarning ? $response->with('warning', $earlyWarning) : $response;
    }

    public function hold(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);

        $data = $request->validate([
            'client_event_uuid' => ['required', 'uuid'],
            'hold_reason_id'     => ['required', 'exists:hold_reasons,id'],
            'note'               => ['nullable', 'string', 'max:255'],
        ]);

        if ($this->alreadyApplied($serviceRequest->id, 'hold_start', $data['client_event_uuid'])) {
            return back()->with('success', 'Already on hold.');
        }

        $reason = HoldReason::findOrFail($data['hold_reason_id']);
        if ($reason->requires_note && blank($data['note'] ?? null)) {
            return back()->withErrors(['identifier' => 'This hold reason requires a note.']);
        }

        if ($serviceRequest->status !== 'in_progress' || $serviceRequest->is_on_hold) {
            return back()->withErrors(['identifier' => 'Job is not in progress.']);
        }

        ServiceRequestPunch::create([
            'tenant_id'            => $serviceRequest->tenant_id,
            'service_request_id'  => $serviceRequest->id,
            'technician_user_id'  => auth()->id(),
            'client_event_uuid'   => $data['client_event_uuid'],
            'punch_type'           => 'hold_start',
            'hold_reason_id'       => $reason->id,
            'recorded_at_device'   => now(),
            'synced_to_server_at'  => now(),
            'is_offline_sync'      => false,
            'sync_status'          => 'synced',
            'conflict_note'        => $data['note'] ?? null,
            'device_info'          => substr((string) $request->userAgent(), 0, 255),
        ]);

        $serviceRequest->update([
            'is_on_hold'              => true,
            'current_hold_reason_id'  => $reason->id,
            'hold_started_at'         => now(),
        ]);

        // blueprint 7.1: the SLA pauses only for a hold reason that says so
        if ($reason->pauses_sla) {
            app(\App\Services\Sla\SlaClock::class)->pause($serviceRequest);
        }

        return back()->with('success', 'Job put on hold.');
    }

    public function resume(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate(['client_event_uuid' => ['required', 'uuid']]);

        if ($this->alreadyApplied($serviceRequest->id, 'hold_resume', $data['client_event_uuid'])) {
            return back()->with('success', 'Already resumed.');
        }

        if (! $serviceRequest->is_on_hold) {
            return back()->withErrors(['identifier' => 'Job is not on hold.']);
        }

        $holdMinutes = $serviceRequest->hold_started_at ? $serviceRequest->hold_started_at->diffInMinutes(now()) : 0;

        ServiceRequestPunch::create([
            'tenant_id'            => $serviceRequest->tenant_id,
            'service_request_id'  => $serviceRequest->id,
            'technician_user_id'  => auth()->id(),
            'client_event_uuid'   => $data['client_event_uuid'],
            'punch_type'           => 'hold_resume',
            'recorded_at_device'   => now(),
            'synced_to_server_at'  => now(),
            'is_offline_sync'      => false,
            'sync_status'          => 'synced',
        ]);

        $serviceRequest->update([
            'is_on_hold'              => false,
            'current_hold_reason_id'  => null,
            'hold_started_at'         => null,
            'total_hold_minutes'      => $serviceRequest->total_hold_minutes + $holdMinutes,
        ]);

        // the due times move out by the time that was left when the SLA paused (does nothing when the hold did not pause it)
        app(\App\Services\Sla\SlaClock::class)->resume($serviceRequest->fresh());

        return back()->with('success', 'Resumed.');
    }

    public function punchOut(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);

        $data = $request->validate([
            'client_event_uuid' => ['required', 'uuid'],
            'gps_lat'            => ['nullable', 'numeric'],
            'gps_lng'            => ['nullable', 'numeric'],
            'gps_accuracy'       => ['nullable', 'numeric'],
        ]);

        if ($this->alreadyApplied($serviceRequest->id, 'punch_out', $data['client_event_uuid'])) {
            return redirect()->route('technician.jobs.mobile')->with('success', 'Already punched out.');
        }

        if ($serviceRequest->status !== 'in_progress') {
            return back()->withErrors(['identifier' => 'Job is not in progress.']);
        }
       
        if ($serviceRequest->is_on_hold) {
            return back()->withErrors(['identifier' => 'Resume the job before punching out.']);
        }

        // FRM-05 / BAT-03: the checklist and the batch join the proof lock.
        $blockers = app(\App\Services\Forms\Checklists::class)->blockers($serviceRequest);
        if ($blockers) {
            return back()->withErrors(['identifier' => $blockers[0]]);
        }

        $missing = $this->missingProof($serviceRequest);
        if ($missing) {
            return back()->withErrors([
                'identifier' => 'Before punching out, add: ' . implode(', ', $missing) . '.',
            ]);
        }

        $geo = $this->evaluateGeofence($serviceRequest, $data);
        if ($geo['block']) {
            return back()->withErrors(['identifier' => $geo['message']]);
        }

        $punch = ServiceRequestPunch::create([
            'tenant_id'              => $serviceRequest->tenant_id,
            'service_request_id'    => $serviceRequest->id,
            'technician_user_id'    => auth()->id(),
            'client_event_uuid'     => $data['client_event_uuid'],
            'punch_type'             => 'punch_out',
            'recorded_at_device'     => now(),
            'synced_to_server_at'    => now(),
            'is_offline_sync'        => false,
            'gps_lat'                => $data['gps_lat'] ?? null,
            'gps_lng'                => $data['gps_lng'] ?? null,
            'gps_accuracy_meters'    => $data['gps_accuracy'] ?? null,
            'gps_status'             => $geo['gps_status'],
            'site_distance_meters'   => $geo['distance'],
            'is_within_geofence'     => $geo['within'],
            'geofence_override_reason'     => $geo['override']?->reason,
            'geofence_override_by_user_id' => $geo['override']?->decided_by_user_id,
            'sync_status'            => 'synced',
            'device_info'            => substr((string) $request->userAgent(), 0, 255),
        ]);

        if ($geo['override']) {
            $geo['override']->update(['used_punch_id' => $punch->id, 'status' => 'used']);
        }

        $workMinutes = $serviceRequest->first_punch_in_at
            ? $serviceRequest->first_punch_in_at->diffInMinutes(now()) - $serviceRequest->total_hold_minutes
            : 0;

        $serviceRequest->update([
            'status'             => 'pending_review',
            'last_punch_out_at'  => now(),
            'total_work_minutes' => max(0, $workMinutes),
        ]);

        app(\App\Services\Forms\BatchService::class)->onPunchedOut($serviceRequest);   // D26

        return redirect()->route('technician.jobs.show', $serviceRequest)->with('success', 'Punched out. Job sent for review.');
    }

        public function requestGeofenceOverride(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);

        $data = $request->validate([
            'client_event_uuid' => ['required', 'uuid'],
            'reason'              => ['required', 'string', 'max:255'],
            'gps_lat'             => ['nullable', 'numeric'],
            'gps_lng'             => ['nullable', 'numeric'],
            'gps_accuracy'        => ['nullable', 'numeric'],
            'photo'               => ['nullable', 'image', 'max:10240'],
        ]);

        $photoAttachmentId = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store("sr/{$serviceRequest->id}/attachments", 'public');
            $photoAttachmentId = Attachment::create([
                'tenant_id'            => $serviceRequest->tenant_id,
                'attachable_type'      => ServiceRequest::class,
                'attachable_id'        => $serviceRequest->id,
                'kind'                  => 'sr_attachment',
                'storage_path'          => $path,
                'original_name'         => $request->file('photo')->getClientOriginalName(),
                'mime_type'             => $request->file('photo')->getMimeType(),
                'size_bytes'            => $request->file('photo')->getSize(),
                'captured_at'           => now(),
                'gps_lat'               => $data['gps_lat'] ?? null,
                'gps_lng'               => $data['gps_lng'] ?? null,
                'uploaded_by_user_id'   => auth()->id(),
                'client_event_uuid'     => $data['client_event_uuid'],
            ])->id;
        }

        $distance = null;
        if (! empty($data['gps_lat']) && ! empty($data['gps_lng']) && $serviceRequest->site?->lat && $serviceRequest->site?->lng) {
            $distance = (int) round($this->haversineMeters(
                (float) $data['gps_lat'], (float) $data['gps_lng'],
                (float) $serviceRequest->site->lat, (float) $serviceRequest->site->lng
            ));
        }

        GeofenceOverrideRequest::create([
            'tenant_id'              => $serviceRequest->tenant_id,
            'service_request_id'    => $serviceRequest->id,
            'technician_user_id'    => auth()->id(),
            'client_event_uuid'     => $data['client_event_uuid'],
            'reason'                 => $data['reason'],
            'photo_attachment_id'    => $photoAttachmentId,
            'requested_at_device'    => now(),
            'gps_lat'                => $data['gps_lat'] ?? null,
            'gps_lng'                => $data['gps_lng'] ?? null,
            'gps_accuracy_meters'    => $data['gps_accuracy'] ?? null,
            'site_distance_meters'   => $distance,
            'status'                 => 'pending',
            'valid_until'            => now()->addHours(2),
        ]);

        return back()->with('success', 'Override requested. Notification to your manager isn\'t wired up yet — ask them to check it on their end.');
    }

    public function photos(ServiceRequest $serviceRequest)
    {
        $this->authorizeView($serviceRequest);
        $photos = Attachment::where('attachable_type', ServiceRequest::class)
            ->where('attachable_id', $serviceRequest->id)
            ->whereIn('kind', ['before_photo', 'after_photo'])
            ->orderByDesc('id')->get();

        return view('technician.jobs.photos', compact('serviceRequest', 'photos'));
    }

        public function storePhoto(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate([
            'photo'    => ['required', 'image', 'max:10240'],
            'category' => ['required', 'in:before_photo,after_photo'],
        ]);

        $path = $request->file('photo')->store("sr/{$serviceRequest->id}/attachments", 'public');

        Attachment::create([
            'tenant_id'           => $serviceRequest->tenant_id,
            'attachable_type'     => ServiceRequest::class,
            'attachable_id'       => $serviceRequest->id,
            'kind'                 => $data['category'],
            'storage_path'         => $path,
            'original_name'        => $request->file('photo')->getClientOriginalName(),
            'mime_type'             => $request->file('photo')->getMimeType(),
            'size_bytes'            => $request->file('photo')->getSize(),
            'captured_at'           => now(),
            'uploaded_by_user_id'   => auth()->id(),
            'client_event_uuid'     => (string) Str::uuid(),
        ]);

        return back()->with('success', 'Photo added.');
    }

    public function deletePhoto(ServiceRequest $serviceRequest, Attachment $attachment)
    {
        $this->authorizeTech($serviceRequest);
        abort_unless($attachment->attachable_type === ServiceRequest::class && $attachment->attachable_id === $serviceRequest->id, 404);
        $attachment->deleteWithFile();

        return back()->with('success', 'Photo removed.');
    }

    public function notes(ServiceRequest $serviceRequest)
    {
        $this->authorizeView($serviceRequest);
        $notes = SrNote::where('service_request_id', $serviceRequest->id)->with('user')->orderByDesc('id')->get();

        return view('technician.jobs.notes', compact('serviceRequest', 'notes'));
    }

    public function storeNote(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate([
            'body'       => ['required', 'string', 'max:2000'],
            'visibility' => ['required', 'in:internal,client_visible'],
        ]);

        SrNote::create([
            'tenant_id'           => $serviceRequest->tenant_id,
            'service_request_id' => $serviceRequest->id,
            'user_id'              => auth()->id(),
            'visibility'            => $data['visibility'],
            'source'                => 'user',
            'body'                  => $data['body'],
        ]);

        return back()->with('success', 'Note added.');
    }

    /** VND-03 / D10: a vendor technician logs expenses only once an admin has switched it on for them. */
    private function mayLogExpenses(): void
    {
        abort_unless((bool) (auth()->user()->may_log_expenses ?? true), 403, 'Your company has not allowed you to log expenses.');
    }

    public function expenses(ServiceRequest $serviceRequest)
    {
        $this->authorizeView($serviceRequest);
        $expenses = ServiceRequestExpense::where('service_request_id', $serviceRequest->id)->with('category')->orderByDesc('id')->get();

        return view('technician.jobs.expenses', compact('serviceRequest', 'expenses'));
    }

    public function createExpense(ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $this->mayLogExpenses();
        $categories = ExpenseCategory::active()->orderBy('name')->get();

        return view('technician.jobs.expense_create', compact('serviceRequest', 'categories'));
    }

    public function storeExpense(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $this->mayLogExpenses();

        $data = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'description'           => ['required', 'string', 'max:255'],
            'quantity'               => ['required', 'numeric', 'min:0.01'],
            'unit_rate'              => ['nullable', 'numeric', 'min:0'],
        ]);

        $category = ExpenseCategory::findOrFail($data['expense_category_id']);

        $request->validate([
            'receipt' => [$category->requires_receipt ? 'required' : 'nullable', 'image', 'max:10240'],
        ]);

        $unitRate = $data['unit_rate'] ?? $category->default_unit_rate ?? 0;
        $total = round($data['quantity'] * $unitRate, 2);

        $receiptId = null;
        if ($request->hasFile('receipt')) {
            $path = $request->file('receipt')->store("sr/{$serviceRequest->id}/attachments", 'public');
            $receiptId = Attachment::create([
                'tenant_id'            => $serviceRequest->tenant_id,
                'attachable_type'      => ServiceRequest::class,
                'attachable_id'        => $serviceRequest->id,
                'kind'                  => 'receipt',
                'storage_path'          => $path,
                'original_name'         => $request->file('receipt')->getClientOriginalName(),
                'mime_type'             => $request->file('receipt')->getMimeType(),
                'size_bytes'            => $request->file('receipt')->getSize(),
                'captured_at'           => now(),
                'uploaded_by_user_id'   => auth()->id(),
                'client_event_uuid'     => (string) Str::uuid(),
            ])->id;
        }

        ServiceRequestExpense::create([
            'tenant_id'              => $serviceRequest->tenant_id,
            'service_request_id'    => $serviceRequest->id,
            'logged_by_user_id'      => auth()->id(),
            'client_event_uuid'      => (string) Str::uuid(),
            'vendor_id'              => auth()->user()->vendor_id,   // D11: vendor spend is reported apart
            'expense_category_id'    => $category->id,
            'description'             => $data['description'],
            'quantity'                => $data['quantity'],
            'unit_rate'               => $unitRate,
            'total_amount'            => $total,
            'is_billable_to_client'   => $category->is_billable_default,
            'receipt_attachment_id'   => $receiptId,
            'approval_status'         => 'pending',
            'created_at'              => now(),
        ]);

        return redirect()->route('technician.jobs.expenses', $serviceRequest)->with('success', 'Expense logged.');
    }

    public function signature(ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        return view('technician.jobs.signature', compact('serviceRequest'));
    }

    public function storeSignature(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeTech($serviceRequest);
        $data = $request->validate([
            'signature_png' => ['required', 'string'],
            'signer_name'    => ['required', 'string', 'max:150'],
            'signer_phone'   => ['nullable', 'string', 'max:40'],
            'gps_lat'        => ['nullable', 'numeric'],
            'gps_lng'        => ['nullable', 'numeric'],
        ]);

        $raw = $data['signature_png'];
        if (str_contains($raw, ',')) {
            $raw = substr($raw, strpos($raw, ',') + 1);
        }
        $binary = base64_decode($raw);
        if ($binary === false) {
            return back()->withErrors(['identifier' => 'Could not read the signature. Please try again.']);
        }

        $path = "sr/{$serviceRequest->id}/attachments/signature-" . time() . '.png';
        Storage::disk('public')->put($path, $binary);

        $attachment = Attachment::create([
            'tenant_id'           => $serviceRequest->tenant_id,
            'attachable_type'     => ServiceRequest::class,
            'attachable_id'       => $serviceRequest->id,
            'kind'                 => 'signature',
            'storage_path'         => $path,
            'original_name'        => 'signature.png',
            'mime_type'             => 'image/png',
            'size_bytes'            => strlen($binary),
            'captured_at'           => now(),
            'gps_lat'               => $data['gps_lat'] ?? null,
            'gps_lng'               => $data['gps_lng'] ?? null,
            'uploaded_by_user_id'   => auth()->id(),
            'client_event_uuid'     => (string) Str::uuid(),
        ]);

        $serviceRequest->update([
            'customer_signer_name'              => $data['signer_name'],
            'customer_signer_phone'             => $data['signer_phone'] ?? null,
            'customer_signature_attachment_id'  => $attachment->id,
            'signature_gps_lat'                  => $data['gps_lat'] ?? null,
            'signature_gps_lng'                  => $data['gps_lng'] ?? null,
            'signed_at'                          => now(),
        ]);

        return redirect()->route('technician.jobs.show', $serviceRequest)->with('success', 'Signature captured.');
    }

    public function liveCounts()
    {
        $me = auth()->id();
        return response()->json([
            'today'  => ServiceRequest::where('assigned_tech_user_id', $me)->whereDate('scheduled_eta_at', now()->toDateString())->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'active' => ServiceRequest::where('assigned_tech_user_id', $me)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'review' => ServiceRequest::where('assigned_tech_user_id', $me)->whereIn('status', ['pending_review', 'rework'])->count(),
        ]);
    }

    /**
     * Wide-screen home of the technician (Role-Dashboards 5.5): today's jobs, the job in progress, the next job and the
     * figures of spec 5.5 only. The phone Today page (`index`) is unchanged.
     */
    public function desk()
    {
        $u = auth()->user();
        $me = $u->id;
        $now = now();
        $mine = fn () => ServiceRequest::with(['client', 'site'])->where('assigned_tech_user_id', $me);

        $todayJobs = $mine()
            ->whereIn('status', ['assigned', 'in_progress', 'rework', 'completed', 'cancelled'])
            ->where(function ($q) use ($now) {
                $q->whereDate('scheduled_eta_at', $now->toDateString())
                    ->orWhere('status', 'in_progress')
                    ->orWhere(fn ($q2) => $q2->whereIn('status', ['assigned', 'rework'])->where('scheduled_eta_at', '<', $now));
            })
            ->get()
            ->sortBy(fn ($j) => $j->scheduled_eta_at?->timestamp ?? PHP_INT_MAX)
            ->values();

        $inProgress = $mine()->where('status', 'in_progress')->orderBy('first_punch_in_at')->first();
        $next = $mine()->whereIn('status', ['assigned', 'rework'])->whereNotNull('scheduled_eta_at')
            ->where('scheduled_eta_at', '>=', $now->copy()->subHours(2))->orderBy('scheduled_eta_at')->first();

        $done = $todayJobs->where('status', 'completed')->count();
        $total = $todayJobs->count();
        $toAccept = $mine()->whereIn('status', ['assigned', 'rework'])->whereNull('tech_accepted_at')->count();
        $review = $mine()->where('status', 'pending_review')->count();
        $urgent = $mine()->whereIn('status', ['assigned', 'in_progress', 'rework'])->whereIn('priority', ['emergency', 'critical'])
            ->orderBy('sla_resolution_due_at')->get();

        $weekDone = $mine()->where('status', 'completed')->where('completed_at', '>=', $now->copy()->startOfWeek())->count();
        $from30 = $now->copy()->subDays(30);
        $sla = (new \App\Services\Dashboard\SlaFigures((int) $u->tenant_id, fn ($q) => $q->where('assigned_tech_user_id', $me)))
            ->resolution($from30, $now);
        $ratings = ServiceRequest::where('assigned_tech_user_id', $me)->where('status', 'completed')
            ->where('completed_at', '>=', $from30)->whereNotNull('client_star_rating');
        $ratingCount = (clone $ratings)->count();
        $ratingAvg = $ratingCount ? round((float) (clone $ratings)->avg('client_star_rating'), 1) : null;
        $expensesWaiting = $u->may_log_expenses
            ? ServiceRequestExpense::where('logged_by_user_id', $me)->where('approval_status', 'pending')->count() : null;

        return view('technician.jobs.desk', compact(
            'todayJobs', 'inProgress', 'next', 'done', 'total', 'toAccept', 'review', 'urgent',
            'weekDone', 'sla', 'ratingAvg', 'ratingCount', 'expensesWaiting'
        ));
    }

    /** Wide-screen "My jobs": the same tabs and search as the phone list, with the count of each tab. */
    public function deskJobs(Request $request)
    {
        $tab = in_array($request->get('tab'), ['active', 'review', 'done'], true) ? $request->get('tab') : 'active';
        $search = $request->get('q');
        $mine = fn () => ServiceRequest::with(['client', 'site'])->where('assigned_tech_user_id', auth()->id());

        $statuses = ['active' => ['assigned', 'in_progress'], 'review' => ['pending_review', 'rework'], 'done' => ['completed']];
        $counts = [];
        foreach ($statuses as $k => $st) {
            $counts[$k] = $mine()->whereIn('status', $st)->count();
        }

        $jobs = $mine()->search($search)->whereIn('status', $statuses[$tab])
            ->orderByDesc('scheduled_eta_at')->paginate(20)->withQueryString();

        return view('technician.jobs.desk-jobs', compact('jobs', 'tab', 'search', 'counts'));
    }

    public function deskProfile()
    {
        return view('technician.jobs.desk-profile', ['user' => auth()->user()]);
    }

    public function profile()
    {
        return view('technician.jobs.profile', ['user' => auth()->user()]);
    }

    public function notifications()
    {
        return view('technician.jobs.notifications');
    }
}