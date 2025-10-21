<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Билет #{{ $b->code }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: system-ui; padding:24px; }
    .card { max-width:560px; border:1px solid #ddd; border-radius:12px; padding:16px; }
    .row { margin:6px 0; } .muted { color:#666; font-size:14px; }
  </style>
</head>
<body>
  <div class="card">
    <h2>Билет</h2>
    <div class="row"><b>Фильм:</b> {{ $b->showtime->movie->title }}</div>
    <div class="row"><b>Зал:</b> {{ $b->showtime->hall->name }}</div>
    <div class="row"><b>Сеанс:</b> {{ $b->showtime->starts_at->format('d.m.Y H:i') }}</div>
    <div class="row"><b>Место:</b> ряд {{ $b->seat->row }}, место {{ $b->seat->number }}</div>
    <div class="row"><b>Статус:</b> {{ $b->status }}</div>
    @if($b->qrcode_path)
      <div class="row"><img src="/{{ $b->qrcode_path }}" alt="QR" width="200" height="200"></div>
    @endif
    <div class="muted">Код: {{ $b->code }}</div>
  </div>
</body>
</html>