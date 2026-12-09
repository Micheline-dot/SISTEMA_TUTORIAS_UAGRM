<div class="dt">
    <style>
        .dt { display: grid; gap: 18px; max-width: 1000px; }
        .dt .volver { color: #174ea6; text-decoration: none; font-weight: 600; font-size: 14px; }
        .dt .layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 18px; align-items: start; }
        .dt .panel { background: white; border-radius: 12px; padding: 22px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); }
        .dt h2 { margin: 0 0 8px; font-size: 1.35rem; color: #172b4d; }
        .dt h3 { margin: 0 0 10px; font-size: 1.05rem; color: #172b4d; }
        .dt .etiquetas { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
        .dt .tag { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #e7f2fb; color: #1d5a86; }
        .dt .tag.gratis { background: #dcfce7; color: #166534; }
        .dt .tag.pago { background: #eceff3; color: #4a5568; }
        .dt .tag.estado { background: #fdecea; color: #9b2c22; }
        .dt .desc { color: #3a4a60; line-height: 1.65; white-space: pre-line; margin: 0; }
        .dt .datos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
        .dt .dato { background: #f4f7fb; border-radius: 10px; padding: 12px; }
        .dt .horario-curso { margin-top: 12px; background: #f4f7fb; border-radius: 10px; padding: 12px; font-size: 14.5px; line-height: 1.7; color: #243047; }
        .dt .dato span { display: block; font-size: 12px; color: #65738a; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
        .dt .dato strong { color: #172b4d; }
        .dt .tema { border-left: 3px solid #c5d1e0; padding: 8px 0 8px 14px; margin-bottom: 8px; }
        .dt .tema.hecho { border-left-color: #16804a; }
        .dt .tema-nombre { font-weight: 700; color: #172b4d; }
        .dt .sub { color: #8492a6; font-size: 13px; }
        .dt .recursos { margin: 6px 0 0; padding-left: 18px; font-size: 14px; color: #3a4a60; }
        .dt .recursos a { color: #174ea6; }
        .dt .candado { color: #8492a6; font-size: 13px; }
        .dt .inscripcion .cupos { font-size: 1.5rem; font-weight: 800; color: #172b4d; }
        .dt .btn { width: 100%; padding: 12px; border: 0; border-radius: 8px; background: #16804a; color: white; font: inherit; font-weight: 700; cursor: pointer; margin-top: 12px; }
        .dt .btn:disabled { background: #8d9db3; cursor: not-allowed; }
        .dt .btn.sec { background: #e9eef5; color: #243047; text-decoration: none; display: block; text-align: center; box-sizing: border-box; }
        .dt .ok { background: #e8f6ee; color: #1d6b3f; border-radius: 8px; padding: 12px 14px; }
        .dt .err { background: #fdecea; color: #9b2c22; border-radius: 8px; padding: 12px 14px; }
        .dt .info { background: #eef4ff; color: #1f4b8f; border-radius: 8px; padding: 10px 12px; font-size: 14px; margin-top: 12px; }
        .dt .tutor-cab { display: flex; gap: 12px; align-items: center; margin-bottom: 12px; }
        .dt .avatar { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; background: #e7f2fb; color: #21618e; display: grid; place-items: center; font-weight: 800; font-size: 22px; flex: none; }
        .dt .estrellas { color: #e0a100; letter-spacing: 1px; }
        .dt .bio { color: #3a4a60; font-size: 14px; line-height: 1.6; white-space: pre-line; }
        .dt .chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 10px 0; }
        .dt .chip { background: #e7f2fb; color: #1d5a86; border-radius: 999px; padding: 4px 10px; font-size: 13px; }
        .dt .enlaces { margin: 0; padding-left: 18px; font-size: 14px; }
        .dt .enlaces a { color: #174ea6; overflow-wrap: anywhere; }
        .dt .resena { border-top: 1px solid #eef2f7; padding: 10px 0; }
        .dt .resena:first-of-type { border-top: 0; padding-top: 0; }
        .dt .portada { width: 100%; aspect-ratio: 16 / 6; border-radius: 12px; overflow: hidden; background: linear-gradient(135deg, #174ea6, #3aa0d8); display: grid; place-items: center; color: #fff; }
        .dt .portada img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .dt .portada span { font-size: 1.4rem; font-weight: 800; padding: 0 20px; text-align: center; text-shadow: 0 2px 8px rgba(0,0,0,.25); }
        .dt .contacto { margin-top: 12px; border: 1px solid #cfe8d8; background: #f3fbf6; border-radius: 10px; padding: 12px; }
        .dt .contacto .tel { font-size: 1.15rem; font-weight: 800; color: #172b4d; letter-spacing: .5px; }
        .dt .btn.wa { background: #1fa855; text-decoration: none; display: block; text-align: center; box-sizing: border-box; margin-top: 8px; }
        .dt .link-perfil { display: inline-block; margin-top: 12px; color: #174ea6; font-weight: 700; font-size: 14px; text-decoration: none; }
        .dt .link-perfil:hover { text-decoration: underline; }
        .dt .tutor-cab a { color: #172b4d; text-decoration: none; }
        .dt .rel-lista { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
        .dt .rel { display: grid; gap: 4px; padding: 12px; border: 1px solid #e3e9f2; border-radius: 10px; text-decoration: none; color: #172b4d; transition: border-color .15s; }
        .dt .rel:hover { border-color: #174ea6; }
        .dt .rel-motivo { font-size: 12.5px; color: #1f3d6e; }
        @media (max-width: 860px) { .dt .layout { grid-template-columns: 1fr; } .dt .datos { grid-template-columns: 1fr 1fr; } }
    </style>

    @php
        $c = $d->course;
        $libres = $d->availableSeats();
        $fmt = fn (?string $f) => $f ? \Illuminate\Support\Carbon::parse($f)->format('d/m/Y') : '—';
    @endphp

    <a class="volver" href="{{ route('estudiante.catalogo') }}" wire:navigate>← Volver a la búsqueda</a>

    @if (session('ok')) <div class="ok">{{ session('ok') }}</div> @endif
    @error('general') <div class="err">{{ $message }}</div> @enderror

    <div class="portada">
        @if ($c->hasCover)
            <img src="{{ route('tutoria.portada', ['courseId' => $c->id]) }}" alt="Portada de {{ $c->title }}">
        @else
            <span>{{ $c->title }}</span>
        @endif
    </div>

    <div class="layout">
        <div style="display: grid; gap: 18px;">
            <section class="panel">
                <div class="etiquetas">
                    @if ($c->categoryName) <span class="tag">{{ $c->categoryName }}</span> @endif
                    <span class="tag {{ $c->isFree ? 'gratis' : 'pago' }}">{{ $c->isFree ? 'Gratuita' : 'De pago' }}</span>
                    @if ($c->status->value !== 'PUBLICADO') <span class="tag estado">{{ ucfirst(mb_strtolower($c->status->value)) }}</span> @endif
                </div>
                <h2>{{ $c->title }}</h2>
                <p class="desc">{{ $c->description }}</p>

                <div class="datos">
                    <div class="dato"><span>Modalidad</span><strong>{{ $c->modality ? ucfirst(mb_strtolower($c->modality->value)) : '—' }}</strong></div>
                    <div class="dato"><span>Inicio</span><strong>{{ $fmt($c->startDate) }}</strong></div>
                    <div class="dato"><span>Finalización</span><strong>{{ $fmt($c->endDate) }}</strong></div>
                </div>
                {{-- (+) Horario de la tutoría --}}
                <div class="horario-curso">
                    <strong>🕒 Horario:</strong>
                    @if ($horario->isDefined())
                        {{ $horario->summary() }}
                    @else
                        por definir
                    @endif
                    @if ($horario->location)
                        <div>📍
                            @if (! $horario->locationIsLink()) {{ $horario->location }}
                            @elseif ($d->canSeeResourceLinks()) <a href="{{ $horario->location }}" target="_blank" rel="noopener noreferrer" style="color:#174ea6;">Enlace de la sesión en línea</a>
                            @else Sesión en línea (enlace disponible al inscribirte)
                            @endif
                        </div>
                    @endif
                </div>
                @unless ($c->isFree)
                    <div class="info">Tutoría de pago: el pago se coordina directamente con el tutor, fuera del sistema.</div>
                @endunless
            </section>

            <section class="panel">
                <h3>Temario ({{ count($d->topics) }} tema{{ count($d->topics) === 1 ? '' : 's' }})</h3>
                {{-- (+) CU30 compatibilidad con el horario académico --}}
                @if ($ajuste)
                    @if ($ajuste->fitsCompletely())
                        <div style="background:#fff8db;border:1px solid #f5e1a0;color:#5c4500;border-radius:10px;padding:10px 12px;font-size:14px;margin-bottom:8px;">
                            ⭐ {{ $ajuste->weekly ? 'Su horario semanal encaja' : 'Las '.$ajuste->totalSessions.' sesión(es) próximas encajan' }} en tus horas libres.</div>
                    @else
                        <div style="background:#fdecea;color:#7a271a;border-radius:10px;padding:10px 12px;font-size:14px;margin-bottom:8px;">
                            ⚠ {{ $ajuste->freeSessions }} de {{ $ajuste->totalSessions }} {{ $ajuste->weekly ? 'bloques semanales' : 'sesiones' }} encajan en tu horario. Chocan:
                            <ul style="margin:6px 0 0;padding-left:18px;">
                                @foreach ($ajuste->conflicts as $choque)
                                    <li>{{ $choque['date'] ? $fmt($choque['date']) : (\App\Business\Cursos\DTO\CourseScheduleSlot::DAYS[$choque['day']] ?? '') }} {{ $choque['startTime'] }}–{{ $choque['endTime'] }} con {{ $choque['block'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
                @foreach ($d->topics as $n => $tema)
                    <div class="tema {{ $tema->isCompleted() ? 'hecho' : '' }}" wire:key="tema-{{ $tema->id }}">
                        <div class="tema-nombre">{{ $n + 1 }}. {{ $tema->name }}</div>
                        <div class="sub">{{ $tema->date ? $fmt($tema->date) : 'Fecha por definir' }}{{ $tema->isCompleted() ? ' · Completado' : '' }}</div>
                        @if (count($tema->resources) > 0)
                            @if ($d->canSeeResourceLinks())
                                <ul class="recursos">
                                    @foreach ($tema->resources as $r)
                                        <li><a href="{{ $r->url }}" target="_blank" rel="noopener noreferrer">{{ $r->name }}</a></li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="candado">🔒 {{ count($tema->resources) }} recurso(s) disponible(s) al inscribirte</div>
                            @endif
                        @endif
                    </div>
                @endforeach
            </section>

            {{-- (+) CU34 Tutorías relacionadas: filtrado colaborativo ítem-ítem o, sin datos, por contenido --}}
            @if (count($relacionadas) > 0)
                <section class="panel">
                    <h3>{{ $relacionadas[0]->source === \App\Business\Recomendaciones\DTO\RecommendationSource::COLABORATIVO ? 'Quienes tomaron esta tutoría también tomaron' : 'Tutorías relacionadas' }}</h3>
                    <div class="rel-lista">
                        @foreach ($relacionadas as $r)
                            <a class="rel" href="{{ route('estudiante.tutoria', $r->course->id) }}" wire:navigate wire:key="rel-{{ $r->course->id }}">
                                <strong>{{ $r->course->title ?: 'Tutoría' }}</strong>
                                <span class="sub">{{ $r->course->categoryName ?? 'Sin categoría' }} · {{ $r->course->tutorName }}</span>
                                <span class="rel-motivo">💡 {{ $r->reason }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div style="display: grid; gap: 18px;">
            <section class="panel inscripcion">
                @if ($libres !== null)
                    <div class="cupos">{{ $libres }} <span style="font-size: 14px; font-weight: 600; color: #65738a;">de {{ $c->totalSeats }} cupos libres</span></div>
                @endif

                @if ($d->viewerIsOwner)
                    <div class="info">Esta tutoría la impartes tú.</div>
                    <a class="btn sec" href="{{ route('tutor.tutoria', $c->id) }}">Gestionar tutoría</a>
                @elseif ($d->viewerIsEnrolled)
                    <div class="info">✓ Estás inscrito en esta tutoría.</div>
                    <div class="contacto">
                        <div class="sub" style="font-weight:700;">Contacto del tutor</div>
                        @if ($d->tutorPhone)
                            <div class="tel">📞 {{ $d->tutorPhone }}</div>
                            @if ($d->tutorWhatsappUrl())
                                <a class="btn wa" href="{{ $d->tutorWhatsappUrl() }}?text={{ rawurlencode('Hola, estoy inscrito en tu tutoría "'.$c->title.'" (Tutorías UAGRM).') }}" target="_blank" rel="noopener noreferrer">Escribir por WhatsApp</a>
                            @endif
                        @else
                            <div class="sub">El tutor aún no registró su número de teléfono.</div>
                        @endif
                    </div>
                    <a class="btn sec" href="{{ route('estudiante.inscripciones') }}">Ver mis inscripciones</a>
                @elseif ($d->viewerAlreadyParticipated)
                    <div class="info">Ya participaste en esta tutoría.</div>
                @elseif ($c->status->value !== 'PUBLICADO')
                    <div class="info">Esta tutoría ya no recibe inscripciones.</div>
                @elseif (count($perfilPendiente) > 0)
                    {{-- (+) Perfil incompleto: no puede inscribirse --}}
                    <div class="info" style="background:#fff8db;color:#5c4500;">
                        Para inscribirte completa tu perfil: falta tu <strong>{{ implode(' y ', $perfilPendiente) }}</strong>.
                    </div>
                    <a class="btn sec" href="{{ route('perfil') }}" wire:navigate>Completar mi perfil</a>
                @else
                    <button class="btn" wire:click="inscribirme" @disabled($libres === 0)
                            wire:confirm="¿Deseas inscribirte en esta tutoría?" wire:loading.attr="disabled">
                        {{ $libres === 0 ? 'Sin cupos disponibles' : 'Inscribirme' }}
                    </button>
                @endif
            </section>

            <section class="panel">
                <h3>Sobre el tutor</h3>
                <div class="tutor-cab">
                    @if ($d->tutorHasPhoto)
                        <img class="avatar" src="{{ route('perfil.foto', ['userId' => $d->tutorId]) }}" alt="Foto de {{ $d->tutorName }}">
                    @else
                        <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($d->tutorName, 0, 1)) }}</div>
                    @endif
                    <div>
                        <strong><a href="{{ route('estudiante.tutor', ['tutorId' => $d->tutorId]) }}" wire:navigate>{{ $d->tutorName }}</a></strong>
                        <div class="sub">{{ $d->tutorFaculty ?? '' }}</div>
                        <div class="sub">
                            @if ($d->tutorRating !== null)
                                <span class="estrellas">{{ str_repeat('★', (int) round($d->tutorRating)) }}{{ str_repeat('☆', 5 - (int) round($d->tutorRating)) }}</span>
                                {{ number_format($d->tutorRating, 1) }} · {{ $d->tutorRatingCount }} reseña(s)
                            @else
                                Aún sin valoraciones
                            @endif
                        </div>
                    </div>
                </div>

                @if ($d->tutorBiography) <div class="bio">{{ $d->tutorBiography }}</div> @endif

                @if (count($d->tutorKnowledge) > 0)
                    <div class="chips">@foreach ($d->tutorKnowledge as $k) <span class="chip">{{ $k }}</span> @endforeach</div>
                @endif

                @if (count($d->tutorLinks) > 0)
                    <ul class="enlaces">
                        @foreach ($d->tutorLinks as $l)
                            <li><a href="{{ $l }}" target="_blank" rel="noopener noreferrer nofollow">{{ preg_replace('#^https?://(www\.)?#', '', $l) }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <a class="link-perfil" href="{{ route('estudiante.tutor', ['tutorId' => $d->tutorId]) }}" wire:navigate>Ver perfil completo del tutor →</a>
            </section>

            <section class="panel">
                <h3>Reseñas de estudiantes</h3>
                @forelse ($d->latestReviews as $r)
                    <div class="resena" wire:key="resena-{{ $r->id }}">
                        <div><span class="estrellas" aria-label="{{ $r->score }} de 5">{{ str_repeat('★', $r->score) }}{{ str_repeat('☆', 5 - $r->score) }}</span>
                            <span class="sub">· {{ $r->studentName }} · {{ $r->date }}</span></div>
                        <div class="sub">{{ $r->courseTitle }}</div>
                        <p class="bio" style="margin: 4px 0 0;">{{ $r->comment }}</p>
                    </div>
                @empty
                    <p class="sub" style="margin: 0;">Este tutor aún no tiene reseñas.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
