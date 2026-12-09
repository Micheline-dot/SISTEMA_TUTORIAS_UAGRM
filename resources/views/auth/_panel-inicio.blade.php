{{-- (+) CU27 Panel de inicio por rol --}}
@php
    $panel = app(\App\Business\Inicio\UseCases\GetDashboard::class)->execute((string) auth()->id());
    $fd = fn (string $d) => \Illuminate\Support\Carbon::parse($d);
    $e = $panel['estudiante'];
    $t = $panel['tutor'];
    $a = $panel['admin'];
@endphp

<style>
    .pi { display: grid; gap: 16px; }
    .pi-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
    .pi-kpi { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); text-decoration: none; color: inherit; display: block; border-top: 4px solid #174ea6; transition: transform .15s; }
    .pi-kpi:hover { transform: translateY(-2px); }
    .pi-kpi.alerta { border-top-color: #e0a100; }
    .pi-kpi.ok { border-top-color: #16804a; }
    .pi-kpi .v { font-size: 28px; font-weight: 800; color: #172b4d; line-height: 1.1; }
    .pi-kpi .n { color: #52657e; font-size: 13.5px; margin-top: 4px; }
    .pi-kpi .a { color: #174ea6; font-size: 12.5px; font-weight: 700; margin-top: 6px; }
    .pi-panel { background: white; border-radius: 12px; padding: 18px 20px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); }
    .pi-panel h3 { margin: 0 0 10px; font-size: 16px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .pi-panel h3 a { font-size: 13px; color: #174ea6; text-decoration: none; }
    .pi-ses { display: grid; grid-template-columns: 74px 1fr; gap: 12px; padding: 10px 0; border-top: 1px solid #eef2f7; font-size: 14px; align-items: center; }
    .pi-ses:first-of-type { border-top: 0; }
    .pi-fecha { background: #eef4ff; color: #174ea6; border-radius: 10px; text-align: center; padding: 6px 4px; font-weight: 800; line-height: 1.15; }
    .pi-fecha small { display: block; font-size: 11px; font-weight: 700; color: #52657e; }
    .pi-ses .tag { display: inline-block; font-size: 11.5px; font-weight: 700; padding: 1px 8px; border-radius: 999px; margin-left: 4px; }
    .pi-ses .tag.TUTOR { background: #fff6e0; color: #6b4a0c; }
    .pi-ses .tag.ESTUDIANTE { background: #eef4ff; color: #1f3d6e; }
    .pi-ses a { color: #174ea6; }
    .pi-vacio { color: #718096; font-size: 14px; margin: 0; }
</style>

<div class="pi">
    @if ($a)
        <div class="pi-kpis">
            <a class="pi-kpi {{ $a['solicitudesPendientes'] > 0 ? 'alerta' : 'ok' }}" href="{{ route('admin.solicitudes-tutor') }}"><div class="v">{{ $a['solicitudesPendientes'] }}</div><div class="n">Solicitudes de tutor por revisar</div><div class="a">Revisar →</div></a>
            <a class="pi-kpi" href="{{ route('admin.usuarios') }}"><div class="v">{{ $a['usuariosActivos'] }}</div><div class="n">Usuarios activos</div><div class="a">Gestionar →</div></a>
            <a class="pi-kpi" href="{{ route('admin.tutorias') }}"><div class="v">{{ $a['tutoriasPublicadas'] }}</div><div class="n">Tutorías publicadas</div><div class="a">Ver tutorías →</div></a>
            <a class="pi-kpi ok" href="{{ route('admin.reportes') }}"><div class="v">{{ $a['inscripcionesMes'] }}</div><div class="n">Inscripciones este mes</div><div class="a">Ver reportes →</div></a>
        </div>
    @endif

    @if ($e || $t)
        <div class="pi-kpis">
            @if ($e)
                <a class="pi-kpi" href="{{ route('estudiante.inscripciones') }}"><div class="v">{{ $e['vigentes'] }}</div><div class="n">Tutorías en las que estoy inscrito</div><div class="a">Mis inscripciones →</div></a>
                @if ($e['porConfirmar'] > 0)
                    <a class="pi-kpi alerta" href="{{ route('estudiante.inscripciones') }}"><div class="v">{{ $e['porConfirmar'] }}</div><div class="n">Participaciones por confirmar</div><div class="a">Confirmar →</div></a>
                @endif
                @if ($e['porCalificar'] > 0)
                    <a class="pi-kpi alerta" href="{{ route('estudiante.inscripciones') }}"><div class="v">{{ $e['porCalificar'] }}</div><div class="n">Tutores por calificar</div><div class="a">Calificar →</div></a>
                @endif
                @if ($e['certificados'] > 0)
                    <a class="pi-kpi ok" href="{{ route('estudiante.inscripciones') }}"><div class="v">{{ $e['certificados'] }}</div><div class="n">Certificados disponibles</div><div class="a">Descargar →</div></a>
                @endif
            @endif
            @if ($t)
                <a class="pi-kpi" href="{{ route('tutor.tutorias') }}"><div class="v">{{ $t['publicadas'] }}</div><div class="n">Tutorías que dicto{{ $t['borradores'] ? ' · '.$t['borradores'].' borrador(es)' : '' }}</div><div class="a">Mis tutorías →</div></a>
                <a class="pi-kpi" href="{{ route('tutor.reportes') }}"><div class="v">{{ $t['inscritos'] }}</div><div class="n">Estudiantes inscritos</div><div class="a">Mis reportes →</div></a>
                @if ($t['porVerificar'] > 0)
                    <a class="pi-kpi alerta" href="{{ route('tutor.tutorias') }}"><div class="v">{{ $t['porVerificar'] }}</div><div class="n">Asistencias por registrar</div><div class="a">Registrar →</div></a>
                @endif
                <a class="pi-kpi ok" href="{{ route('tutor.resenas') }}"><div class="v">{{ $t['valoracion'] !== null ? number_format($t['valoracion'], 1).' ★' : '—' }}</div><div class="n">Mi valoración ({{ $t['calificaciones'] }} reseñas)</div><div class="a">Ver reseñas →</div></a>
            @endif
        </div>

        <section class="pi-panel">
            <h3>Próximas sesiones (14 días) <a href="{{ route('calendario') }}">Ver calendario →</a></h3>
            @forelse ($panel['proximas'] as $s)
                <div class="pi-ses">
                    <div class="pi-fecha">{{ $fd($s->date)->format('d/m') }}<small>{{ $s->startTime ?? 'Sin hora' }}</small></div>
                    <div>
                        <strong>{{ $s->topicName }}</strong><span class="tag {{ $s->role }}">{{ $s->role === 'TUTOR' ? 'Dicto' : 'Asisto' }}</span><br>
                        <a href="{{ $s->role === 'TUTOR' ? route('tutor.tutoria', $s->courseId) : route('estudiante.tutoria', $s->courseId) }}">{{ $s->courseTitle }}</a>
                        @if ($s->location)
                            · 📍 @if ($s->locationIsLink())<a href="{{ $s->location }}" target="_blank" rel="noopener noreferrer">Unirse en línea</a>@else{{ $s->location }}@endif
                        @endif
                    </div>
                </div>
            @empty
                <p class="pi-vacio">No tienes sesiones programadas en los próximos 14 días.</p>
            @endforelse
        </section>

        {{-- (+) CU35 Recomendaciones personalizadas --}}
        @if ($e)
            @php $paraTi = app(\App\Business\Recomendaciones\UseCases\RecommendForStudent::class)->execute((string) auth()->id(), 3); @endphp
            @if (count($paraTi) > 0)
                <section class="pi-panel">
                    <h3>Recomendadas para ti <a href="{{ route('estudiante.catalogo') }}">Ver catálogo →</a></h3>
                    @foreach ($paraTi as $r)
                        <div class="pi-ses" style="grid-template-columns: 1fr">
                            <div>
                                <a href="{{ route('estudiante.tutoria', $r->course->id) }}"><strong>{{ $r->course->title ?: 'Tutoría' }}</strong></a>
                                <span style="color:#52657e"> · {{ $r->course->categoryName ?? 'Sin categoría' }} · {{ $r->course->tutorName }}</span><br>
                                <small style="color:#1f3d6e">💡 {{ $r->reason }}</small>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        @endif
    @endif
</div>
