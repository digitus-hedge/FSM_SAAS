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
<style>
  .to-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .to-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .to-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .to-stats b{color:var(--ink);font-weight:700}
  .to-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:64ch;line-height:1.45}
  .to-btn{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 14px;border-radius:10px;border:1px solid transparent;background:var(--btn);color:var(--btntx);font-size:13px;font-weight:600;cursor:pointer}
  .to-btn.ghost{background:var(--surface);border-color:var(--line);color:var(--ink)}
  .to-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 14px;overflow-x:auto}
  .to-table{width:100%;border-collapse:collapse}
  .to-table th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  .to-table th.r,.to-table td.r{text-align:right}
  .to-table td{padding:7px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;color:var(--ink);vertical-align:middle;white-space:nowrap}
  .to-pp{display:inline-flex;align-items:center;gap:8px;font-weight:700}
  .to-av{width:24px;height:24px;border-radius:7px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font-size:9px;font-weight:700;flex:none}
  .to-type{font-size:11px;font-weight:600;padding:2px 10px;border-radius:999px;background:var(--soft);color:var(--muted)}
  .to-mu{color:var(--muted)}
  .to-del{background:none;border:0;color:var(--red);font-weight:600;font-size:12px;cursor:pointer}
  .to-empty{color:var(--muted);font-size:13px;padding:28px;text-align:center}
  .to-dlg{position:fixed;inset:0;margin:auto;max-height:92vh;overflow:auto;border:1px solid var(--line);border-radius:16px;padding:0;width:min(560px,94vw);background:var(--surface);color:var(--ink);box-shadow:var(--shadow-hi)}
  .to-dlg::backdrop{background:rgba(20,23,31,.45)}
  .to-dlg form{padding:20px}
  .to-dlg h3{margin:0 0 14px;font-size:16px;font-weight:700}
  .to-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .to-grid .full{grid-column:1 / -1}
  .to-lbl{font-size:12px;font-weight:600;display:block;margin-bottom:4px}
  .to-in{width:100%;font-size:13px;padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink)}
  .to-err{color:var(--red);font-size:11px;font-weight:600;margin-top:4px}
  .to-foot{display:flex;justify-content:flex-end;gap:8px;margin-top:16px}
  @media(max-width:600px){.to-grid{grid-template-columns:1fr}}
</style>

<div class="to-head">
  <div>
    <h1>Time off</h1>
    <div class="to-stats">
      <span><b>{{ $onLeave }}</b> on leave today</span>
      <span><b>{{ $entries->count() }}</b> current and upcoming</span>
    </div>
    <div class="to-sub">Leave, training and other time a technician cannot be booked. It lowers their availability score and blocks drag-and-drop moves onto those times.</div>
  </div>
  @if ($canAdd)
    <button type="button" class="to-btn" id="to-open">Add time off</button>
  @endif
</div>

<section class="to-card">
  @if ($entries->isEmpty())
    <div class="to-empty">No time off booked.</div>
  @else
    <table class="to-table">
      <thead><tr><th>Technician</th><th>Type</th><th>From</th><th>Until</th><th class="r">Days</th><th>Note</th><th></th></tr></thead>
      <tbody>
      @foreach ($entries as $e)
        <tr>
          <td><span class="to-pp"><span class="to-av">{{ $initials($e->user->name ?? '—') }}</span>{{ $e->user->name ?? '—' }}</span></td>
          <td><span class="to-type">{{ $types[$e->type] ?? $e->type }}</span></td>
          <td>{{ $e->starts_at->format('D d M, H:i') }}</td>
          <td>{{ $e->ends_at->format('D d M, H:i') }}</td>
          <td class="r">{{ $days($e) }}</td>
          <td class="to-mu">{{ $e->note }}</td>
          <td class="r">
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
      <div class="full">
        <label class="to-lbl" for="user_id">Technician</label>
        <select class="to-in" id="user_id" name="user_id" required>
          <option value="">Choose</option>
          @foreach ($techs as $t)
            <option value="{{ $t->id }}" @selected((string) old('user_id') === (string) $t->id)>{{ $t->name }}</option>
          @endforeach
        </select>
        @error('user_id')<div class="to-err">{{ $message }}</div>@enderror
      </div>
      <div class="full">
        <label class="to-lbl" for="type">Type</label>
        <select class="to-in" id="type" name="type">
          @foreach ($types as $k => $label)
            <option value="{{ $k }}" @selected(old('type', 'leave') === $k)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="to-lbl" for="starts_at">From</label>
        <input class="to-in" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}" required>
        @error('starts_at')<div class="to-err">{{ $message }}</div>@enderror
      </div>
      <div>
        <label class="to-lbl" for="ends_at">Until</label>
        <input class="to-in" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}" required>
        @error('ends_at')<div class="to-err">{{ $message }}</div>@enderror
      </div>
      <div class="full">
        <label class="to-lbl" for="note">Note <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
        <input class="to-in" type="text" id="note" name="note" maxlength="255" value="{{ old('note') }}">
      </div>
    </div>
    <div class="to-foot">
      <button type="button" class="to-btn ghost" id="to-cancel">Cancel</button>
      <button type="submit" class="to-btn">Save time off</button>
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
