@extends('layouts.admin')
@section('title', 'Daily summaries')

@section('content')
@include('layouts._page_ui')
@if (session('error'))<div class="xnote t-cor">{{ session('error') }}</div>@endif
<style>
  .xdays{display:flex;gap:14px;flex-wrap:wrap}
  .xdays .xchk{align-items:center;gap:7px}
  .xdays .xchk span{font:600 12.5px var(--font-body);color:var(--ink)}
  .xblk{display:flex;flex-direction:column;gap:8px}
  .xblk .xchk{align-items:center;gap:8px}
  .xblk .xchk span{font:500 12.5px var(--font-body);color:var(--ink)}
  .xsrole{padding:16px 18px;margin-bottom:12px}
  .xsrole h3{font:700 14px var(--font-display);margin:0 0 6px;color:var(--ink)}
  .xsrole .xfr{align-items:flex-start}
  .xsrole .xfr>label{padding-top:8px}
  .xsrole .xfr .xin{max-width:160px}
  .xsrole .xfoot-a{display:flex;justify-content:flex-end;padding-top:12px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Daily summaries</h1>
    <div class="xsub">One message each morning for each role, by email and in-app. Nothing is sent on a quiet day.@unless ($canEdit) You can look at the settings but not change them.@endunless</div>
  </div>
</div>

@foreach ($roles as $role => $cfg)
  <form method="POST" action="{{ route('admin.summary-settings.update', $role) }}" class="xc xsrole">
    @csrf
    <h3>{{ ucwords(str_replace('_', ' ', $role)) }}</h3>
    <div class="xsf">
      <div class="xfr">
        <label>Send at (company time)</label>
        <input type="time" name="send_time" class="xin inp" value="{{ $cfg['send_time'] }}" @disabled(!$canEdit)>
      </div>

      <div class="xfr">
        <label>Days</label>
        <div class="xdays">
          @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $d)
            <label class="xchk"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, $cfg['days'])) @disabled(!$canEdit)> <span>{{ $d }}</span></label>
          @endforeach
        </div>
      </div>

      <div class="xfr">
        <label>Content</label>
        <div class="xblk">
          @foreach ($cfg['blocks_all'] as $key => $label)
            <label class="xchk"><input type="checkbox" name="blocks[]" value="{{ $key }}" @checked(in_array($key, $cfg['blocks'])) @disabled(!$canEdit)> <span>{{ $label }}</span></label>
          @endforeach
        </div>
      </div>

      <div class="xfr">
        <label>Active</label>
        <label class="xtg"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($cfg['active']) @disabled(!$canEdit)><i></i></label>
      </div>
    </div>
    @if ($canEdit)
      <div class="xfoot-a"><button class="xb pri">Save</button></div>
    @endif
  </form>
@endforeach
@endsection
