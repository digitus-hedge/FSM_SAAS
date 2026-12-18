@extends('layouts.admin')
@section('title', 'Checklists')

@section('content')
@include('layouts._page_ui')
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>Checklists</h1>
    <div class="xsub">Forms technicians fill in on a job. {{ $limit === null ? 'No limit on your plan.' : 'Your plan allows ' . $limit . ' active checklists.' }}</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.checklists.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New checklist</span>
    </a>
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr><th>Name</th><th>Published</th><th>Status</th><th>Used by</th><th>Updated</th><th class="r"></th></tr></thead>
    <tbody>
    @forelse ($templates as $t)
      @php($pub = $t->versions->firstWhere('status', 'published'))
      <tr>
        <td><a href="{{ route('admin.checklists.show', $t) }}" style="font-weight:700;color:var(--ink);text-decoration:none">{{ $t->name }}</a>
          @if ($t->description)<div style="font:500 11.5px var(--font-body);color:var(--muted);margin-top:2px">{{ $t->description }}</div>@endif</td>
        <td>{{ $pub ? 'Version ' . $pub->version_no : ($t->versions->firstWhere('status', 'draft') ? 'Draft only' : 'None') }}</td>
        <td><span class="xsd {{ $t->status === 'active' ? 't-ok' : 't-mu' }}"><i></i>{{ ucfirst($t->status) }}</span></td>
        <td>{{ count($categories[$t->id] ?? []) }} categories, {{ count($assets[$t->id] ?? []) }} assets</td>
        <td>{{ $t->updated_at?->format('j M Y') }}</td>
        <td>
          <div class="xrow">
            <form method="POST" action="{{ route('admin.checklists.duplicate', $t) }}" style="margin:0">@csrf<button class="xb" style="height:30px">Duplicate</button></form>
            @if ($t->status === 'active')
              <form method="POST" action="{{ route('admin.checklists.archive', $t) }}" style="margin:0">@csrf<button class="xb" style="height:30px">Archive</button></form>
            @endif
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="xempty">No checklists yet.</td></tr>
    @endforelse
    </tbody>
  </table>
</section>
@endsection
