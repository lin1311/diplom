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
    h1 { margin: 0 0 8px; }
    .legend { margin: 6px 0 14px; font-size: 14px; color:#333; }
    .grid { display: grid; gap: var(--gap); }
    .row  { display: grid; grid-template-columns: repeat({{ $cols }}, var(--cell)); gap: var(--gap); align-items:center; }
    .seat { width:var(--cell); height:var(--cell); border:1px solid #ccc; border-radius:6px;
            display:flex; align-items:center; justify-content:center; font-size:12px; cursor:pointer; user-select:none; transition:opacity .15s ease, background .15s ease, border-color .15s ease; }
    .seat:hover { border-color:#888; }
    .vip   { border-color:#f39; }
    .taken { background:#eee; color:#999; border-color:#ddd; cursor:not-allowed; }
    .held  { background:#fff7cc; border-color:#d4b200; }
    .disabled { pointer-events:none; opacity:.6; }
    .meta { margin-top:12px; color:#333; }
    .toolbar { margin-top:16px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    button { padding:8px 12px; border:1px solid #222; background:#222; color:#fff; border-radius:8px; cursor:pointer; }
    button.secondary { background:#fff; color:#222; }
    button:hover { opacity:.9; }
    .pill { display:inline-block; padding:4px 8px; background:#f2f2f2; border-radius:999px; font-size:12px; margin-right:6px; }
  </style>
</head>
<body>
  <p><a href="{{ route('home') }}">← Расписание</a></p>
  <h1>{{ $showtime->movie->title }}</h1>
  <p>{{ $showtime->hall->name }} • {{ $showtime->starts_at->format('d.m H:i') }}</p>

  <div class="legend">Сцена ↑ • Серый = занято • Розовая рамка = VIP • Жёлтый = выбрано (ваш HOLD)</div>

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

  <p class="meta">
    Базовая цена: {{ number_format($showtime->price_base, 0, '.', ' ') }} ₽
    @if($showtime->status !== 'OPEN') — продажи на паузе @endif
  </p>

  <div class="toolbar">
    <div id="selectionInfo" class="pill">Выбрано: 0</div>
    <button id="paySelected" class="secondary" disabled>Купить выбранные (0)</button>
    <button id="clearSelected" class="secondary" disabled>Очистить выбор</button>
  </div>

  <script>
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const hall  = document.getElementById('hall');
    const showtimeId = hall.dataset.showtime;

    const selected = new Map(); // seatId -> {code,row,number}

    const selectionInfo = document.getElementById('selectionInfo');
    const payBtn = document.getElementById('paySelected');
    const clearBtn = document.getElementById('clearSelected');

    function updateToolbar(){
      const n = selected.size;
      selectionInfo.textContent = `Выбрано: ${n}`;
      payBtn.textContent = `Купить выбранные (${n})`;
      payBtn.disabled = n === 0;
      clearBtn.disabled = n === 0;
    }

    async function readBody(res) {
      const ct = res.headers.get('content-type') || '';
      try { if (ct.includes('application/json')) { const d=await res.json(); return d?.error || d?.message || JSON.stringify(d); } } catch(e){}
      try { return await res.text(); } catch(e){ return ''; }
    }

    // HOLD/Cancel по клику
    hall.addEventListener('click', async (e) => {
      const seat = e.target.closest('.seat');
      if (!seat) return;

      const seatId = seat.dataset.seatId;
      if (!seatId || seat.classList.contains('taken')) return;

      if (seat.classList.contains('held')) {
        // cancel
        try {
          const code = selected.get(seatId)?.code;
          if (!code) return;
          seat.classList.add('disabled');
          const res = await fetch(`{{ url('/bookings') }}/${code}/cancel`, {
            method:'POST', headers:{'X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
          });
          seat.classList.remove('disabled');
          if (res.ok) {
            seat.classList.remove('held');
            selected.delete(seatId);
            updateToolbar();
          } else {
            alert(await readBody(res) || 'Не удалось снять бронь');
          }
        } catch (err) {
          seat.classList.remove('disabled');
          alert('Сеть недоступна. Попробуйте ещё раз.');
          console.error(err);
        }
        return;
      }

      // hold
      seat.classList.add('disabled');
      try {
        const res = await fetch('{{ route('booking.hold') }}', {
          method: 'POST',
          headers: { 'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest','Accept':'application/json' },
          body: JSON.stringify({ showtime_id: showtimeId, seat_id: seatId })
        });

        if (res.status === 201) {
          const data = await res.json().catch(()=>({}));
          seat.classList.remove('disabled');
          seat.classList.add('held');
          selected.set(seatId, { code: data.code, row: seat.dataset.row, number: seat.dataset.number });
          updateToolbar();
        } else if (res.status === 409) {
          seat.classList.remove('disabled');
          seat.classList.add('taken');
          alert('Место только что заняли. Выберите другое.');
        } else {
          seat.classList.remove('disabled');
          alert(await readBody(res) || 'Ошибка бронирования');
        }
      } catch (err) {
        seat.classList.remove('disabled');
        alert('Сеть недоступна. Попробуйте ещё раз.');
        console.error(err);
      }
    });

    // Очистить все наши HOLD
    clearBtn.addEventListener('click', async () => {
      const toCancel = Array.from(selected.entries());
      for (const [seatId, info] of toCancel) {
        try {
          const res = await fetch(`{{ url('/bookings') }}/${info.code}/cancel`, {
            method:'POST', headers:{'X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
          });
          if (res.ok) {
            document.querySelector(`.seat[data-seat-id="${seatId}"]`)?.classList.remove('held');
            selected.delete(seatId);
          }
        } catch {}
      }
      updateToolbar();
    });

    // Одна новая вкладка со всеми билетами
    function openTicketsInOneTab(links){
      const html = `<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>Билеты (${links.length})</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:0;padding:16px;background:#f7f7f7}
  h1{margin:0 0 16px;font-size:20px}
  .wrap{display:grid;gap:16px}
  .ticket{height:520px;border:1px solid #ddd;border-radius:12px;background:#fff}
  .links{margin-top:12px;font-size:14px}
  .links a{color:#0b74de;text-decoration:none}
  .links a:hover{text-decoration:underline}
</style></head>
<body>
  <h1>Ваши билеты (${links.length})</h1>
  <div class="wrap">
    ${links.map(u => `<iframe class="ticket" src="${u}" loading="lazy" referrerpolicy="no-referrer"></iframe>`).join('')}
  </div>
  <div class="links"><p>Если билеты не загрузились, откройте по ссылкам:</p>
    <ul>${links.map(u => `<li><a href="${u}" target="_blank" rel="noopener">${u}</a></li>`).join('')}</ul>
  </div>
</body></html>`;
      const win = window.open('', '_blank');
      if (!win) { alert('Разрешите всплывающие окна и повторите.'); return; }
      win.document.open(); win.document.write(html); win.document.close();
    }

    // Оплатить все выбранные — и показать все билеты в одной вкладке
    document.getElementById('paySelected').addEventListener('click', async () => {
      const codes = Array.from(selected.values()).map(v => v.code);
      if (!codes.length) return;

      try {
        const res = await fetch(`{{ route('booking.payBatch') }}`, {
          method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},
          body: JSON.stringify({ codes })
        });

        if (!res.ok) { alert(await readBody(res) || 'Ошибка оплаты'); return; }

        const payload = await res.json().catch(()=>({}));
        const tickets = payload.tickets || [];
        if (!tickets.length) { alert('Оплачено, но ссылки не получены.'); return; }

        openTicketsInOneTab(tickets);

        selected.clear();
        document.querySelectorAll('.seat.held').forEach(el => el.classList.remove('held'));
        updateToolbar();
      } catch (err) {
        alert('Сеть недоступна. Попробуйте ещё раз.');
        console.error(err);
      }
    });

    updateToolbar();
  </script>
</body>
</html>

