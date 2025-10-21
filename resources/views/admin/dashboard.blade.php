<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Админка — Сеансы</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui;padding:24px}
    table{border-collapse:collapse;width:100%;margin-top:16px}
    th,td{border:1px solid #ddd;padding:8px;text-align:left}
    form.inline{display:inline}
    .ok{background:#e8f7e8;border:1px solid #b6e3b6;padding:8px;border-radius:6px;margin-bottom:12px;display:inline-block}
    input,select{padding:6px 8px;border:1px solid #ccc;border-radius:6px}
    button{padding:6px 10px;border:1px solid #222;background:#222;color:#fff;border-radius:6px;cursor:pointer}
    button.link{background:#fff;color:#222}
  </style>
</head>
<body>
  <h1>Админка — Сеансы</h1>

  @if(session('ok'))
    <div class="ok">{{ session('ok') }}</div>
  @endif

  <h3>Создать сеанс</h3>
  <form method="post" action="{{ route('admin.showtimes.create') }}">
    @csrf
    <label>Фильм:
      <select name="movie_id" required>
        @foreach($movies as $m)
          <option value="{{ $m->id }}">{{ $m->title }}</option>
        @endforeach
      </select>
    </label>
    <label>Зал:
      <select name="hall_id" required>
        @foreach($halls as $h)
          <option value="{{ $h->id }}">{{ $h->name }}</option>
        @endforeach
      </select>
    </label>
    <label>Начало: <input type="datetime-local" name="starts_at" required></label>
    <label>База ₽: <input type="number" name="price_base" step="0.01" min="0" value="500"></label>
    <button type="submit">Создать</button>
  </form>

  <h3>Сеансы</h3>
  <table>
    <thead>
      <tr><th>ID</th><th>Время</th><th>Фильм</th><th>Зал</th><th>Цена</th><th>Статус</th><th>Действия</th></tr>
    </thead>
    <tbody>
      @foreach($showtimes as $s)
        <tr>
          <td>{{ $s->id }}</td>
          <td>{{ $s->starts_at }}</td>
          <td>{{ $s->movie->title }}</td>
          <td>{{ $s->hall->name }}</td>
          <td>{{ $s->price_base }}</td>
          <td>{{ $s->status }}</td>
          <td>
            <form class="inline" method="post" action="{{ route('admin.showtimes.toggle',$s->id) }}">
              @csrf <button type="submit" class="link">{{ $s->status==='OPEN'?'Поставить на паузу':'Открыть продажи' }}</button>
            </form>
            <form class="inline" method="post" action="{{ route('admin.showtimes.delete',$s->id) }}" onsubmit="return confirm('Удалить сеанс?');">
              @csrf @method('DELETE') <button type="submit" class="link">Удалить</button>
            </form>
            <a class="link" href="{{ route('showtime.view',$s->id) }}">Открыть</a>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
