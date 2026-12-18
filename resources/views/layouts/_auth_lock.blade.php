{{-- Brand lockup of the sign-in pages: the Aiywah logo (platform, root address) or the company's logo and name (company address). --}}
<div class="za-lock">
    @if ($auCompany)
        <span class="za-co">
            @if (! empty($auTenant->logo_path))
                <span class="zsq lg img"><img src="{{ \Illuminate\Support\Facades\Storage::url($auTenant->logo_path) }}" alt=""></span>
            @else
                <span class="zsq lg">{{ strtoupper(mb_substr($auTenant->name, 0, 2)) }}</span>
            @endif
            <b>{{ $auTenant->name }}</b>
        </span>
        <span class="za-dv"></span><small>Workspace</small>
    @else
        <i class="zlogo za-lg" role="img" aria-label="aiywah"></i>
        @hasSection('lock_label')
            <span class="za-dv"></span><small>@yield('lock_label')</small>
        @endif
    @endif
</div>
