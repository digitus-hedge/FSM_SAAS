<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }}</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#FBFAF6;color:#1B1A24;font-family:system-ui,sans-serif;font-size:14px;line-height:1.5}
.wrap{max-width:480px;margin:0 auto;padding:60px 20px;text-align:center}
h1{font-size:22px;font-weight:800;margin-bottom:8px}
p{color:#5F5D6E;margin-bottom:22px}
.btn{display:inline-block;background:var(--brand);color:var(--brand-ink);font-weight:700;padding:11px 22px;border-radius:999px;text-decoration:none;font-size:13.5px}
</style>
@include('layouts._public_brand')
</head>
<body>
<div class="wrap">
    <h1>{{ $title }}</h1>
    <p>{{ $line }}</p>
    <a class="btn" href="{{ route('portal.dashboard') }}">Go to your portal</a>
</div>
</body>
</html>
