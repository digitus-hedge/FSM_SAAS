<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Sign in to continue</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#FBFAF6;color:#1B1A24;font-family:system-ui,sans-serif;font-size:14px;line-height:1.5;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#fff;border:1px solid #E6E4EE;border-radius:14px;padding:28px 24px;width:100%;max-width:380px;text-align:center}
h1{font-size:22px;font-weight:800;margin-bottom:8px}
p{color:#5F5D6E;margin-bottom:22px}
.btn{display:block;width:100%;padding:12px 18px;border-radius:999px;font-weight:700;font-size:14px;text-decoration:none;margin-top:10px}
.primary{background:var(--brand);color:var(--brand-ink)}
.ghost{background:#fff;color:#1B1A24;border:1px solid #E6E4EE}
</style>
@include('layouts._public_brand')
</head>
<body>
<div class="card">
    <h1>Sign in to continue</h1>
    <p>Sign in to report a problem with this equipment.</p>
    <a class="btn ghost" href="{{ route('login') }}">Staff sign in</a>
    <a class="btn primary" href="{{ route('client.sign-in', ['next' => '/q/' . $hash]) }}">Client sign in</a>
</div>
</body>
</html>
