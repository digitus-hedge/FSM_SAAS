@extends('layouts.admin')
@section('title', $user ? 'Edit user' : 'Add user')
@section('content')
@php
    $clients = $clients ?? collect();
    $teamLeads = $teamLeads ?? collect();
    $clientRoleCodes = $clientRoleCodes ?? ['client_user', 'client_admin', 'client_viewer'];
@endphp
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:640px}
  .xform .xf{margin-bottom:16px}
  .xform .xf>label .hint{font-weight:400;color:var(--muted);font-size:12px}
  .xcb{background:var(--fill2);border:1px solid var(--ln);border-radius:12px;padding:14px 14px 2px;margin-bottom:16px}
  .xform input[readonly]{background:var(--field);color:var(--muted)}
  .xform .perm-row{display:flex;align-items:center;gap:10px;margin-bottom:10px;font:500 13px var(--font-body);color:var(--ink)}
  .xform .perm-row .perm-end{width:150px;height:34px;font-size:12px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap;padding-top:18px;margin-top:6px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $user ? 'Edit user' : 'Add user' }}</h1>
    <div class="xsub">
    @if ($user)
        Update {{ $user->name }}'s details. Email and phone must stay unique in this company.
    @else
        Email and phone are both optional individually, but at least one must be unique in this company — a client login always needs an email.
    @endif
    </div>
  </div>
  <div class="xacts">
    <a href="{{ route('tenant.users.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST" action="{{ $user ? route('tenant.users.update', $user) : route('tenant.users.store') }}" class="xc xform" id="user-form">
    @csrf
    @if ($user)
        @method('PUT')
    @endif

    <div class="xf">
        <label for="field-name">Full name</label>
        <input name="name" id="field-name" class="xin" value="{{ old('name', $user?->name) }}" required autofocus>
        @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="field-email">Email <span class="hint" id="email-hint" style="font-weight:400">(or leave blank if phone-only)</span></label>
        <input type="email" name="email" id="field-email" class="xin" value="{{ old('email', $user?->email) }}">
        @error('email') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="field-phone">Phone <span class="hint" style="font-weight:400">(country code first, e.g. +971501234567)</span></label>
        <input
            type="tel"
            inputmode="tel"
            pattern="[0-9+\-\s()]*"
            oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')"
            name="phone"
            id="field-phone"
            class="xin"
            value="{{ old('phone', $user?->phone) }}">
        @error('phone') <small class="er">{{ $message }}</small> @enderror
    </div>

    @if ($user)
        <div class="xf">
            <label for="field-code">Employee code</label>
            <input type="text" id="field-code" class="xin" value="{{ $user->employee_code }}" readonly>
            <small>Generated automatically. It can't be changed here.</small>
        </div>
    @endif

    <div class="xf">
        <label for="role_id">Role</label>
        <select name="role_id" id="role_id" class="xin" required>
            <option value="">— choose a role —</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" data-code="{{ $role->code }}"
                    @selected((string) old('role_id', $user?->role_id) === (string) $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        @error('role_id') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xcb" id="client-field" style="display:none">
        <div class="xf">
            <label for="client_id">Client company</label>
            <select name="client_id" id="client_id" class="xin">
                <option value="">— choose a client company —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}"
                        @selected((string) old('client_id', $user?->client_id) === (string) $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
            <small>This login only sees that company's service requests and invoices in the client portal.</small>
            @error('client_id') <small class="er">{{ $message }}</small> @enderror
            @if ($clients->isEmpty())
                <small style="color:var(--amber)">No client companies yet. Add one under Master data → Clients first.</small>
            @endif
        </div>
    </div>

    @if (\App\Services\Permissions\PermissionLevel::isFull(auth()->user(), 'vendor.manage') && \App\Models\Tenant::current()?->hasFeature('vendors'))
    <div class="xcb" id="vendor-field">
        <div class="xf">
            <label for="vendor_id">Belongs to vendor</label>
            <select name="vendor_id" id="vendor_id" class="xin">
                <option value="">— our own staff —</option>
                @foreach (\App\Models\Vendor::active()->orderBy('name')->get() as $v)
                    <option value="{{ $v->id }}" @selected((string) old('vendor_id', $user?->vendor_id) === (string) $v->id)>{{ $v->name }}</option>
                @endforeach
            </select>
            <small>For a technician who works for a subcontractor. They see only their own jobs and no prices.</small>
            <label class="xchk" style="margin-top:8px;align-items:center"><input type="hidden" name="may_log_expenses" value="0">
                <input type="checkbox" name="may_log_expenses" value="1" @checked(old('may_log_expenses', $user?->may_log_expenses ?? true))> May log expenses</label>
        </div>
    </div>
    @endif

    <div class="xcb" id="team-lead-field" style="display:none">
        <div class="xf">
            <label for="team_lead_id">Team lead</label>
            <select name="team_lead_id" id="team_lead_id" class="xin">
                <option value="">— no team lead —</option>
                @foreach ($teamLeads as $lead)
                    <option value="{{ $lead->id }}"
                        @selected((string) old('team_lead_id', $user?->team_lead_id) === (string) $lead->id)>{{ $lead->name }}</option>
                @endforeach
            </select>
            <small>Puts this technician on that team lead's crew — their Team Lead view (Home, Requests, Overrides, Field conflicts) includes this technician's jobs.</small>
            @error('team_lead_id') <small class="er">{{ $message }}</small> @enderror
            @if ($teamLeads->isEmpty())
                <small style="color:var(--amber)">No team leads yet. Create a user with the Team Lead role first.</small>
            @endif
        </div>
    </div>
    <div class="xcb" id="dispatch-field" style="display:none">
        @include('tenant.users._dispatch-fields', ['user' => $user])
    </div>
@php
    $activeOverrides = $activeOverrides ?? collect();
    $effectivePerms  = $effectivePerms ?? collect();
    $roleDefaults    = $roleDefaults ?? [];
@endphp
<div class="xcb" id="extra-perms-field" style="display:none">
    <div class="xf" style="margin-bottom:8px"><label>Extra permissions</label>
        <small>These set a personal extra on top of the role. Leave "Ends on" blank for no expiry.</small>
    </div>

    @foreach ([
        'sr.approve'      => ['label' => 'Approve requests (own team)', 'roles' => ['team_lead'], 'defaultOn' => true],
        'sr.qc'            => ['label' => 'Pass quality check (own team)', 'roles' => ['team_lead'], 'defaultOn' => false],
        'expense.approve'  => ['label' => 'Approve expenses (own team)', 'roles' => ['team_lead'], 'defaultOn' => false],
        'sr.assign'        => ['label' => 'Assign jobs', 'roles' => ['team_lead', 'front_desk'], 'defaultOn' => true],
    ] as $permKey => $cfg)
        @php
            $override = $activeOverrides->get($permKey);
            $checked  = $user ? $effectivePerms->get($permKey, $cfg['defaultOn']) : $cfg['defaultOn'];
            $endsAt   = $override?->ends_at?->format('Y-m-d');
        @endphp
        <label class="perm-row" data-perm="{{ $permKey }}" data-roles="{{ implode(',', $cfg['roles']) }}">
            <input type="checkbox" name="extra_perms[]" value="{{ $permKey }}" class="perm-check" @checked($checked)>
            <span style="flex:1">{{ $cfg['label'] }}</span>
            <input type="date" name="extra_perms_ends_at[{{ $permKey }}]" class="perm-end xin" value="{{ $endsAt }}" placeholder="Ends on">
        </label>
    @endforeach
</div>
    <div class="xfa">
        @if ($user)
            <a href="{{ route('tenant.users.devices', $user) }}" class="xb">Devices</a>
        @endif
        <a href="{{ route('tenant.users.index') }}" class="xb">Cancel</a>
        <button type="submit" class="xb pri">{{ $user ? 'Save changes' : 'Create user' }}</button>
    </div>
</form>

<script>
(function () {
    var clientRoleCodes = @json($clientRoleCodes);
    var roleDefaults = @json($roleDefaults);
    var roleSelect   = document.getElementById('role_id');
    var clientField  = document.getElementById('client-field');
    var clientSelect = document.getElementById('client_id');
    var teamLeadField  = document.getElementById('team-lead-field');
    var teamLeadSelect = document.getElementById('team_lead_id');
    var emailInput   = document.getElementById('field-email');
    var emailHint    = document.getElementById('email-hint');

    var extraPermsField = document.getElementById('extra-perms-field');

function toggleFields(applyRoleDefaults) {
    var opt = roleSelect.options[roleSelect.selectedIndex];
    var code = opt ? opt.getAttribute('data-code') : null;
    var roleId = opt ? opt.value : null;
    var client = code !== null && clientRoleCodes.indexOf(code) !== -1;
    var technician = code === 'field_technician';

    clientField.style.display = client ? '' : 'none';
    clientSelect.required = client;
    emailInput.required = client;
    emailHint.textContent = client ? '(required — client users sign in with email)' : '(or leave blank if phone-only)';
    if (!client) clientSelect.value = '';

    teamLeadField.style.display = technician ? '' : 'none';
    if (!technician) teamLeadSelect.value = '';
        document.getElementById('dispatch-field').style.display = (technician || code === 'team_lead') ? '' : 'none';
    var anyPermRowVisible = false;
    document.querySelectorAll('.perm-row').forEach(function (row) {
        var roles = row.getAttribute('data-roles').split(',');
        var permKey = row.getAttribute('data-perm');
        var visible = code !== null && roles.indexOf(code) !== -1;
        row.style.display = visible ? '' : 'none';
        var checkbox = row.querySelector('.perm-check');
        if (!visible) {
            checkbox.checked = false;
        } else if (applyRoleDefaults && roleId && roleDefaults[roleId] && (permKey in roleDefaults[roleId])) {
            checkbox.checked = !!roleDefaults[roleId][permKey];
        }
        if (visible) anyPermRowVisible = true;
    });
    extraPermsField.style.display = anyPermRowVisible ? '' : 'none';
}

    roleSelect.addEventListener('change', function () { toggleFields(true); });
    toggleFields(false);
})();
</script>
@endsection