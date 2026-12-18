@extends('layouts.admin')
@section('title', 'Roles & permissions')
@section('content')
@include('layouts._page_ui')
<style>
  .xlink{background:none;border:0;padding:0 6px;font:600 12px var(--font-body);color:var(--ink);cursor:pointer;text-decoration:none}
  .xlink:hover{color:var(--acc)}.xlink.d{color:var(--red)}
  .xcode{color:var(--subtle);font:400 11px Consolas,monospace;margin-left:6px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Roles & permissions</h1>
    <div class="xsub">Who can do what in this company.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('tenant.roles.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>Custom role</span>
    </a>
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Role</th>
        <th>Type</th>
        <th>Users</th>
        <th class="r">Actions</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($roles as $r)
        <tr>
          <td class="b">{{ $r->name }}<span class="xcode">{{ $r->code }}</span></td>
          <td>
            @if ($r->is_standard)
              <span class="xsd t-mu"><i></i>Standard</span>
            @else
              <span class="xsd t-amb"><i></i>Custom · based on {{ $r->based_on_code }}</span>
            @endif
          </td>
          <td>{{ $r->users_count }}</td>
          <td>
            <div class="xrow">
              <a href="{{ route('tenant.roles.edit', $r) }}" class="xlink">Edit</a>
              @if (! $r->is_standard && $r->users_count === 0)
                <form method="POST" action="{{ route('tenant.roles.destroy', $r) }}" style="display:inline;margin:0"
                      class="needs-confirm" data-confirm-title="Delete {{ $r->name }}?" data-confirm-ok="Delete" data-confirm-ok-color="red">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="xlink d">Delete</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</section>
@endsection
