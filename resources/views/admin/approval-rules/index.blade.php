@extends('layouts.admin')
@section('title', 'Approval rules')

@section('content')
@include('layouts._page_ui')
@if (session('error'))<div class="xnote t-cor">{{ session('error') }}</div>@endif
@php($canEdit = \App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'workflow.manage'))
<style>
  .xtbl select.xin{height:34px;min-width:190px}
  .xtbl .xhint{font:500 11.5px var(--font-body);color:var(--muted);margin-top:4px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Approval rules</h1>
    <div class="xsub">How a {{ term('service request') }} of each category becomes Approved.@unless ($canEdit) You can look at the rules but not change them.@endunless</div>
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr><th>Category</th><th>Mode</th><th>Amount limit</th><th>Second approver</th><th></th></tr></thead>
    <tbody>
    @foreach ($categories as $c)
      @php($rule = $rules[$c->id] ?? null)
      <tr>
        <td class="b">{{ $c->name }}
          <form id="rule-{{ $c->id }}" method="POST" action="{{ route('admin.approval-rules.update', $c) }}">@csrf</form></td>
        <td>
          <select name="mode" form="rule-{{ $c->id }}" class="xin sel" @disabled(!$canEdit)>
            @foreach ($allModes as $value => $label)
              <option value="{{ $value }}" @selected($c->approval_mode === $value) @disabled(!$allowed[$value] && $c->approval_mode !== $value)>
                {{ $label }}{{ $allowed[$value] ? '' : ' (Not in your plan)' }}
              </option>
            @endforeach
          </select>
          @if (! $allowed[$c->approval_mode])<div class="xhint">Runs as manual until your plan includes this mode.</div>@endif
        </td>
        <td><input name="amount_limit_base" form="rule-{{ $c->id }}" type="number" step="0.001" min="0" class="xin inp" style="width:120px" value="{{ $rule?->amount_limit_base }}" @disabled(!$canEdit)></td>
        <td>
          <select name="second_approver_user_id" form="rule-{{ $c->id }}" class="xin sel" @disabled(!$canEdit)>
            <option value="">Any Finance user</option>
            @foreach ($finance as $u)<option value="{{ $u->id }}" @selected($rule?->second_approver_user_id == $u->id)>{{ $u->name }}</option>@endforeach
          </select>
        </td>
        <td class="r">@if ($canEdit)<button form="rule-{{ $c->id }}" class="xb">Save</button>@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table>
</section>
@endsection
