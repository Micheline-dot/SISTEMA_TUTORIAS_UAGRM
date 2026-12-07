{{-- (+) CU33 Asistencia, abandono, ocupación de cupos y horarios más demandados --}}
@php
    $s = $a['resumen'];
    $nivel = fn (?int $v, int $bueno, int $malo, bool $alto = true) => $v === null ? '' : ($alto
        ? ($v >= $bueno ? 'ok' : ($v < $malo ? 'alerta' : 'medio'))
        : ($v <= $bueno ? 'ok' : ($v > $malo ? 'alerta' : 'medio')));
    $estados = ['PUBLICADO' => 'Publicada', 'FINALIZADO' => 'Concluida', 'CANCELADO' => 'Cancelada'];
@endphp

<div class="kpis">
    <div class="kpi"><div class="valor">{{ $s['asistencia'] === null ? '—' : $s['asistencia'].'%' }}</div><div class="nombre">Tasa de asistencia</div><div class="extra">asistió o confirmó / inscripciones</div></div>
    <div class="kpi"><div class="valor">{{ $s['abandono'] === null ? '—' : $s['abandono'].'%' }}</div><div class="nombre">Tasa de abandono</div><div class="extra">canceladas + retiradas / inscripciones</div></div>
    <div class="kpi"><div class="valor">{{ $s['ocupacion'] === null ? '—' : $s['ocupacion'].'%' }}</div><div class="nombre">Ocupación de cupos</div><div class="extra">{{ $s['cupos_libres'] }} cupos libres</div></div>
    <div class="kpi"><div class="valor">{{ $s['llenas'] }}</div><div class="nombre">Tutorías llenas</div><div class="extra">{{ $s['inscripciones'] }} inscripciones en el periodo</div></div>
</div>

<section class="panel">
    <h2>Horarios más demandados</h2>
    <p class="nota">Inscripciones vigentes según el día y la hora de inicio del horario de cada tutoría.</p>
    @include('livewire.reportes._mapa-calor', ['mapa' => $a['horarios']])
</section>

<section class="panel">
    <h2>Participación por tutoría</h2>
    @if ($a['tutorias'] === [])
        <div class="vacio-txt">No hay tutorías publicadas todavía.</div>
    @else
        <div class="tabla">
            <table>
                <thead><tr><th>Tutoría</th><th>Tutor</th><th>Estado</th><th class="num">Inscripciones</th><th class="num">Ocupación</th><th class="num">Asistencia</th><th class="num">Abandono</th></tr></thead>
                <tbody>
                    @foreach ($a['tutorias'] as $c)
                        <tr wire:key="part-{{ $c['id'] }}">
                            <td>{{ $c['titulo'] }}</td>
                            <td>{{ $c['tutor'] }}</td>
                            <td><span class="chip {{ $c['estado'] }}">{{ $estados[$c['estado']] ?? $c['estado'] }}</span></td>
                            <td class="num">{{ $c['total'] }}</td>
                            <td class="num">@if ($c['ocupacion'] === null) — @else <span class="chip {{ $nivel($c['ocupacion'], 70, 30) }}">{{ $c['efectivas'] }}/{{ $c['cupos'] }} · {{ $c['ocupacion'] }}%</span> @endif</td>
                            <td class="num">@if ($c['asistencia'] === null) — @else <span class="chip {{ $nivel($c['asistencia'], 60, 30) }}">{{ $c['asistencia'] }}%</span> @endif</td>
                            <td class="num">@if ($c['abandono'] === null) — @else <span class="chip {{ $nivel($c['abandono'], 15, 40, false) }}">{{ $c['abandono'] }}%</span> @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
