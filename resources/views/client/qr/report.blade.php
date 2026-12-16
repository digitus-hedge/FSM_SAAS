<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Report a problem — {{ \App\Models\Tenant::current()->name }}</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#FBFAF6;color:#1B1A24;font-size:14px;line-height:1.5}
.wrap{max-width:560px;margin:0 auto;padding:28px 20px 60px}
.back{color:#5F5D6E;font-size:13px;text-decoration:none;font-weight:600;display:inline-block;margin-bottom:14px}
h1{font-size:22px;font-weight:800;margin-bottom:16px}
.card{background:#fff;border:1px solid #E6E4EE;border-radius:14px;padding:22px;margin-bottom:14px}
.asset{background:var(--brand-soft)}
.asset .code{font-weight:700}
.asset .sub{color:#5F5D6E;font-size:13px;margin-top:2px}
.field{margin-bottom:16px}
label{display:block;font-weight:700;font-size:13px;margin-bottom:6px}
select,textarea,input[type=file]{width:100%;padding:10px 12px;border:1px solid #E6E4EE;border-radius:10px;font:inherit;font-size:13.5px}
textarea{resize:vertical}
.err{color:#C2381B;font-size:12px;margin-top:4px}
.open{border:1px solid #E6E4EE;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:13px}
.open a{font-weight:700;color:inherit}
.chk{display:flex;gap:8px;align-items:flex-start;margin-top:10px;font-weight:600}
.chk input{margin-top:4px}
.btn{display:inline-block;background:var(--brand);color:var(--brand-ink);font-weight:700;padding:11px 22px;border-radius:999px;border:0;cursor:pointer;font-size:13.5px;font-family:inherit}
</style>
@include('layouts._public_brand')
</head>
<body>
<div class="wrap">
    <a href="{{ route('portal.dashboard') }}" class="back">← Your portal</a>
    <h1>Report a problem</h1>

    <div class="card asset">
        <div class="code">{{ $asset->asset_code }} &middot; {{ $asset->name }}</div>
        <div class="sub">{{ $asset->client?->name }} &middot; {{ $asset->site?->name }}</div>
        @if ($asset->location_within_site)
            <div class="sub">{{ $asset->location_within_site }}</div>
        @endif
    </div>

    <div class="card">
        <form method="POST" action="{{ route('portal.qr.report.store', $asset->qr_hash) }}" enctype="multipart/form-data" id="qr-report-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            @if ($open->isNotEmpty())
                <div class="open">
                    @foreach ($open as $o)
                        <div>A problem was already reported for this asset and is still open: <a href="{{ route('portal.requests.show', $o) }}">{{ $o->sr_number }}</a>, {{ ucfirst(str_replace('_', ' ', $o->status)) }}.</div>
                    @endforeach
                    <label class="chk"><input type="checkbox" name="confirm_different" value="1" @checked(old('confirm_different'))> Yes, this is a different problem.</label>
                    @error('confirm_different')<div class="err">{{ $message }}</div>@enderror
                </div>
            @endif

            <div class="field">
                <label>What's the problem?</label>
                <textarea name="description" rows="5" required>{{ old('description') }}</textarea>
                @error('description')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label>Photos (optional, up to 10)</label>
                <input type="file" name="photos[]" accept="image/*" multiple>
                @error('photos')<div class="err">{{ $message }}</div>@enderror
                @error('photos.*')<div class="err">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn" id="qr-report-btn">Send report</button>
        </form>
    </div>
</div>
<script>
document.getElementById('qr-report-form').addEventListener('submit', function () {
    var b = document.getElementById('qr-report-btn'); b.disabled = true; b.textContent = 'Sending…';
});
</script>
</body>
</html>
