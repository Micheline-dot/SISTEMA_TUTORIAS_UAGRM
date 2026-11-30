<div class="hor">
    <style>
        .hor { display: grid; gap: 16px; max-width: 1150px; }
        .hor .panel { background: white; border-radius: 14px; padding: 18px 20px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); }
        .hor .panel h3 { margin: 0 0 6px; font-size: 16px; color: #172b4d; }
        .hor .ayuda { margin: 0 0 12px; color: #65738a; font-size: 13.5px; line-height: 1.5; }
        .hor .barra { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .hor .barra h2 { margin: 0 auto 0 0; font-size: 18px; color: #172b4d; }
        .hor .btn { padding: 9px 14px; border: 0; border-radius: 8px; background: #174ea6; color: white; font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; }
        .hor .btn.sec { background: #e9eef5; color: #243047; }
        .hor .btn.peligro { background: #fdecea; color: #9b2c22; }
        .hor .btn.mini { padding: 6px 10px; font-size: 13px; }
        .hor .ok { background: #e7f8ee; color: #166534; border-radius: 10px; padding: 11px 14px; font-size: 14px; }
        .hor .error { color: #b42318; font-size: 13.5px; margin-top: 6px; }
        .hor .check { display: flex; gap: 8px; align-items: center; font-size: 14px; color: #3d4b60; cursor: pointer; }

        /* Cuadrícula semanal */
        .hor .cuadro-wrap { overflow-x: auto; border: 1px solid #dfe6f0; border-radius: 14px; background: white; }
        .hor .cuadro { display: grid; grid-template-columns: 58px repeat(6, minmax(96px, 1fr)); min-width: 680px; }
        .hor .cab { position: sticky; top: 0; z-index: 2; background: white; padding: 10px 6px; text-align: center; font-weight: 700; font-size: 14px; color: #3d4b60; border-bottom: 1px solid #dfe6f0; display: flex; justify-content: center; align-items: center; gap: 6px; }
        .hor .cab button { border: 0; background: #eef3fa; color: #174ea6; border-radius: 6px; width: 22px; height: 22px; font-weight: 800; cursor: pointer; line-height: 1; }
        .hor .horas, .hor .col { position: relative; height: calc(var(--filas) * 46px); }
        .hor .col { border-left: 1px solid #edf1f7;
            background-image: linear-gradient(#e9eef6 1px, transparent 1px), linear-gradient(90deg, #f3f6fa 1px, transparent 1px);
            background-size: 100% 46px, 23px 23px; }
        .hor .hora { position: absolute; right: 8px; transform: translateY(-50%); font-size: 12.5px; color: #52657e; font-variant-numeric: tabular-nums; }
        .hor .bloque { position: absolute; left: 4px; right: 4px; border-radius: 7px; padding: 5px 7px; font-size: 12.5px; line-height: 1.3; overflow: hidden; text-align: left; border: 1px solid; cursor: pointer; font: inherit; }
        .hor .bloque strong { display: block; font-size: 12.5px; }
        .hor .bloque small { font-size: 11.5px; opacity: .85; }
        .hor .bloque.CLASE { background: #e3e8f2; border-color: #c9d3e3; color: #3d4b60; }
        .hor .bloque.LABORATORIO { background: #e1efeb; border-color: #bfdcd3; color: #2c5248; }
        .hor .bloque.TRABAJO { background: #ebe7f4; border-color: #d5cdea; color: #4a3d6b; }
        .hor .bloque.OTRO { background: #eef0f3; border-color: #d8dde5; color: #4a5568; }
        .hor .bloque.sugerida { background: #ffd54a; border-color: #e0b000; color: #3b2f00; text-decoration: none; box-shadow: 0 3px 10px #e0b00033; z-index: 1; }
        .hor .bloque:hover { filter: brightness(.97); }
        .hor .leyenda { display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; color: #52657e; align-items: center; }
        .hor .leyenda i { display: inline-block; width: 14px; height: 14px; border-radius: 4px; vertical-align: -2px; margin-right: 6px; border: 1px solid; }

        /* Formulario */
        .hor .form { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; align-items: end; }
        .hor .campo label { display: block; font-size: 12.5px; font-weight: 700; color: #52657e; margin-bottom: 5px; }
        .hor .campo input, .hor .campo select { width: 100%; box-sizing: border-box; padding: 9px 10px; border: 1px solid #c5d1e0; border-radius: 8px; font: inherit; font-size: 14px; background: white; }
        .hor .acciones { grid-column: 1 / -1; display: flex; gap: 8px; flex-wrap: wrap; }
        .hor table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .hor th, .hor td { padding: 8px 10px; border-bottom: 1px solid #eef2f7; text-align: left; }
        .hor th { font-size: 12.5px; color: #65738a; text-transform: uppercase; letter-spacing: .3px; }
        .hor .subir { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        @media (max-width: 800px) { .hor .form { grid-template-columns: 1fr 1fr; } }
    </style>

    @php
        $filas = $hasta - $desde;
        $min = fn (string $h) => (int) substr($h, 0, 2) * 60 + (int) substr($h, 3, 2);
        $pos = fn (string $i, string $f) => 'top:'.(($min($i) - $desde * 60) / 60 * 46).'px;height:'.max(22, ($min($f) - $min($i)) / 60 * 46 - 2).'px';
        $diasCortos = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'];
        $nombreTipo = ['CLASE' => 'Clase', 'TRABAJO' => 'Trabajo', 'LABORATORIO' => 'Laboratorio', 'OTRO' => 'Otro'];
    @endphp

    <div class="barra">
        <h2>Mi horario académico</h2>
        <button class="btn" wire:click="nuevo(1)">+ Agregar bloque</button>
        @if (count($bloques) > 0)
            <button class="btn peligro" wire:click="vaciar" wire:confirm="¿Eliminar todos los bloques de tu horario?">Vaciar horario</button>
        @endif
    </div>

    @if (session('ok')) <div class="ok">{{ session('ok') }}</div> @endif

    @if ($mostrarForm)
        <section class="panel">
            <h3>{{ $bloqueId ? 'Editar bloque' : 'Nuevo bloque' }}</h3>
            <form class="form" wire:submit="guardar">
                <div class="campo">
                    <label for="dia">Día</label>
                    <select id="dia" wire:model="dia">
                        @foreach ($dias as $n => $nombre) <option value="{{ $n }}">{{ $nombre }}</option> @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="inicio">Desde</label>
                    <input id="inicio" type="time" wire:model="inicio" required>
                </div>
                <div class="campo">
                    <label for="fin">Hasta</label>
                    <input id="fin" type="time" wire:model="fin" required>
                </div>
                <div class="campo">
                    <label for="tipo">Tipo</label>
                    <select id="tipo" wire:model="tipo">
                        @foreach ($tipos as $t) <option value="{{ $t }}">{{ $nombreTipo[$t] }}</option> @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <input id="descripcion" type="text" wire:model="descripcion" maxlength="100" placeholder="Ej. Cálculo II – Aula 236">
                </div>
                <div class="acciones">
                    <button class="btn" type="submit">Guardar</button>
                    <button class="btn sec" type="button" wire:click="cancelar">Cancelar</button>
                    @if ($bloqueId)
                        <button class="btn peligro" type="button" wire:click="eliminar('{{ $bloqueId }}')" wire:confirm="¿Eliminar este bloque?">Eliminar</button>
                    @endif
                </div>
            </form>
            @foreach (['bloque', 'dia', 'inicio', 'fin', 'tipo', 'descripcion'] as $campo)
                @error($campo) <div class="error">{{ $message }}</div> @enderror
            @endforeach
        </section>
    @endif

    <div class="cuadro-wrap" style="--filas: {{ $filas }}">
        <div class="cuadro">
            <div class="cab"></div>
            @foreach ($diasCortos as $n => $corto)
                <div class="cab">{{ $corto }} <button type="button" wire:click="nuevo({{ $n }})" title="Agregar bloque el {{ $dias[$n] }}" aria-label="Agregar bloque el {{ $dias[$n] }}">+</button></div>
            @endforeach

            <div class="horas">
                @for ($h = $desde + 1; $h < $hasta; $h++)
                    <span class="hora" style="top: {{ ($h - $desde) * 46 }}px">{{ sprintf('%02d:00', $h) }}</span>
                @endfor
            </div>
            @foreach ($diasCortos as $n => $corto)
                <div class="col" wire:key="col-{{ $n }}">
                    @foreach ($bloques as $b)
                        @if ($b->day === $n)
                            <button type="button" class="bloque {{ $b->type }}" style="{{ $pos($b->startTime, $b->endTime) }}" wire:click="editar('{{ $b->id }}')" wire:key="b-{{ $b->id }}"
                                    title="{{ $b->label() }} · {{ $b->startTime }}–{{ $b->endTime }}">
                                <strong>{{ $b->label() }}</strong>
                                <small>{{ $b->startTime }}–{{ $b->endTime }} · {{ $nombreTipo[$b->type] }}</small>
                            </button>
                        @endif
                    @endforeach
                    @foreach ($sugeridas as $s)
                        @if ($s['day'] === $n)
                            <a class="bloque sugerida" style="{{ $pos($s['startTime'], $s['endTime']) }}" href="{{ route('estudiante.tutoria', $s['courseId']) }}" wire:navigate
                               wire:key="s-{{ $s['courseId'] }}-{{ $s['date'] }}-{{ $s['startTime'] }}" title="{{ $s['courseTitle'] }} · {{ $s['topic'] }}">
                                <strong>{{ $s['courseTitle'] }}</strong>
                                <small>Tutoría · {{ \Illuminate\Support\Carbon::parse($s['date'])->format('d/m') }} {{ $s['startTime'] }}</small>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <div class="leyenda">
        <span><i style="background:#e3e8f2;border-color:#c9d3e3"></i>Clase</span>
        <span><i style="background:#e1efeb;border-color:#bfdcd3"></i>Laboratorio</span>
        <span><i style="background:#ebe7f4;border-color:#d5cdea"></i>Trabajo</span>
        @if ($esEstudiante)
            <span><i style="background:#ffd54a;border-color:#e0b000"></i>Tutorías que encajan en tus horas libres (próximos 7 días)</span>
            <label class="check" style="margin-left:auto"><input type="checkbox" wire:model.live="verSugerencias"> Mostrar tutorías sugeridas</label>
        @endif
    </div>

    @if (count($bloques) === 0 && ! $mostrarForm && count($vistaPrevia) === 0)
        <section class="panel">
            <h3>Tu horario está vacío</h3>
            <p class="ayuda" style="margin:0">Agrega tus clases con <strong>+ Agregar bloque</strong> (o el <strong>+</strong> de cada día), o importa tu boleta de inscripción aquí abajo. Con tu horario, en <em>Buscar tutorías</em> verás primero las que no chocan con tus clases.</p>
        </section>
    @endif

    <section class="panel">
        <h3>📄 Importar boleta de inscripción</h3>
        <p class="ayuda">
            Descarga tu boleta en PDF desde el sistema de inscripción web de la UAGRM y súbela aquí.
            Solo se leen el día, la hora y la sigla de cada materia; el archivo no se guarda.
            Al confirmar, la importación anterior se reemplaza y tus bloques agregados a mano se conservan.
        </p>

        @if (count($vistaPrevia) === 0)
            <form class="subir" wire:submit="leerBoleta">
                <input type="file" wire:model="boleta" accept="application/pdf,.pdf" aria-label="Boleta de inscripción en PDF">
                <button class="btn" type="submit" wire:loading.attr="disabled" wire:target="boleta,leerBoleta">
                    <span wire:loading.remove wire:target="boleta,leerBoleta">Leer boleta</span>
                    <span wire:loading wire:target="boleta,leerBoleta">Procesando…</span>
                </button>
            </form>
            @error('boleta') <div class="error">{{ $message }}</div> @enderror
        @else
            <p class="ayuda"><strong>Revisa los {{ count($vistaPrevia) }} bloque(s) encontrados</strong> antes de guardarlos:</p>
            <table>
                <thead><tr><th>Día</th><th>Horario</th><th>Materia</th><th></th></tr></thead>
                <tbody>
                    @foreach ($vistaPrevia as $i => $b)
                        <tr wire:key="vp-{{ $i }}-{{ $b['day'] }}-{{ $b['startTime'] }}">
                            <td>{{ $dias[$b['day']] ?? '' }}</td>
                            <td>{{ $b['startTime'] }} – {{ $b['endTime'] }}</td>
                            <td>{{ $b['description'] }}</td>
                            <td style="text-align:right"><button class="btn sec mini" type="button" wire:click="quitarDeVistaPrevia({{ $i }})">Quitar</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="barra" style="margin-top:12px">
                <button class="btn" wire:click="confirmarImportacion">Guardar en mi horario</button>
                <button class="btn sec" wire:click="descartarImportacion">Descartar</button>
            </div>
            @error('importacion') <div class="error">{{ $message }}</div> @enderror
        @endif
    </section>
</div>
