{{-- (+) CU33 Demanda por carrera, evolución mensual y demanda sin oferta --}}
@php
    $porCarrera = array_slice($a['por_carrera'], 0, 10);
    $maxCarrera = max(1, ...array_column($porCarrera ?: [['inscripciones' => 0]], 'inscripciones'));

    // Gráfico de líneas (SVG sin librerías).
    $ev = $a['evolucion'];
    $meses = array_keys($ev['meses']);
    $series = [
        'inscripciones' => ['Inscripciones', '#174ea6'],
        'calificaciones' => ['Calificaciones', '#e0a100'],
        'tutorias' => ['Tutorías iniciadas', '#1e8a4c'],
        'solicitudes' => ['Solicitudes de tutor', '#8e44ad'],
    ];
    $W = 720; $H = 230; $izq = 38; $der = 12; $arr = 12; $abajo = 30;
    $tope = max(4, (int) ceil($ev['maximo'] / 4) * 4);
    $n = count($meses);
    $x = fn (int $i) => $izq + ($n <= 1 ? ($W - $izq - $der) / 2 : $i * ($W - $izq - $der) / ($n - 1));
    $y = fn (int $v) => $arr + ($H - $arr - $abajo) * (1 - $v / $tope);
    $mesCorto = ['01' => 'ene', '02' => 'feb', '03' => 'mar', '04' => 'abr', '05' => 'may', '06' => 'jun', '07' => 'jul', '08' => 'ago', '09' => 'sep', '10' => 'oct', '11' => 'nov', '12' => 'dic'];
@endphp

@if ($a['brechas']['categorias'] !== [] || $a['brechas']['carreras'] !== [])
    <section class="panel">
        <h2>⚠ Demanda sin oferta suficiente</h2>
        <p class="nota">Categorías con inscripciones pero sin tutorías vigentes, sin cupos libres o con {{ \App\Business\Reportes\UseCases\GetAdminAnalytics::UMBRAL_PRESION }} o más inscripciones por tutoría; carreras con estudiantes y sin tutores (o con muchos estudiantes por tutor).</p>
        <div class="alertas">
            @foreach ($a['brechas']['categorias'] as $c)
                <div class="alerta-item"><strong>{{ $c['nombre'] }}</strong>
                    <span>{{ $c['inscripciones'] }} inscripciones ·
                        @if ($c['tutorias_vigentes'] === 0) ninguna tutoría vigente
                        @else {{ $c['tutorias_vigentes'] }} tutoría(s) vigente(s), {{ $c['cupos_libres'] }} cupos libres @endif
                    </span></div>
            @endforeach
            @foreach ($a['brechas']['carreras'] as $c)
                <div class="alerta-item"><strong>{{ $c['carrera'] }}</strong>
                    <span>{{ $c['estudiantes'] }} estudiantes ·
                        @if ($c['tutores'] === 0) ningún tutor de la carrera @else {{ $c['por_tutor'] }} estudiantes por tutor @endif
                    </span></div>
            @endforeach
        </div>
    </section>
@endif

<section class="panel linea">
    <h2>Evolución mensual</h2>
    <p class="nota">{{ $n }} meses ({{ $meses[0] ?? '' }} a {{ end($meses) ?: '' }}). Sin periodo se muestran los últimos 12 meses.</p>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Evolución mensual de inscripciones, calificaciones, tutorías y solicitudes">
        <g class="ejes">
            @foreach ([0, 1, 2, 3, 4] as $k)
                @php $v = (int) ($tope * $k / 4); @endphp
                <line x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" />
                <text x="{{ $izq - 6 }}" y="{{ $y($v) + 4 }}" text-anchor="end">{{ $v }}</text>
            @endforeach
        </g>
        @foreach ($meses as $i => $mes)
            @if ($n <= 12 || $i % (int) ceil($n / 12) === 0)
                <text x="{{ $x($i) }}" y="{{ $H - 10 }}" text-anchor="middle">{{ $mesCorto[substr($mes, 5, 2)] }}{{ substr($mes, 5, 2) === '01' || $i === 0 ? ' '.substr($mes, 2, 2) : '' }}</text>
            @endif
        @endforeach
        @foreach ($series as $clave => [$nombre, $color])
            @php $puntos = implode(' ', array_map(fn ($i) => round($x($i), 1).','.round($y($ev['meses'][$meses[$i]][$clave]), 1), array_keys($meses))); @endphp
            <polyline points="{{ $puntos }}" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
            @foreach ($meses as $i => $mes)
                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($ev['meses'][$mes][$clave]), 1) }}" r="3.5" fill="{{ $color }}"><title>{{ $nombre }} {{ $mes }}: {{ $ev['meses'][$mes][$clave] }}</title></circle>
            @endforeach
        @endforeach
    </svg>
    <div class="series">
        @foreach ($series as [$nombre, $color])
            <span><i style="background: {{ $color }}"></i>{{ $nombre }}</span>
        @endforeach
    </div>
</section>

<div class="grid2">
    <section class="panel">
        <h2>Inscripciones por carrera</h2>
        @forelse ($porCarrera as $c)
            <div class="fila" title="{{ $c['facultad'] }} · {{ $c['estudiantes'] }} estudiantes">
                <span class="n">{{ $c['carrera'] }}</span>
                <span class="pista"><span class="relleno" style="display:block;width: {{ round($c['inscripciones'] * 100 / $maxCarrera) }}%"></span></span>
                <span class="v">{{ $c['inscripciones'] }}</span>
            </div>
        @empty
            <div class="vacio-txt">No hay inscripciones en este periodo.</div>
        @endforelse
        @if (count($a['por_carrera']) > 10)
            <p class="nota" style="margin-top:10px">Se muestran las 10 carreras con más inscripciones; el CSV incluye todas.</p>
        @endif
    </section>

    <section class="panel">
        <h2>Oferta frente a demanda por categoría</h2>
        <div class="tabla">
            <table>
                <thead><tr><th>Categoría</th><th class="num">Inscripciones</th><th class="num">Vigentes</th><th class="num">Cupos libres</th><th class="num">Insc./tutoría</th></tr></thead>
                <tbody>
                    @foreach (array_filter($a['categorias'], fn ($c) => $c['inscripciones'] > 0 || $c['tutorias_vigentes'] > 0) as $c)
                        <tr>
                            <td>{{ $c['nombre'] }} @if ($c['sin_oferta']) <span class="chip alerta">Falta oferta</span> @endif</td>
                            <td class="num">{{ $c['inscripciones'] }}</td>
                            <td class="num">{{ $c['tutorias_vigentes'] }}</td>
                            <td class="num">{{ $c['cupos_libres'] }}</td>
                            <td class="num">{{ $c['presion'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel">
    <h2>Estudiantes y tutores por carrera</h2>
    <p class="nota">Estado actual según la carrera elegida en "Mi perfil".</p>
    @if ($a['carreras'] === [])
        <div class="vacio-txt">No hay carreras registradas.</div>
    @else
        <div class="tabla">
            <table>
                <thead><tr><th>Carrera</th><th>Facultad</th><th class="num">Estudiantes</th><th class="num">Tutores</th><th class="num">Estudiantes por tutor</th></tr></thead>
                <tbody>
                    @foreach ($a['carreras'] as $c)
                        @continue($c['estudiantes'] === 0 && $c['tutores'] === 0)
                        <tr>
                            <td>{{ $c['carrera'] }} @if ($c['sin_oferta']) <span class="chip alerta">Sin tutores suficientes</span> @endif</td>
                            <td>{{ $c['facultad'] }}</td>
                            <td class="num">{{ $c['estudiantes'] }}</td>
                            <td class="num">{{ $c['tutores'] }}</td>
                            <td class="num">{{ $c['por_tutor'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
