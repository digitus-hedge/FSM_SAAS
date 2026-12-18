@extends('layouts.admin')
@section('title', 'Add user')
@section('content')
@php
    $clients = $clients ?? collect();
    $clientRoleCodes = $clientRoleCodes ?? ['client_user', 'client_admin', 'client_viewer'];
@endphp
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:640px}
  .xform .xf{margin-bottom:16px}
  .xform .xf>label .hint{font-weight:400;color:var(--muted);font-size:12px}
  .xcb{background:var(--fill2);border:1px solid var(--ln);border-radius:12px;padding:14px 14px 2px;margin-bottom:16px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:6px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Add user</h1>
    <div class="xsub">If you give an email, the user gets an invitation link. Without an email, you'll see a one-time temporary password. Client users always need an email and a client company.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('tenant.users.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST" action="{{ route('tenant.users.store') }}" class="xc xform" id="add-user-form">
    @csrf

    <div class="xf">
        <label for="field-name">Full name</label>
        <input name="name" id="field-name" class="xin {{ $errors->has('name') ? 'bad' : '' }}" value="{{ old('name') }}" required autofocus>
        @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="field-email">Email <span class="hint" id="email-hint">(or leave blank if phone-only)</span></label>
        <input type="email" name="email" id="field-email" class="xin {{ $errors->has('email') ? 'bad' : '' }}" value="{{ old('email') }}">
        @error('email') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="field-phone">Phone <span class="hint">(country code first, e.g. +971501234567)</span></label>
        <input
            type="tel"
            inputmode="tel"
            pattern="[0-9+\-\s()]*"
            oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')"
            name="phone"
            id="field-phone"
            class="xin {{ $errors->has('phone') ? 'bad' : '' }}"
            value="{{ old('phone') }}">
        @error('phone') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="field-code">Employee code <span class="hint">(optional)</span></label>
        <input type="text" name="employee_code" id="field-code" class="xin {{ $errors->has('employee_code') ? 'bad' : '' }}" value="{{ old('employee_code') }}" maxlength="40">
        @error('employee_code') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="role_id">Role</label>
        <select name="role_id" id="role_id" class="xin {{ $errors->has('role_id') ? 'bad' : '' }}" required>
            <option value="">— choose a role —</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" data-code="{{ $role->code }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        @error('role_id') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xcb" id="client-field" style="display:none">
        <div class="xf">
            <label for="client_id">Client company</label>
            <select name="client_id" id="client_id" class="xin {{ $errors->has('client_id') ? 'bad' : '' }}">
                <option value="">— choose a client company —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
            <small>This login only sees that company's service requests and invoices in the client portal.</small>
            @error('client_id') <small class="er">{{ $message }}</small> @enderror
            @if ($clients->isEmpty())
                <small style="color:var(--amber)">No client companies yet. Add one under Master data → Clients first.</small>
            @endif
        </div>
    </div>

    <div class="xfa">
        <a href="{{ route('tenant.users.index') }}" class="xb">Cancel</a>
        <button type="submit" class="xb pri">Create user</button>
    </div>
</form>

<script>
(function () {
    var clientRoleCodes = @json($clientRoleCodes);
    var form         = document.getElementById('add-user-form');
    var roleSelect   = document.getElementById('role_id');
    var clientField  = document.getElementById('client-field');
    var clientSelect = document.getElementById('client_id');
    var emailInput   = document.getElementById('field-email');
    var emailHint    = document.getElementById('email-hint');

    function isClientRole() {
        var opt = roleSelect.options[roleSelect.selectedIndex];
        var code = opt ? opt.getAttribute('data-code') : null;
        return code !== null && clientRoleCodes.indexOf(code) !== -1;
    }

    function toggleClientField() {
        var client = isClientRole();
        clientField.style.display = client ? '' : 'none';
        clientSelect.required = client;
        emailInput.required = client;
        emailHint.textContent = client ? '(required — client users sign in with email)' : '(or leave blank if phone-only)';
        if (!client) clientSelect.value = '';
    }

    roleSelect.addEventListener('change', toggleClientField);
    toggleClientField();

    form.addEventListener('submit', function (e) {
        var email = emailInput.value.trim();
        var phone = document.getElementById('field-phone').value.trim();
        if (!email && !phone) {
            e.preventDefault();
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Email or phone required',
                    text: 'Enter at least an email or a phone number so this user can be invited or given sign-in credentials.'
                });
            } else {
                alert('Enter at least an email or a phone number.');
            }
        }
    });
})();
</script>
@endsection