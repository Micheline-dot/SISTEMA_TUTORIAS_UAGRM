{{-- (+) CU33 Encuesta por pregunta, moderación (CU32) y embudo de tutores --}}
@php
    $enc = $a['encuesta'];
    $m = $a['moderacion'];
    $e = $a['embudo'];
    $maxEmbudo = max(1, $e['enviadas'], $e['tutores_habilitados']);
    $pasos = [
        ['Solicitudes enviadas', $e['enviadas']],
        ['Aprobadas', $e['aprobadas']],
        ['Rechazadas', $e['rechazadas']],
        ['Pendientes', $e['pendientes']],
        ['Tutores habilitados (actual)', $e['tutores_habilitados']],
        ['Con tutorías publicadas', $e['tutores_con_publicacion']],
    ];
@endphp

<section class="panel">
    <h2>Encuesta de satisfacción</h2>
    @if ($enc['respuestas'] === 0)
        <div class="vacio-txt">No hay encuestas respondidas en este periodo.</div>
    @else
        <p class="nota">{{ $enc['respuestas'] }} encuestas respondidas. Escala de 1 (muy en desacuerdo) a 5 (muy de acuerdo).</p>
        @foreach ($enc['preguntas'] as $q)
            <div class="fila" title="{{ $q['n'] }} respuestas">
                <span class="n">{{ $q['texto'] }}</span>
                <span class="pista"><span class="relleno" style="display:block;width: {{ $q['valor'] === null ? 0 : ($q['tipo'] === 'ESCALA' ? round($q['valor'] * 20) : $q['valor']) }}%"></span></span>
                <span class="v">{{ $q['valor'] === null ? '—' : ($q['tipo'] === 'ESCALA' ? $q['valor'] : $q['valor'].'%') }}</span>
            </div>
        @endforeach

        <div class="grid2" style="margin-top:16px">
            @foreach (['por_tutor' => 'Por tutor', 'por_categoria' => 'Por categoría'] as $clave => $titulo)
                <div class="tabla">
                    <table>
                        <thead><tr><th>{{ $titulo }}</th><th class="num">Encuestas</th><th class="num">Promedio</th><th class="num">Recomienda</th></tr></thead>
                        <tbody>
                            @foreach ($enc[$clave] as $x)
                                <tr>
                                    <td>{{ $x['nombre'] }}</td>
                                    <td class="num">{{ $x['respuestas'] }}</td>
                                    <td class="num">{{ $x['promedio'] ?? '—' }}</td>
                                    <td class="num">{{ $x['recomienda'] === null ? '—' : $x['recomienda'].'%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</section>

<div class="grid2">
    <section class="panel">
        <h2>Moderación de comentarios</h2>
        <div class="kpis">
            <div class="kpi"><div class="valor">{{ $m['pendientes'] }}</div><div class="nombre">Reportes pendientes</div></div>
            <div class="kpi"><div class="valor">{{ $m['eliminados'] }}</div><div class="nombre">Comentarios eliminados</div></div>
            <div class="kpi"><div class="valor">{{ $m['desestimados'] }}</div><div class="nombre">Reportes desestimados</div></div>
            <div class="kpi"><div class="valor">{{ $m['silenciados'] }}</div><div class="nombre">Silenciados por tutores</div><div class="extra">estado actual</div></div>
        </div>
        <p class="nota" style="margin-top:12px">Tiempo promedio de revisión:
            <strong>{{ $m['horas_revision'] === null ? 'sin reportes revisados' : $m['horas_revision'].' h' }}</strong>.
            @if ($m['pendientes'] > 0) <a href="{{ route('admin.comentarios') }}">Revisar reportes pendientes</a> @endif
        </p>
    </section>

    <section class="panel embudo">
        <h2>Embudo de tutores</h2>
        @foreach ($pasos as [$nombre, $valor])
            <div class="paso">
                <span>{{ $nombre }}</span>
                <span><span class="barra-e" style="display:block;width: {{ round($valor * 100 / $maxEmbudo) }}%"></span></span>
                <strong style="text-align:right">{{ $valor }}</strong>
            </div>
        @endforeach
        <p class="nota" style="margin-top:12px">
            Aprobación: <strong>{{ $e['tasa_aprobacion'] === null ? '—' : $e['tasa_aprobacion'].'%' }}</strong> ·
            Tutores que publicaron: <strong>{{ $e['tasa_publicacion'] === null ? '—' : $e['tasa_publicacion'].'%' }}</strong> ·
            Respuesta promedio: <strong>{{ $e['dias_respuesta'] === null ? 'sin datos' : $e['dias_respuesta'].' días' }}</strong>
        </p>
        <p class="nota">El tiempo de respuesta se registra desde esta versión; las solicitudes revisadas antes no tienen fecha de revisión.</p>
    </section>
</div>
