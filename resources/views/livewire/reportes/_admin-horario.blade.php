{{-- (+) CU33 Compatibilidad de las tutorías vigentes con el horario académico (CU30) --}}
@php $h = $a; @endphp

<div class="kpis">
    <div class="kpi"><div class="valor">{{ $h['pct_con_horario'] === null ? '—' : $h['pct_con_horario'].'%' }}</div><div class="nombre">Estudiantes con horario cargado</div><div class="extra">{{ $h['estudiantes_con_horario'] }} de {{ $h['estudiantes_activos'] }}</div></div>
    <div class="kpi"><div class="valor">{{ $h['pct_tutorias_con_horario'] === null ? '—' : $h['pct_tutorias_con_horario'].'%' }}</div><div class="nombre">Tutorías vigentes con horario</div><div class="extra">{{ $h['tutorias_con_horario'] }} de {{ $h['tutorias_vigentes'] }}</div></div>
    <div class="kpi"><div class="valor">{{ $h['compatibilidad_promedio'] === null ? '—' : $h['compatibilidad_promedio'].'%' }}</div><div class="nombre">Compatibilidad promedio</div><div class="extra">tutorías que no chocan con el horario</div></div>
    <div class="kpi"><div class="valor">{{ $h['pct_con_alguna_compatible'] === null ? '—' : $h['pct_con_alguna_compatible'].'%' }}</div><div class="nombre">Con al menos una tutoría compatible</div><div class="extra">{{ $h['evaluados'] }} estudiantes evaluados</div></div>
</div>

<section class="panel">
    <h2>¿Cómo se calcula?</h2>
    <p class="nota" style="margin:0">
        Para cada estudiante con horario académico se comparan las sesiones futuras de las tutorías publicadas (sin contar las suyas)
        con sus clases. Una tutoría es compatible si ninguna sesión choca. La compatibilidad promedio es el porcentaje de tutorías compatibles por estudiante.
        Este reporte muestra el estado actual y no depende del periodo.
        @if ($h['muestra_limitada'])
            Se evaluaron los primeros {{ \App\Business\Reportes\UseCases\GetAdminAnalytics::MAX_ESTUDIANTES_HORARIO }} estudiantes con horario.
        @endif
    </p>
    @if ($h['pct_tutorias_con_horario'] !== null && $h['pct_tutorias_con_horario'] < 100)
        <div class="alerta-item" style="margin-top:12px">Hay tutorías vigentes sin horario: no se pueden recomendar por horario ni aparecen en el calendario.</div>
    @endif
</section>
