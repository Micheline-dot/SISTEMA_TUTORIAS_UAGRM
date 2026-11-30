<div class="cal">
    <style>
        .cal { display: grid; gap: 16px; max-width: 1150px; }
        .cal .barra { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; background: white; border-radius: 12px; padding: 12px 16px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); }
        .cal .barra h2 { margin: 0 auto 0 0; font-size: 17px; color: #172b4d; }
        .cal .btn { padding: 8px 14px; border: 0; border-radius: 8px; background: #e9eef5; color: #243047; font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; }
        .cal .btn.pri { background: #174ea6; color: white; }
        .cal .semana { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px; }
        .cal .dia { background: white; border-radius: 12px; padding: 10px; min-height: 160px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); display: flex; flex-direction: column; gap: 6px; }
        .cal .dia.hoy { outline: 2px solid #174ea6; }
        .cal .dia-cab { font-size: 12px; font-weight: 700; color: #65738a; text-transform: uppercase; letter-spacing: .3px; }
        .cal .dia-cab strong { display: block; font-size: 20px; color: #172b4d; letter-spacing: 0; }
        .cal .sesion { border-radius: 8px; padding: 7px 8px; font-size: 12.5px; line-height: 1.35; text-decoration: none; display: block; border-left: 4px solid; }
        .cal .sesion.ESTUDIANTE { background: #eef4ff; color: #1f3d6e; border-color: #2f6fd6; }
        .cal .sesion.TUTOR { background: #fff6e0; color: #6b4a0c; border-color: #d99a11; }
        .cal .sesion.hecha { opacity: .55; }
        .cal .sesion.ACADEMICO { background: #eef1f6; color: #52657e; border-color: #b8c4d6; font-size: 12px; }
        .cal .sesion strong { display: block; font-size: 12.5px; }
        .cal .sesion .hora { font-weight: 700; }
        .cal .vacio { color: #a0aec0; font-size: 12px; margin-top: auto; text-align: center; }
        .cal .leyenda { display: flex; gap: 14px; font-size: 13px; color: #52657e; flex-wrap: wrap; }
        .cal .leyenda span::before { content: ""; display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: middle; }
        .cal .leyenda .e::before { background: #2f6fd6; }
        .cal .leyenda .t::before { background: #d99a11; }
        .cal .leyenda .a::before { background: #b8c4d6; }
        .cal .panel { background: white; border-radius: 12px; padding: 16px 18px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); }
        .cal .panel h3 { margin: 0 0 10px; font-size: 15.5px; color: #172b4d; }
        .cal .prox { display: grid; grid-template-columns: 80px 1fr; gap: 10px; padding: 9px 0; border-top: 1px solid #eef2f7; font-size: 14px; }
        .cal .prox:first-of-type { border-top: 0; }
        .cal .prox .f { font-weight: 800; color: #174ea6; }
        .cal .prox a { color: #174ea6; }
        @media (max-width: 900px) { .cal .semana { grid-template-columns: 1fr; } .cal .dia { min-height: 0; } }
    </style>

    @php
        $dias = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
        $f = fn (string $d) => \Illuminate\Support\Carbon::parse($d);
        $rangos = $f($semanaDatos['from'])->format('d/m').' – '.$f($semanaDatos['to'])->format('d/m/Y');
        $verCurso = fn ($s) => $s->role === 'TUTOR' ? route('tutor.tutoria', $s->courseId) : route('estudiante.tutoria', $s->courseId);
    @endphp

    <div class="barra">
        <h2>Semana del {{ $rangos }}</h2>
        <button class="btn" wire:click="anterior" aria-label="Semana anterior">‹ Anterior</button>
        <button class="btn pri" wire:click="hoy">Hoy</button>
        <button class="btn" wire:click="siguiente" aria-label="Semana siguiente">Siguiente ›</button>
    </div>

    <div class="leyenda"><span class="e">Tutorías en las que estoy inscrito</span><span class="t">Tutorías que dicto</span><span class="a">Mi horario académico (<a href="{{ route('horario') }}" wire:navigate style="color:#174ea6">editar</a>)</span></div>

    <div class="semana">
        @foreach ($semanaDatos['days'] as $fecha => $sesiones)
            <div class="dia {{ $fecha === $hoyFecha ? 'hoy' : '' }}" wire:key="dia-{{ $fecha }}">
                <div class="dia-cab">{{ $dias[$loop->index] }} <strong>{{ $f($fecha)->format('d') }}</strong></div>
                @foreach ($bloques[$loop->index + 1] ?? [] as $b)
                    <div class="sesion ACADEMICO" wire:key="b-{{ $fecha }}-{{ $b->id }}"><span class="hora">{{ $b->startTime }}–{{ $b->endTime }}</span> {{ $b->label() }}</div>
                @endforeach
                @forelse ($sesiones as $s)
                    <a class="sesion {{ $s->role }} {{ $s->completed ? 'hecha' : '' }}" href="{{ $verCurso($s) }}" wire:navigate wire:key="s-{{ $s->courseId }}-{{ $s->topicId }}-{{ $s->role }}">
                        @if ($s->startTime) <span class="hora">{{ $s->startTime }}{{ $s->endTime ? '–'.$s->endTime : '' }}</span> @endif
                        <strong>{{ $s->courseTitle }}</strong>
                        {{ $s->topicName }}
                        @if ($s->location) <br>📍 {{ $s->locationIsLink() ? 'En línea' : $s->location }} @endif
                    </a>
                @empty
                    <div class="vacio">—</div>
                @endforelse
            </div>
        @endforeach
    </div>

    <section class="panel">
        <h3>Próximas sesiones</h3>
        @forelse ($proximas as $s)
            <div class="prox">
                <div class="f">{{ $f($s->date)->format('d/m') }}<br><span style="font-weight:600;color:#65738a;font-size:13px;">{{ $s->startTime ?? 'Sin hora' }}</span></div>
                <div>
                    <strong>{{ $s->topicName }}</strong> · <a href="{{ $verCurso($s) }}" wire:navigate>{{ $s->courseTitle }}</a>
                    <span style="color:#8492a6;">({{ $s->role === 'TUTOR' ? 'la dictas' : 'con '.$s->counterpart }})</span>
                    @if ($s->location)
                        <br>📍 @if ($s->locationIsLink())<a href="{{ $s->location }}" target="_blank" rel="noopener noreferrer">Unirse a la sesión en línea</a>@else{{ $s->location }}@endif
                    @endif
                </div>
            </div>
        @empty
            <p style="margin:0;color:#718096;font-size:14px;">No tienes sesiones en los próximos 30 días. Las sesiones aparecen cuando el tutor asigna fecha a los temas del temario.</p>
        @endforelse
    </section>
</div>
