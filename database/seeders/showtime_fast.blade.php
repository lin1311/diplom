<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>{{ $showtime->movie->title }} — {{ $showtime->starts_at->format('d.m H:i') }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <style>
    :root { --cell:34px; --gap:6px; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; padding: 24px; }
    .grid { display:grid; gap: var(--gap); }
    .row  { display:grid; grid-template-columns: repeat({{ $cols }}, var(--cell)); gap: var(--gap); align-items:center; }
    .seat { width:var(--cell); height:var(--cell); border:1px solid #ccc; border-radius:6px;
            display:flex; align-items:center; justify-content:center; font-size:12px; cursor:pointer; user-select:none; transition:opacity .15s ease, background .15s ease, border-color .15s ease; }
    .vip   { border-color:#f39; }
    .taken { background:#eee; color:#999; border-color:#ddd; cursor:not-allowed; }
    .held  { background:#fff7cc; border-color:#d4b200; }
    .disabled { pointer-events:none; opacity:.6; }
    .pill { display:inline-block; padding:4px 8px; background:#f2f2f2; border-radius:999px; font-size:12px; margin-right:6px; }
    .toolbar { margin-top:16px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    button { padding:8px 12px; border:1px solid #222; background:#222; color:#fff; border-radius:8px; cursor:pointer; }
    button.secondary { background:#fff; color:#222; }
  </style>
</head>
<body>
  <p><a href="{{ route('home') }}">← Расписание</a></p>
  <h1>{{ $showtime->movie->title }}</h1>
  <p>{{ $showtime->hall->name }} • {{ $showtime->starts_at->format('d.m H:i') }}</p>

  <div class="grid" id="hall" data-showtime="{{ $showtime->id }}">
    @for ($r = 0; $r < $rows; $r++)
      <div class="row">
        @for ($c = 0; $c < $cols; $c++)
          @php
            $cell = $matrix[$r][$c];
            $num  = $c + 1;
            $isTaken = $cell && in_array($cell['id'], $occupied);
            $isVip   = $cell && $cell['type'] === 'VIP';
          @endphp
          <div class="seat {{ $isTaken ? 'taken' : '' }} {{ $isVip ? 'vip' : '' }}"
               data-seat-id="{{ $cell['id'] ?? '' }}"
               data-row="{{ $r+1 }}" data-number="{{ $num }}"
               title="Ряд {{ $r+1 }}, место {{ $num }}">{{ $num }}</div>
        @endfor
      </div>
    @endfor
  </div>

  <div class="toolbar">
    <div id="selectionInfo" class="pill">Выбрано: 0</div>
    <button id="paySelected" class="secondary" disabled>Купить выбранные (0)</button>
    <button id="clearSelected" class="secondary" disabled>Очистить выбор</button>
  </div>

  <script>
    // тот же JS, что и в вашей текущей версии showtime, можно перенести 1-в-1
    // (мы уже делали вариант с мультивыбором и одной вкладкой со всеми билетами)
    // Если нужно — я вставлю его сюда целиком по вашему сигналу.
  </script>
</body>
</html>
