@extends('layouts.admin')
@section('title', 'Time off')

@section('content')
@php
  $now      = now();
  $onLeave  = $entries->filter(fn ($e) => $e->starts_at <= $now && $e->ends_at >= $now)->pluck('user_id')->unique()->count();
  $canAdd   = \App\Services\Permissions\PermissionLevel::isFull(auth()->user(), 'sr.assign');
  $initials = function (string $name) {
      $p = preg_split('/\s+/', trim($name));
      return mb_strtoupper(mb_substr($p[0], 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
  };
  $days = fn ($e) => (int) $e->starts_at->copy()->startOfDay()->diffInDays($e->ends_at->copy()->startOfDay()) + 1;
@endphp
@include('layouts._page_ui')
<style>
  .to-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .to-stats b{color:var(--ink);font-weight:700}
  .xtbl td.nw,.xtbl th{white-space:nowrap}
  .to-pp{display:inline-flex;align-items:center;gap:8px;font-weight:700}
  .to-av{width:24px;height:24px;border-radius:7px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font:700 9px var(--font-body);flex:none}
  .to-type{font:600 11px var(--font-body);padding:2px 10px;border-radius:999px;background:var(--field);color:var(--muted)}
  .to-mu{color:var(--muted)}
  .to-del{background:none;border:0;color:var(--red);font:600 12px var(--font-body);cursor:pointer}
  .to-dlg{position:fixed;inset:0;margin:auto;max-height:92vh;overflow:auto;border:1px solid var(--ln);border-radius:16px;padding:0;width:min(560px,94vw);background:var(--surface);color:var(--ink);box-shadow:var(--shadow-hi)}
  .to-dlg::backdrop{background:rgba(20,23,31,.45)}
  .to-dlg form{padding:20px}
  .to-dlg h3{margin:0 0 14px;font:700 16px var(--font-display)}
  .to-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .to-grid .full{grid-column:1 / -1}
  .to-foot{display:flex;justify-content:flex-end;gap:8px;margin-top:16px}
  @media(max-width:600px){.to-grid{grid-template-columns:1fr}}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Time off</h1>
    <div class="to-stats">
      <span><b>{{ $onLeave }}</b> on leave today</span>
      <span><b>{{ $entries->count() }}</b> current and upcoming</span>
    </div>
    <div class="xsub">Leave, training and other time a technician cannot be booked. It lowers their availability score and blocks drag-and-drop moves onto those times.</div>
  </div>
  @if ($canAdd)
    <div class="xacts">
      <button type="button" class="xb pri" id="to-open">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        <span>Add time off</span>
      </button>
    </div>
  @endif
</div>

<section class="xc xc-t">
  @if ($entries->isEmpty())
    <div class="xempty">No time off booked.</div>
  @else
    <table class="xtbl">
      <thead><tr><th>Technician</th><th>Type</th><th>From</th><th>Until</th><th class="r">Days</th><th>Note</th><th></th></tr></thead>
      <tbody>
      @foreach ($entries as $e)
        <tr>
          <td class="nw"><span class="to-pp"><span class="to-av">{{ $initials($e->user->name ?? '—') }}</span>{{ $e->user->name ?? '—' }}</span></td>
          <td class="nw"><span class="to-type">{{ $types[$e->type] ?? $e->type }}</span></td>
          <td class="nw">{{ $e->starts_at->format('D d M, H:i') }}</td>
          <td class="nw">{{ $e->ends_at->format('D d M, H:i') }}</td>
          <td class="r nw">{{ $days($e) }}</td>
          <td class="to-mu nw">{{ $e->note }}</td>
          <td class="r nw">
            @if ($canAdd)
            <form method="POST" action="{{ route('dispatch.time-off.destroy', $e->id) }}" class="needs-confirm" style="display:inline"
                  data-confirm-title="Remove this time off?" data-confirm-text="The technician becomes bookable again for these times."
                  data-confirm-ok="Yes, remove" data-confirm-ok-color="red">
              @csrf @method('DELETE')
              <button class="to-del" type="submit">Remove</button>
            </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  @endif
</section>

@if ($canAdd)
<dialog class="to-dlg" id="to-dlg">
  <form method="POST" action="{{ route('dispatch.time-off.store') }}">
    @csrf
    <h3>Add time off</h3>
    <div class="to-grid">
      <div class="full xf">
        <label for="user_id">Technician</label>
        <select class="xin" id="user_id" name="user_id" required>
          <option value="">Choose</option>
          @foreach ($techs as $t)
            <option value="{{ $t->id }}" @selected((string) old('user_id') === (string) $t->id)>{{ $t->name }}</option>
          @endforeach
        </select>
        @error('user_id')<small class="er">{{ $message }}</small>@enderror
      </div>
      <div class="full xf">
        <label for="type">Type</label>
        <select class="xin" id="type" name="type">
          @foreach ($types as $k => $label)
            <option value="{{ $k }}" @selected(old('type', 'leave') === $k)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="xf">
        <label for="starts_at">From</label>
        <input class="xin" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}" required>
        @error('starts_at')<small class="er">{{ $message }}</small>@enderror
      </div>
      <div class="xf">
        <label for="ends_at">Until</label>
        <input class="xin" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}" required>
        @error('ends_at')<small class="er">{{ $message }}</small>@enderror
      </div>
      <div class="full xf">
        <label for="note">Note <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
        <input class="xin" type="text" id="note" name="note" maxlength="255" value="{{ old('note') }}">
      </div>
    </div>
    <div class="to-foot">
      <button type="button" class="xb" id="to-cancel">Cancel</button>
      <button type="submit" class="xb pri">Save time off</button>
    </div>
  </form>
</dialog>
<script>
  (function(){
    var d=document.getElementById('to-dlg'),o=document.getElementById('to-open');
    if(!d)return;
    if(o)o.addEventListener('click',function(){d.showModal()});
    document.getElementById('to-cancel').addEventListener('click',function(){d.close()});
    d.addEventListener('click',function(e){if(e.target===d)d.close()});
    @if ($errors->any()) d.showModal(); @endif
  })();
</script>
@endif
@endsection
