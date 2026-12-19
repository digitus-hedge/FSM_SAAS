{{--
    The company office sidebar (design "Company admin"): brand, New request, a scrolling menu with collapsible
    groups, the user card with the dark/light switch, "Powered by aiywah". Same items and same permission checks as
    before; only the shape changed. Used by layouts/admin.blade.php, which sets $u, $isPlatform and the flags below.
--}}
@php
    use App\Services\Permissions\PermissionLevel as PL;

    // icon paths of the design
    $IC = [
        'home'  => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'bell'  => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"/>',
        'list'  => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'users' => '<path d="M16 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="3.5"/><path d="M21 20v-2a4 4 0 0 0-3-3.9M16 3.1a3.5 3.5 0 0 1 0 6.8"/>',
        'cal'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'bolt'  => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        'pen'   => '<path d="M4 20l1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L8 19z"/>',
        'file'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6"/>',
        'money' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/>',
        'card'  => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 11h18M7 15h3"/>',
        'bld'   => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>',
        'pin'   => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'box'   => '<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>',
        'tag'   => '<path d="M3 12V4h8l10 10-8 8zM7.5 8.5h.01"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'checklist' => '<path d="M4 6l2 2 3-3M4 14l2 2 3-3M12 7h8M12 15h8"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4L15 12l-3-3z"/>',
        'chart' => '<path d="M5 21V10M12 21V4M19 21v-8"/>',
        'key'   => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'star'  => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'lock'  => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'pause' => '<path d="M9 5v14M15 5v14"/>',
        'sun'   => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'  => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'plus'  => '<path d="M12 5v14M5 12h14"/>',
        'scan'  => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'chevd' => '<path d="M6 9l6 6 6-6"/>',
    ];
    $tn = \App\Models\Tenant::current();

    // a menu entry: [route, active pattern(s), icon, label, badge]
    $E = fn (string $route, $on, string $icon, string $label, $badge = null) => compact('route', 'on', 'icon', 'label', 'badge');
    $isOn = fn ($p) => request()->routeIs(...(array) $p);

    $groups = [];   // title => entries ; a null title is the unlabeled top
    $groups[''] = [];

    if ($isPlatform) {
        if ($u?->canDo('tenants.view')) {
            $groups[''][] = $E('admin.dashboard', 'admin.dashboard', 'bld', 'Workspaces');
        }
    } elseif ($isTL) {
        // Team Lead: the Field View screens of the team, in the office shell (permissions as before: own team only).
        $me = $u->id;
        $nNeeds = \App\Models\ServiceRequest::where('team_lead_user_id', $me)->whereIn('status', ['pending', 'approved'])->count();
        $nOver = \App\Models\GeofenceOverrideRequest::where('status', 'pending')->whereHas('serviceRequest', fn ($q) => $q->where('team_lead_user_id', $me))->count();
        $nConf = \App\Models\FieldEventLog::where('result', 'conflict_rejected')->whereNull('reviewed_at')->whereHas('serviceRequest', fn ($q) => $q->where('team_lead_user_id', $me))->count();
        $groups[''][] = $E('technician.team.desktop', 'technician.team.desktop', 'home', 'Dashboard');
        $groups[''][] = $E('notifications.index', 'notifications.*', 'bell', 'Notifications', $unreadTop ?: null);
        $groups['My team'] = [
            $E('technician.team.desktop.requests', 'technician.team.desktop.requests*', 'list', term_title('service_request'), $nNeeds ?: null),
            $E('technician.team.desktop.overrides', 'technician.team.desktop.overrides', 'shield', 'Overrides', $nOver ?: null),
            $E('technician.team.desktop.conflicts', 'technician.team.desktop.conflicts', 'clock', 'Field conflicts', $nConf ?: null),
        ];
    } elseif ($isTech) {
        // Field Technician: the wide-screen pages in the office shell (own jobs only; the phone pages keep the field layout).
        $nActive = \App\Models\ServiceRequest::where('assigned_tech_user_id', $u->id)->whereIn('status', ['assigned', 'in_progress'])->count();
        $groups[''][] = $E('technician.desk', 'technician.desk', 'home', 'My day');
        $groups[''][] = $E('technician.desk.jobs', 'technician.desk.jobs', 'list', 'My jobs', $nActive ?: null);
        if ($tn?->hasFeature('assets_full')) {
            $groups[''][] = $E('technician.scan.index', 'technician.scan.*', 'scan', 'Scan asset');
        }
        $groups[''][] = $E('notifications.index', 'notifications.*', 'bell', 'Notifications', $unreadTop ?: null);
        $groups[''][] = $E('technician.desk.profile', 'technician.desk.profile', 'user', 'Profile');
    } else {
        $groups[''][] = $E('tenant.dashboard', 'tenant.dashboard', 'home', 'Dashboard');
        $groups[''][] = $E('notifications.index', 'notifications.*', 'bell', 'Notifications', $unreadTop ?: null);

        // WORK
        $w = [];
        if (PL::canView($u, 'sr.qc')) {   // same permission as the route gate (level:sr.qc)
            $opsN = \App\Models\ServiceRequest::whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('sla_resolution_due_at')->where('sla_resolution_due_at', '<', now())->count();
            array_unshift($w, $E('admin.operations-queue.index', 'admin.operations-queue.*', 'bolt', 'Operations queue', $opsN ?: null));
        }
        if ($u?->canDo('sr.view')) {
            $openN = PL::canView($u, 'sr.view')
                ? \App\Services\Permissions\ServiceRequestAccess::narrowVisible(\App\Models\ServiceRequest::query()->whereNotIn('status', ['completed', 'cancelled']), $u)->count() : null;
            $w[] = $E('service-requests.index', 'service-requests.*', 'list', 'Service Requests', $openN ?: null);
        }
        if ($u?->canDo('sr.assign')) {
            $w[] = $E('dispatch.calendar', 'dispatch.calendar*', 'cal', 'Dispatch calendar');
            $w[] = $E('dispatch.workload', 'dispatch.workload', 'users', 'Technician workload');
            $w[] = $E('dispatch.time-off', 'dispatch.time-off*', 'clock', 'Time off');
        }
        if ($showWork && $w) { $groups['Work'] = $w; }

        // MONEY
        $m = [];
        if ($showMoney && PL::canChange($u, 'quote.manage')) {
            $m[] = $E('admin.quotes.index', 'admin.quotes.*', 'pen', 'Quotes');
        }
        if ($showMoney && $u->role?->code === 'company_admin') {
            $m[] = $E('admin.requests-review.index', 'admin.requests-review.*', 'file', 'Billing Requests');
        }
        if ($showMoney && in_array($u->role?->code, ['company_admin', 'finance'], true)) {
            $invN = \App\Models\Invoice::whereIn('status', ['draft', 'pending_approval'])->count();
            $m[] = $E('admin.invoices.index', 'admin.invoices.*', 'file', 'Invoices', $invN ?: null);
        }
        if ($showMoney && $u->role?->code === 'company_admin') {
            $expN = \App\Models\ServiceRequestExpense::where('approval_status', 'pending')->count();
            $m[] = $E('admin.expenses-review.index', 'admin.expenses-review.*', 'money', 'Expenses to review', $expN ?: null);
        }
        $__t = $u->tenant;
        if ($__t && ($u->canDo('payment.record') || $u->canDo('invoice.manage') || $u->canDo('invoice.approve')) && $__t->hasFeature('billing_full')) {
            $m[] = $E('admin.payments.index', 'admin.payments.*', 'card', 'Payments');
            $m[] = $E('admin.aging.index', 'admin.aging.*', 'clock', 'Aging');
        }
        if (PL::canView($u, 'quote.manage') && ! PL::canChange($u, 'quote.manage')) {
            $m[] = $E('admin.quotes.index', 'admin.quotes.*', 'pen', 'Quotes');
        }
        if ($m) { $groups['Money'] = $m; }

        // MASTER DATA
        if ($hasOps) {
            $d = [];
            if ($u->canDo('client.manage')) { $d[] = $E('admin.clients.index', 'admin.clients.*', 'bld', 'Clients'); }
            if ($u->canDo('site.manage')) { $d[] = $E('admin.sites.index', 'admin.sites.*', 'pin', 'Sites'); }
            if ($u->canDo('asset.view')) { $d[] = $E('admin.assets.index', 'admin.assets.*', 'box', term_title('asset')); }
            if ($showContracts) { $d[] = $E('admin.contracts.index', 'admin.contracts.*', 'file', term_title('contract')); }
            if ($u->canDo('category.manage')) { $d[] = $E('admin.service-categories.index', 'admin.service-categories.*', 'tag', 'Service Categories'); }
            if ($u->canDo('form.manage') && $tn?->hasFeature('forms')) { $d[] = $E('admin.checklists.index', 'admin.checklists.*', 'checklist', 'Checklists'); }
            if ($u->canDo('pm.view') && $tn?->hasFeature('pm_time')) { $d[] = $E('admin.maintenance.index', 'admin.maintenance.*', 'wrench', 'Maintenance'); }
            if ($u->canDo('vendor.manage') && $tn?->hasFeature('vendors')) { $d[] = $E('admin.vendors.index', 'admin.vendors.*', 'users', 'Vendors'); }
            if ($u->canDo('report.view') && $tn?->hasFeature('vendors')) { $d[] = $E('admin.vendor-spend.index', 'admin.vendor-spend.*', 'chart', 'Vendor spend'); }
            if ($u->canDo('report.view') && $tn?->hasFeature('reports_full') && \App\Services\Reports\ReportAccess::mayView($u)) { $d[] = $E('admin.reports.index', 'admin.reports.*', 'chart', 'Reports'); }
            if ($u->canDo('notification.manage')) { $d[] = $E('admin.summary-settings.index', 'admin.summary-settings.*', 'gear', 'Daily summaries'); }
            if ($u->canDo('workflow.manage')) { $d[] = $E('admin.approval-rules.index', 'admin.approval-rules.*', 'check', 'Approval rules'); }
            if ($u->canDo('category.manage')) { $d[] = $E('admin.team-lead-categories.index', 'admin.team-lead-categories.*', 'users', 'Team Lead categories'); }
            if ($d) { $groups['Master data'] = $d; }
        }

        // PEOPLE & ACCESS
        if ($hasPeople) {
            $pp = [];
            if ($u->canDo('user.manage')) { $pp[] = $E('tenant.users.index', 'tenant.users.*', 'users', 'Users'); }
            if ($u->canDo('role.manage')) { $pp[] = $E('tenant.roles.index', 'tenant.roles.*', 'key', 'Roles & permissions'); }
            if (PL::canView($u, 'notification.manage')) { $pp[] = $E('admin.message-log.index', 'admin.message-log.*', 'mail', 'Message log'); }
            if ($u->canDo('audit.view')) { $pp[] = $E('tenant.audit.index', 'tenant.audit.*', 'list', 'Audit trail'); }
            if ($pp) { $groups['People & access'] = $pp; }
        }

        // SETUP
        if ($hasSetup) {
            $s = [];
            $s[] = $E('admin.sla-policies.index', 'admin.sla-policies.*', 'shield', 'SLA policies');
            $s[] = $E('admin.tax-rates.index', 'admin.tax-rates.*', 'tag', 'Tax rates');
            $s[] = $E('admin.hold-reasons.index', 'admin.hold-reasons.*', 'pause', 'Hold reasons');
            $s[] = $E('admin.expense-categories.index', 'admin.expense-categories.*', 'money', 'Expense categories');
            $s[] = $E('admin.tenant-business-hours.index', 'admin.tenant-business-hours.*', 'clock', 'Business Hours and Holidays');
            if (PL::canView($u, 'vocabulary.manage')) { $s[] = $E('admin.terminology.index', 'admin.terminology.*', 'list', 'Terminology'); }
            $s[] = $E('admin.branding.index', ['admin.branding.index', 'admin.branding.logo*', 'admin.branding.update'], 'star', 'Branding');
            if (PL::canChange($u, 'settings.manage')) { $s[] = $E('admin.branding.documents', 'admin.branding.documents*', 'file', 'Document templates'); }
            $s[] = $E('admin.company-settings.index', 'admin.company-settings.*', 'bld', 'Company settings');
            if ($u->tenant?->hasFeature('multi_currency') && ($u->canDo('settings.manage') || $u->canDo('invoice.manage'))) { $s[] = $E('admin.currencies.index', 'admin.currencies.*', 'money', 'Currencies and rates'); }
            if ($u->tenant?->hasFeature('billing_full') && ($u->canDo('settings.manage') || $u->canDo('invoice.manage'))) { $s[] = $E('admin.reminder-settings.edit', 'admin.reminder-settings.*', 'bell', 'Overdue reminders'); }
            if ($u->role?->code === 'company_admin') { $s[] = $E('dispatch.settings', 'dispatch.settings*', 'cal', 'Dispatch settings'); }
            $s[] = $E('admin.usage.index', 'admin.usage.*', 'chart', 'Usage');
            $groups['Setup'] = $s;
        }
    }

    // ACCOUNT
    $groups['Account'] = [
        $E($isPlatform ? 'platform.two-factor.setup' : 'two-factor.setup', ['two-factor.*', 'platform.two-factor.*'], 'lock', ($u->two_factor_confirmed_at ?? false) ? 'Two-factor sign-in (on)' : 'Two-factor sign-in'),
        $E($isPlatform ? 'platform.profile.devices.index' : 'profile.devices.index', ['profile.devices.*', 'platform.profile.devices.*'], 'phone', 'Devices'),
    ];

    // which groups start open: the one holding the current page, and the two everyday groups
    $openByDefault = ['Work', 'Money', 'Account', 'My team'];
@endphp
<div class="side-backdrop" id="sideBackdrop"></div>
<nav class="side" id="side" aria-label="Main menu">
    <a href="{{ $brandHome }}" class="brand">
        <span class="lg2">@if ($coLogo)<img src="{{ $coLogo }}" alt="">@else{{ $coInit }}@endif</span>
        <span class="bt"><b>{{ $coName }}</b><small>{{ $brandRole }}</small></span>
    </a>
    @if (! $isPlatform && $isTL)
        <a href="{{ route('technician.team.desktop.requests.create') }}" class="nbtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $IC['plus'] !!}</svg>
            New {{ term('service_request') }}
        </a>
    @elseif (! $isPlatform && $isTech)
        @if ($tn?->hasFeature('assets_full'))
        <a href="{{ route('technician.scan.index') }}" class="nbtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $IC['scan'] !!}</svg>
            Scan asset
        </a>
        @endif
    @elseif (! $isPlatform && PL::canChange($u, 'sr.create'))
        <a href="{{ route('service-requests.create') }}" class="nbtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $IC['plus'] !!}</svg>
            New {{ term('service_request') }}
        </a>
    @endif

    <div class="znav" id="znav">
        @foreach ($groups as $title => $entries)
            @php
                $hasCurrent = collect($entries)->contains(fn ($e) => $isOn($e['on']));
                $open = $title === '' || $hasCurrent || in_array($title, $openByDefault, true);
            @endphp
            @if ($title !== '')
                <button type="button" class="ng zg {{ $open ? '' : 'cl' }}" data-g="{{ $title }}" data-cur="{{ $hasCurrent ? 1 : 0 }}" aria-expanded="{{ $open ? 'true' : 'false' }}">
                    {{ $title }}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $IC['chevd'] !!}</svg>
                </button>
            @endif
            <div class="ngi {{ $open ? '' : 'cl' }}" data-gi="{{ $title }}">
                @foreach ($entries as $e)
                    <a href="{{ route($e['route']) }}" class="ni {{ $isOn($e['on']) ? 'on' : '' }}" @if ($isOn($e['on'])) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $IC[$e['icon']] !!}</svg>
                        {{ $e['label'] }}
                        @if ($e['badge'])<em>{{ $e['badge'] > 99 ? '99+' : $e['badge'] }}</em>@endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="ucard">
        <span class="av3">{{ $myInit }}</span>
        <div class="meta">
            <b>{{ $u->name }}</b>
            <small>{{ $isPlatform ? ucfirst($u->platform_role ?? 'Admin') : ($u->role?->name ?? 'User') }}</small>
        </div>
        <button type="button" class="rb sm" id="modeBtn" title="Switch dark or light" aria-label="Switch dark or light"
                data-sun="{{ $IC['sun'] }}" data-moon="{{ $IC['moon'] }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $IC['moon'] !!}</svg>
        </button>
    </div>
    <div class="zpow">Powered by<i class="zlogo" role="img" aria-label="aiywah"></i></div>
</nav>
