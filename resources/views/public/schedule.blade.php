<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Расписание</title></head>
<body style="font-family:system-ui;padding:24px">
  <h1>Расписание</h1>
  <ul>
    @foreach($showtimes as $s)
      <li>
        {{ $s->starts_at->format('Y-m-d H:i') }} —
        <a href="{{ route('showtime.view',$s->id) }}"><b>{{ $s->movie->title }}</b></a>
        ({{ $s->hall->name }})
      </li>
    @endforeach
  </ul>
</body></html>
