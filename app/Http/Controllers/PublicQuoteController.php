<?php
namespace App\Http\Controllers;

use App\Models\{Quote, QuoteToken, QuoteEvent};
use Illuminate\Http\Request;

class PublicQuoteController extends Controller
{
    private function resolve(string $token): array {
        $t = QuoteToken::where('token', $token)->firstOrFail();
        $t->increment('viewed_count');
        if (! $t->viewed_first_at) $t->update(['viewed_first_at' => now()]);
        abort_unless($t->quote, 404); // the link of another company, or a quote that no longer exists
        $t->quote->load(['items.taxRate','serviceRequest.site','client']);
        return [$t->quote, $t];
    }

    public function show(string $token) {
        [$quote, $t] = $this->resolve($token);
        return view('public.quote', compact('quote', 't'));
    }

    public function pdf(string $token) {
        [$quote, $t] = $this->resolve($token);
        return \App\Services\Pdf\PdfResponse::inline(app(\App\Services\Pdf\PdfRenderer::class)->quote($quote), $quote->quote_number);
    }

    public function accept(Request $request, string $token) {
        [$quote, $t] = $this->resolve($token);

        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'confirmed' => 'required|accepted',
        ], [
            'name.required'      => 'Please enter your full name.',
            'confirmed.accepted' => 'Tick the box to confirm you are allowed to accept this quote.',
        ]);

        if (! in_array($quote->status, ['sent','accepted'])) {
            return back()->with('error', 'This quote cannot be accepted anymore.');
        }

        $quote->update([
            'status'              => 'accepted',
            'responded_at'        => now(),
            'responded_by_name'   => $data['name'],
            'responded_ip'        => $request->ip(),
        ]);
        $quote->serviceRequest->update(['status' => 'approved']);
        app(\App\Services\Sla\SlaClock::class)->startOnApproval($quote->serviceRequest->fresh());   // blueprint 7.1: acceptance starts the clock
        QuoteEvent::create([
            'tenant_id'   => $quote->tenant_id,
            'quote_id'    => $quote->id,
            'user_id'     => null,
            'type'        => 'accepted',
            'label'       => 'Accepted by '.$data['name'],
            'occurred_at' => now(),
        ]);

        return redirect()->route('public.quote.show', $token)->with('accepted', 1);
    }

    
    public function reject(Request $request, string $token) {
    [$quote, $t] = $this->resolve($token);

    $data = $request->validate([
        'name'   => 'required|string|max:150',
        'reason' => 'nullable|string|max:500',
    ]);

    $quote->update([
        'status'              => 'rejected',
        'responded_at'        => now(),
        'responded_by_name'   => $data['name'],
        'responded_ip'        => $request->ip(),
        'rejection_reason'    => $data['reason'] ?? null,
    ]);

    // Blueprint 7.1: Quoted -> Cancelled when the client rejects. Reason recorded.
    $sr = $quote->serviceRequest;
    if ($sr && $sr->status === 'quoted') {
        $fromStatus = $sr->status;
        $reason = 'Quote rejected by client (' . $data['name'] . ')'
            . (! empty($data['reason']) ? ': ' . $data['reason'] : '.');

        $sr->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $reason,
        ]);

        \App\Models\SrStatusHistory::log($sr, $fromStatus, 'cancelled', 'client', null, $reason);
    }

    QuoteEvent::create([
        'tenant_id'   => $quote->tenant_id,
        'quote_id'    => $quote->id,
        'user_id'     => null,
        'type'        => 'rejected',
        'label'       => 'Rejected by '.$data['name'],
        'occurred_at' => now(),
    ]);

    return redirect()->route('public.quote.show', $token)->with('rejected', 1);
}
}