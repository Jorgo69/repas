<!doctype html>
<html lang="fr">
<body style="margin:0;background:#F7F2F5;font-family:system-ui,Roboto,sans-serif;color:#2B1220">
<div style="max-width:480px;margin:0 auto;padding:24px 16px">
<div style="background:#fff;border-radius:16px;padding:24px">
<h1 style="font-size:20px;margin:0 0 12px">{{ $title }}</h1>
<p style="font-size:16px;line-height:1.5;margin:0;white-space:pre-line">{{ $body }}</p>
@if ($url)
<p style="margin:20px 0 0"><a href="{{ $url }}" style="display:inline-block;background:#7A1445;color:#fff;text-decoration:none;font-weight:600;padding:14px 20px;border-radius:12px">{{ $action }}</a></p>
@endif
</div>
@if ($stopUrl)
<p style="font-size:14px;text-align:center;margin:16px 0 0"><a href="{{ $stopUrl }}" style="color:#7A1445">Ne plus recevoir ces emails</a></p>
@endif
</div></body></html>
