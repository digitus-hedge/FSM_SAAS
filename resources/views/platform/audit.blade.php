@extends('layouts.platform')
@section('title', 'Audit log')
@section('content')
<div class="xph">
    <div class="xph-r">
        <div class="xph-t">
            <h1>Audit log</h1>
            <div class="xsub">Platform sign-ins, workspace status changes, invitations and support sessions.</div>
            <div class="xrs"><span><b>{{ number_format($page->total()) }}</b> events</span></div>
        </div>
    </div>
</div>
<section class="xc">
    @if (count($rows))
    <div class="xtw">
        <table class="xtbl">
            <thead><tr><th>When</th><th>Workspace</th><th>Event</th><th>By</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr><td class="mu">{{ $r['full'] }}</td><td><b>{{ $r['who'] }}</b></td><td>{{ $r['what'] }}</td><td class="mu">{{ $r['actor'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($page->hasPages())<div class="xfoot" style="display:flex;gap:8px;justify-content:space-between;align-items:center">
        <span>Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</span>
        <span style="display:flex;gap:8px">
            @if ($page->previousPageUrl())<a class="xb sm" href="{{ $page->previousPageUrl() }}">Previous</a>@endif
            @if ($page->nextPageUrl())<a class="xb sm" href="{{ $page->nextPageUrl() }}">Next</a>@endif
        </span></div>@endif
    @else
        <div class="xempty"><b>No events yet</b><small>Platform events appear here.</small></div>
    @endif
</section>
@endsection
