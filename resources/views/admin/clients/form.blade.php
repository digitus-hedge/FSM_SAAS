@extends('layouts.admin')

@php
    $client = $client ?? new \App\Models\Client();
    $mode   = $mode   ?? ($client->exists ? 'edit' : 'create');
@endphp

@section('title', $mode === 'create' ? 'New Client' : $client->name)
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xb.dng{color:var(--red)}
  .xb.dng:hover{background:color-mix(in srgb,var(--red) 8%,var(--surface))}
  .xpill{display:inline-block;font:600 11.5px var(--font-body);color:var(--ink);background:var(--field);padding:3px 9px;border-radius:7px}
  .xtabs{display:inline-flex;margin-bottom:16px}
  .xtabs button.active{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xtabs .tab-count{font-weight:500;color:var(--subtle);margin-left:4px}
  .tabpane{display:none}
  .tabpane.active{display:block}

  .xform{padding:22px;max-width:760px}
  .xf+.xf{margin-top:14px}
  .xr2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px}
  .xr2 .xf+.xf{margin-top:0}
  @media (max-width:640px){.xr2{grid-template-columns:1fr}}
  textarea.xin{height:auto;min-height:88px;padding:10px 12px;resize:vertical}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}

  .xbarr{display:flex;justify-content:flex-end;padding:12px 14px;border-bottom:1px solid var(--ln)}
  .xtbl tbody tr.clickable{cursor:pointer}
  .xtbl .mu{color:var(--muted)}
  .xtbl td{white-space:nowrap}
  .xempty h4{font:700 14px var(--font-display);color:var(--ink);margin:0 0 4px}
  .chip-sm{display:inline-flex;align-items:center;font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px}
  .chip-ok-sm{background:color-mix(in srgb,var(--green) 12%,var(--surface));color:var(--green)}
  .chip-off-sm{background:color-mix(in srgb,var(--red) 10%,var(--surface));color:var(--red)}
  .xmini{height:28px;padding:0 10px;font-size:12px}

  .swal-form{display:flex;flex-direction:column;gap:12px;text-align:left}
  .swal-form label{font-size:12.5px;font-weight:600;color:var(--ink);margin-bottom:4px;display:block}
  .swal-form input[type="text"],.swal-form input[type="email"]{font-family:var(--font-body);font-size:14px;padding:10px 13px;border-radius:9px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);width:100%;outline:none;box-sizing:border-box}
  .swal-form input:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb, var(--acc) 15%, transparent)}
  .swal-form .check-row{display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;padding:6px 0}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New client' : $client->name }}</h1>
    @if ($mode === 'edit')
      <div class="xsub" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <span class="xpill">{{ $client->client_code }}</span>
        @if ($client->is_active)
          <span class="xsd t-ok"><i></i>Active</span>
        @else
          <span class="xsd t-mu"><i></i>Inactive</span>
        @endif
      </div>
    @else
      <div class="xsub"><a href="{{ route('admin.clients.index') }}" style="color:inherit">Clients</a> / New client</div>
    @endif
  </div>
  <div class="xacts">
    <a href="{{ route('admin.clients.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
    @if ($mode === 'edit')
      @if ($client->is_active)
        <form method="POST" action="{{ route('admin.clients.suspend', $client) }}"
              class="needs-confirm" style="margin:0"
              data-confirm-title="Deactivate {{ $client->name }}?"
              data-confirm-text="They will stop appearing in new service requests."
              data-confirm-ok="Yes, deactivate" data-confirm-ok-color="red">
          @csrf
          <button class="xb dng" type="submit">Deactivate</button>
        </form>
      @else
        <form method="POST" action="{{ route('admin.clients.reactivate', $client) }}"
              class="needs-confirm" style="margin:0"
              data-confirm-title="Reactivate {{ $client->name }}?"
              data-confirm-ok="Yes, reactivate" data-confirm-ok-color="green">
          @csrf
          <button class="xb" type="submit">Reactivate</button>
        </form>
      @endif
    @endif
  </div>
</div>

@if ($mode === 'edit')
  <div class="xtabs">
    <button type="button" class="tab-btn active" data-tab="details">Details</button>
    <button type="button" class="tab-btn" data-tab="contacts">
      Contacts <span class="tab-count">({{ $client->contacts->count() }})</span>
    </button>
    <button type="button" class="tab-btn" data-tab="sites">
      Sites <span class="tab-count">({{ $client->sites_count ?? $client->sites->count() }})</span>
    </button>
    <button type="button" class="tab-btn" data-tab="portal">
      Portal access <span class="tab-count">({{ $portalUsers->count() }})</span>
    </button>
  </div>
@endif

{{-- ========== DETAILS TAB ========== --}}
<div class="tabpane active" id="pane-details">
  <form method="POST"
        action="{{ $mode === 'create' ? route('admin.clients.store') : route('admin.clients.update', $client) }}"
        novalidate class="xc xform">
    @csrf
    @if ($mode === 'edit') @method('PUT') @endif

    <div class="xf">
      <label for="name">Name <span style="color:var(--red)">*</span></label>
      <input id="name" name="name" value="{{ old('name', $client->name) }}" maxlength="180" required
             class="xin @error('name') bad @enderror">
      @error('name')<small class="er">{{ $message }}</small>@enderror
    </div>

    <div class="xf">
      <label for="contact_person">Contact person</label>
      <input id="contact_person" name="contact_person" value="{{ old('contact_person', $client->contact_person) }}"
             maxlength="150" class="xin @error('contact_person') bad @enderror">
      @error('contact_person')<small class="er">{{ $message }}</small>@enderror
    </div>

    <div class="xr2">
      <div class="xf">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $client->email) }}"
               maxlength="190" class="xin @error('email') bad @enderror">
        @error('email')<small class="er">{{ $message }}</small>@enderror
      </div>
      <div class="xf">
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" value="{{ old('phone', $client->phone) }}"
               maxlength="40" inputmode="tel" pattern="[0-9+\-\s()]*"
               class="xin @error('phone') bad @enderror"
               oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')">
        @error('phone')<small class="er">{{ $message }}</small>@enderror
      </div>
    </div>

    <div class="xr2">
      <div class="xf">
        <label for="tax_id">Tax ID (GSTIN / VAT)</label>
        <input id="tax_id" name="tax_id" value="{{ old('tax_id', $client->tax_id) }}"
               maxlength="60" class="xin @error('tax_id') bad @enderror">
        @error('tax_id')<small class="er">{{ $message }}</small>@enderror
      </div>
      <div class="xf">
        <label for="payment_terms_days">Payment terms (days) <span style="color:var(--red)">*</span></label>
        <input type="number" id="payment_terms_days" name="payment_terms_days" min="0" max="365" required
               value="{{ old('payment_terms_days', $client->payment_terms_days ?? 30) }}"
               class="xin @error('payment_terms_days') bad @enderror">
      </div>
    </div>

    <div class="xf" style="margin-top:14px">
      <label for="billing_address">Billing address</label>
      <textarea id="billing_address" name="billing_address" rows="3" maxlength="1000"
        class="xin @error('billing_address') bad @enderror">{{ old('billing_address', $client->billing_address) }}</textarea>
      @error('billing_address')<small class="er">{{ $message }}</small>@enderror
    </div>

    <div class="xf" style="margin-top:14px">
      <label for="notes">Internal notes</label>
      <textarea id="notes" name="notes" rows="3" maxlength="2000"
        class="xin @error('notes') bad @enderror">{{ old('notes', $client->notes) }}</textarea>
      @error('notes')<small class="er">{{ $message }}</small>@else
        <small>Visible only to your team.</small>
      @enderror
    </div>

    <div class="xfa">
      <a href="{{ route('admin.clients.index') }}" class="xb">Cancel</a>
      <button type="submit" class="xb pri">
        {{ $mode === 'create' ? 'Create client' : 'Save changes' }}
      </button>
    </div>
  </form>
</div>

@if ($mode === 'edit')
{{-- ========== CONTACTS TAB ========== --}}
<div class="tabpane" id="pane-contacts">

  @php
    // Warning: at least one active contact must have email OR WhatsApp
    $reachableCount = $client->contacts
      ->where('is_active', '!=', false)
      ->filter(fn ($c) => !empty($c->email) || !empty($c->whatsapp_number))
      ->count();
  @endphp

  @if ($client->contacts->count() && $reachableCount === 0)
    <div class="xnote t-amb">
      <div><strong>No contact can receive messages for this client.</strong> Add a contact with an email or a WhatsApp number.</div>
    </div>
  @endif

  <div class="xc">
    <div class="xbarr">
      <button type="button" class="xb pri" onclick="openContactModal()">+ Add contact</button>
    </div>
    <div class="xc-t">
      <table class="xtbl">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>WhatsApp</th>
            <th>Sites</th>
            <th>Primary</th>
            <th>Status</th>
            <th class="r">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($client->contacts as $contact)
            @php
              $isActive  = $contact->is_active ?? true;
              $hasOptOut = $contact->whatsapp_opt_out_at ?? false;
              $hasConsent= !$hasOptOut && ($contact->whatsapp_opt_in_at ?? false);
            @endphp
            <tr style="{{ $isActive ? '' : 'opacity:.6' }}">
              <td class="b">{{ $contact->name }}</td>
              <td class="mu">{{ $contact->email ?? '' }}</td>
              <td class="mu">{{ $contact->phone ?? '' }}</td>
              <td class="mu">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                  <span>{{ $contact->whatsapp_number ?? '' }}</span>
                  @if ($hasOptOut)
                    <span class="chip-sm chip-off-sm">
                      Opted out on {{ \Carbon\Carbon::parse($contact->whatsapp_opt_out_at)->format('j M Y') }}
                    </span>
                  @elseif ($hasConsent)
                    <span class="chip-sm chip-ok-sm">
                      Agreed on {{ \Carbon\Carbon::parse($contact->whatsapp_opt_in_at)->format('j M Y') }}
                    </span>
                  @endif
                </div>
              </td>
              <td class="mu">
                {{ ($contact->site_access_mode ?? 'all') === 'all'
                   ? 'All sites'
                   : (($contact->sites_count ?? ($contact->sites?->count() ?? 0)).' sites') }}
              </td>
              <td>
                @if ($contact->is_primary)
                  <span class="xpill">Primary</span>
                @endif
              </td>
              <td>
                @if ($isActive)
                  <span class="xsd t-ok"><i></i>Active</span>
                @else
                  <span class="xsd t-mu"><i></i>Inactive</span>
                @endif
              </td>
              <td>
                <div class="xrow">
                  <button type="button" class="xb xmini" onclick='openContactModal(@json($contact))'>Edit</button>

                  @if (!$contact->is_primary && $isActive)
                    <button type="button" class="xb xmini"
                      onclick='makePrimary({{ $contact->id }}, @json($contact->name))'>Make primary</button>
                  @endif

                  @if ($isActive)
                    <button type="button" class="xb xmini dng"
                            onclick='setContactActive({{ $contact->id }}, false, @json($contact->name))'>Deactivate</button>
                  @else
                    <button type="button" class="xb xmini"
                            onclick='setContactActive({{ $contact->id }}, true, @json($contact->name))'>Reactivate</button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="xempty"><h4>No contacts yet</h4><p>Click + Add contact above.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

</div>


{{-- ========== PORTAL ACCESS TAB ========== --}}
<div class="tabpane" id="pane-portal">
  <div class="xc">
    @if (session('error'))<div class="xnote t-amb">{{ session('error') }}</div>@endif
    @if (session('portal_link'))
      @php $pl = session('portal_link'); @endphp
      <div class="xnote" style="display:block">
        <strong>Portal sign-in link for {{ $pl['user'] }}</strong><br>
        <code style="word-break:break-all;display:block;margin:6px 0">{{ $pl['url'] }}</code>
        <button type="button" class="xb" style="height:28px" id="copy-portal-link" data-url="{{ $pl['url'] }}">Copy</button>
        <div style="font-size:12px;margin-top:8px">Send it to them yourself. Shown once, works once, expires in 60 minutes. It is not emailed.</div>
      </div>
    @endif
    <p class="xnoteg" style="margin:0 0 12px">Portal users sign in with a link, never a password. Create a link here and send it to the person.</p>
    <table class="xtbl">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($portalUsers as $pu)
          <tr>
            <td>{{ $pu->name }}</td><td>{{ $pu->email }}</td><td>{{ $pu->role?->name }}</td>
            <td>{{ $pu->deactivated_at ? 'Turned off' : 'Active' }}</td>
            <td style="text-align:right">
              @if ($pu->can_share_link)
                <form method="POST" action="{{ route('admin.clients.portal-link', [$client, $pu]) }}" style="margin:0" onsubmit="return confirm('Create a sign-in link for {{ e($pu->name) }}? Any earlier unused link will stop working.')">@csrf<button class="xb pri" type="submit">Create sign-in link</button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="xempty"><h4>No portal users yet</h4><p>Add a Client Admin for this client in <a href="{{ route('tenant.users.index') }}">Users</a>.</p></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ========== SITES TAB ========== --}}
<div class="tabpane" id="pane-sites">
  <div class="xc">
    <div class="xbarr">
      <a href="{{ route('admin.sites.create', ['client_id' => $client->id, 'return_to' => 'client']) }}" class="xb pri">+ Add site</a>
    </div>
    <div class="xc-t">
      <table class="xtbl">
        <thead>
          <tr><th>Code</th><th>Name</th><th>Location</th><th>Status</th></tr>
        </thead>
        <tbody>
          @forelse ($client->sites as $site)
          <tr class="clickable" onclick="window.location='{{ route('admin.sites.edit', [$site, 'return_to' => 'client']) }}'">
            <td><span class="xpill">{{ $site->site_code ?? 'ST-'.str_pad($site->id, 4, '0', STR_PAD_LEFT) }}</span></td>
            <td class="b">{{ $site->name }}</td>
            <td>
              @if ($site->gps_lat && $site->gps_lng)
                <span class="xsd t-ok"><i></i>Saved</span>
              @else
                <span class="xsd t-amb"><i></i>Not set</span>
              @endif
            </td>
            <td>
              @if ($site->is_active ?? true)
                <span class="xsd t-ok"><i></i>Active</span>
              @else
                <span class="xsd t-mu"><i></i>Inactive</span>
              @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="4" class="xempty"><h4>No sites yet</h4><p>Click + Add site above.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endif

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const cp = document.getElementById('copy-portal-link');
  if (cp) cp.addEventListener('click', () => { navigator.clipboard?.writeText(cp.dataset.url); cp.textContent = 'Copied'; });
  document.querySelectorAll('.tab-btn').forEach(b => {
    b.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(x => x.classList.remove('active'));
      document.querySelectorAll('.tabpane').forEach(x => x.classList.remove('active'));
      b.classList.add('active');
      document.getElementById('pane-'+b.dataset.tab).classList.add('active');
      history.replaceState(null, '', '#'+b.dataset.tab);
    });
  });
  const h = location.hash.replace('#','');
  if (h) {
    const btn = document.querySelector(`.tab-btn[data-tab="${h}"]`);
    if (btn) btn.click();
  }

  @if ($errors->any())
    Swal.fire({icon:'error',title:'Please check your form',text:'Scroll down to see what to fix.'});
  @endif
  @if (session('success'))
    Swal.fire({toast:true,position:'top-end',icon:'success',title:@json(session('success')),showConfirmButton:false,timer:3000});
  @endif
});

@if ($mode === 'edit')
const CONTACT_URLS = {
  store: @json(route('admin.clients.contacts.store', $client)),
  base:  @json(route('admin.clients.contacts.store', $client)),
};
const CSRF = @json(csrf_token());

function openContactModal(contact=null){
  const edit = !!contact;
  const esc  = s => (s??'').toString().replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

  // Build site options from the client's sites (passed from Blade below)
  const siteList = @json($client->sites->map(fn($s)=>['id'=>$s->id,'name'=>$s->name])->values());
  const selectedSites = contact?.sites?.map(s=>s.id) ?? [];
  const siteMode = contact?.site_access_mode ?? 'all';

  const sitesHtml = siteList.length === 0
    ? `<div style="font-size:12px;color:#5F5D6E;padding:8px;background:#FAFAFC;border-radius:8px">No sites added for this client yet.</div>`
    : `
      <label><strong>Sites</strong></label>
      <div style="display:flex;gap:8px;margin-bottom:8px">
        <label style="flex:1;display:flex;align-items:center;gap:8px;padding:10px 14px;border:1px solid #E5E4EC;border-radius:10px;cursor:pointer" id="opt-all">
          <input type="radio" name="site_mode" value="all" ${siteMode==='all'?'checked':''}>
          <span style="font-weight:600;font-size:13px">All sites</span>
        </label>
        <label style="flex:1;display:flex;align-items:center;gap:8px;padding:10px 14px;border:1px solid #E5E4EC;border-radius:10px;cursor:pointer" id="opt-sel">
          <input type="radio" name="site_mode" value="selected" ${siteMode==='selected'?'checked':''}>
          <span style="font-weight:600;font-size:13px">Selected sites</span>
        </label>
      </div>
      <div id="site-chips" style="display:${siteMode==='selected'?'flex':'none'};flex-wrap:wrap;gap:8px">
        ${siteList.map(s=>`
          <label style="display:flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid #E5E4EC;border-radius:10px;cursor:pointer;font-size:13px">
            <input type="checkbox" value="${s.id}" ${selectedSites.includes(s.id)?'checked':''}>
            ${esc(s.name)}
          </label>`).join('')}
      </div>`;

  Swal.fire({
    title: edit?'Edit contact':'Add contact',
    width: 640,
    html: `<div class="swal-form">
      <div><label>Name *</label><input id="c-name" type="text"  maxlength="150" value="${esc(contact?.name)}"></div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div><label>Email</label><input id="c-email" type="email" maxlength="190" value="${esc(contact?.email)}"></div>
        <div><label>Phone</label><input id="c-phone" type="text" maxlength="40" placeholder="+971501234567" value="${esc(contact?.phone)}"></div>
      </div>

      <div><label>WhatsApp number</label><input id="c-wa" type="text" maxlength="40" placeholder="+971501234567" value="${esc(contact?.whatsapp_number)}"></div>

      <label class="check-row"><input type="checkbox" id="c-wa-same"> <strong>Same as phone</strong></label>

      <label class="check-row" style="align-items:flex-start">
      <input type="checkbox" id="c-wa-consent" ${contact?.whatsapp_opt_in_at && !contact?.whatsapp_opt_out_at ?'checked':''} style="margin-top:3px">
        <div>
          <strong>This person agreed to receive WhatsApp messages</strong>
          <div style="font-size:12px;color:#5F5D6E;margin-top:2px">Records today's date and who ticked it.</div>
        </div>
      </label>

      ${sitesHtml}

      <label class="check-row" style="margin-top:4px"><input type="checkbox" id="c-prim" ${contact?.is_primary?'checked':''}> <strong>Primary contact</strong></label>
    </div>`,
    showCancelButton:true, confirmButtonText:'Save', cancelButtonText:'Cancel',
    reverseButtons:true, focusConfirm:false,
    didOpen: () => {
      // Same-as-phone sync
      document.getElementById('c-wa-same').addEventListener('change', e => {
        if (e.target.checked) document.getElementById('c-wa').value = document.getElementById('c-phone').value;
      });
      // Toggle site chips when "Selected sites" chosen
      document.querySelectorAll('input[name=site_mode]').forEach(r => {
        r.addEventListener('change', () => {
          document.getElementById('site-chips').style.display = r.value === 'selected' && r.checked ? 'flex' : (document.querySelector('input[name=site_mode]:checked')?.value === 'selected' ? 'flex' : 'none');
        });
      });
    },
    preConfirm:()=>{
      const n = document.getElementById('c-name').value.trim();
      if(!n){ Swal.showValidationMessage('Name required'); return false; }
      const siteMode = document.querySelector('input[name=site_mode]:checked')?.value || 'all';
      const siteIds = siteMode === 'selected'
        ? [...document.querySelectorAll('#site-chips input:checked')].map(i => parseInt(i.value))
        : [];
      return {
        name: n,
        email: document.getElementById('c-email').value.trim(),
        phone: document.getElementById('c-phone').value.trim(),
        whatsapp_number: document.getElementById('c-wa').value.trim(),
        whatsapp_consent: document.getElementById('c-wa-consent').checked ? 1 : 0,
        site_access_mode: siteMode,
        site_ids: siteIds,
        is_primary: document.getElementById('c-prim').checked ? 1 : 0,
      };
    }
  }).then(async r => {
    if (!r.isConfirmed) return;
    const url = edit ? `${CONTACT_URLS.base}/${contact.id}` : CONTACT_URLS.store;
    const res = await fetch(url, {
      method: edit ? 'PUT' : 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
      body: JSON.stringify(r.value),
    });
    if (!res.ok) { const e = await res.json().catch(()=>({})); return Swal.fire({icon:'error',title:'Could not save',text:e.message||'Error'}); }
    Swal.fire({toast:true,position:'top-end',icon:'success',title:'Saved',showConfirmButton:false,timer:2000});
    setTimeout(()=>location.reload(), 300);
  });
}

function setContactActive(id, makeActive, name) {
  const action = makeActive ? 'Reactivate' : 'Deactivate';
  const text   = makeActive
    ? `${name} will start receiving messages for this client again.`
    : `${name} will stop receiving messages for this client. You can reactivate anytime.`;

  Swal.fire({
    icon: makeActive ? 'question' : 'warning',
    title: `${action} ${name}?`,
    text, showCancelButton: true,
    confirmButtonText: `Yes, ${action.toLowerCase()}`,
    reverseButtons: true
  }).then(async r => {
    if (!r.isConfirmed) return;
    const res = await fetch(`${CONTACT_URLS.base}/${id}/active`, {
      method: 'PATCH',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
      body: JSON.stringify({ is_active: makeActive ? 1 : 0 }),
    });
    if (!res.ok) return Swal.fire({icon:'error',title:`Could not ${action.toLowerCase()}`});
    Swal.fire({toast:true,position:'top-end',icon:'success',title:`${action}d`,showConfirmButton:false,timer:1800});
    setTimeout(() => location.reload(), 300);
  });
}

function makePrimary(id, name) {
  Swal.fire({
    icon: 'question',
    title: `Make ${name} primary?`,
    text: 'They will become the primary contact for this client.',
    showCancelButton: true, confirmButtonText: 'Yes, make primary', reverseButtons: true
  }).then(async r => {
    if (!r.isConfirmed) return;
    const res = await fetch(`${CONTACT_URLS.base}/${id}/make-primary`, {
      method: 'POST',
      headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}
    });
    if (!res.ok) return Swal.fire({icon:'error',title:'Could not update'});
    Swal.fire({toast:true,position:'top-end',icon:'success',title:'Primary updated',showConfirmButton:false,timer:1800});
    setTimeout(() => location.reload(), 300);
  });
}
@endif
</script>
@endsection