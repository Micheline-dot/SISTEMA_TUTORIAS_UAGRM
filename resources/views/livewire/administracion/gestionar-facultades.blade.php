<div class="gf">
    <style>
        .gf { display: grid; gap: 16px; }
        .gf .pasos { display: flex; gap: 10px; flex-wrap: wrap; }
        .gf .paso { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; background: #e9eef5; color: #52657e; font-size: 14px; font-weight: 600; }
        .gf .paso b { display: grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; background: #c5d1e0; color: #243047; font-size: 12px; }
        .gf .paso.on { background: #e7f2fb; color: #174ea6; }
        .gf .paso.on b { background: #174ea6; color: #fff; }
        .gf .cols { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 16px; align-items: start; }
        .gf .panel { background: white; border-radius: 12px; padding: 18px 20px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); display: grid; gap: 12px; }
        .gf h2 { margin: 0; font-size: 17px; color: #172b4d; }
        .gf .hint { color: #718096; font-size: 13.5px; margin: 0; }
        .gf form { display: grid; grid-template-columns: 1fr 120px auto; gap: 8px; align-items: start; }
        .gf input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #c5d1e0; border-radius: 8px; font: inherit; }
        .gf .btn { padding: 9px 14px; border: 0; border-radius: 8px; background: #174ea6; color: white; font: inherit; font-weight: 700; cursor: pointer; white-space: nowrap; }
        .gf .btn.sec { background: #e9eef5; color: #243047; }
        .gf .btn.peligro { background: #fdecea; color: #9b2c22; }
        .gf .btn.mini { padding: 6px 10px; font-size: 13px; font-weight: 600; }
        .gf .form-botones { display: flex; gap: 6px; }
        .gf .error { grid-column: 1 / -1; color: #b42318; font-size: 13px; }
        .gf .lista { display: grid; gap: 6px; max-height: 560px; overflow-y: auto; }
        .gf .item { display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 10px 12px; border: 1px solid #eef2f7; border-radius: 10px; }
        .gf .item.sel { border-color: #174ea6; background: #f3f8fe; }
        .gf .item.off { opacity: .6; }
        .gf .item strong { display: block; color: #172b4d; font-size: 14.5px; }
        .gf .item small { color: #718096; font-size: 12.5px; }
        .gf .acciones { display: flex; gap: 5px; flex-wrap: wrap; justify-content: flex-end; flex: none; }
        .gf .chip { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 700; background: #eceff3; color: #4a5568; margin-left: 6px; }
        .gf .ok { background: #e8f6ee; color: #1d6b3f; border-radius: 8px; padding: 12px 14px; }
        .gf .err { background: #fdecea; color: #9b2c22; border-radius: 8px; padding: 12px 14px; }
        .gf .vacio { color: #718096; text-align: center; padding: 26px 10px; border: 1px dashed #c5d1e0; border-radius: 10px; }
        @media (max-width: 900px) { .gf .cols { grid-template-columns: 1fr; } }
        @media (max-width: 520px) { .gf form { grid-template-columns: 1fr; } .gf .item { flex-direction: column; align-items: stretch; } .gf .acciones { justify-content: flex-start; } }
    </style>

    @if (session('ok')) <div class="ok">{{ session('ok') }}</div> @endif
    @if (session('error')) <div class="err">{{ session('error') }}</div> @endif

    <div class="pasos" aria-label="Pasos">
        <span class="paso on"><b>1</b> Registra la facultad</span>
        <span class="paso {{ $seleccionada ? 'on' : '' }}"><b>2</b> Selecciónala y registra sus carreras</span>
    </div>

    <div class="cols">
        {{-- Paso 1: facultades --}}
        <section class="panel" aria-labelledby="t-facultades">
            <h2 id="t-facultades">Facultades ({{ count($facultades) }})</h2>

            <form wire:submit="guardarFacultad">
                <input type="text" wire:model="facultadNombre" maxlength="150" aria-label="Nombre de la facultad"
                       placeholder="{{ $facultadEditandoId ? 'Nuevo nombre' : 'Nueva facultad (ej. Facultad de Ciencias…)' }}">
                <input type="text" wire:model="facultadSigla" maxlength="15" aria-label="Sigla" placeholder="Sigla (opcional)">
                <div class="form-botones">
                    <button class="btn" type="submit">{{ $facultadEditandoId ? 'Guardar' : 'Agregar' }}</button>
                    @if ($facultadEditandoId)
                        <button class="btn sec" type="button" wire:click="cancelarFacultad">Cancelar</button>
                    @endif
                </div>
                @error('facultadNombre') <div class="error">{{ $message }}</div> @enderror
                @error('facultadSigla') <div class="error">{{ $message }}</div> @enderror
            </form>

            <div class="lista">
                @forelse ($facultades as $f)
                    <div wire:key="fac-{{ $f->id }}" class="item {{ $seleccionada?->id === $f->id ? 'sel' : '' }} {{ $f->active ? '' : 'off' }}">
                        <div>
                            <strong>{{ $f->name }}
                                @if ($f->acronym) <span class="chip">{{ $f->acronym }}</span> @endif
                                @unless ($f->active) <span class="chip">Inactiva</span> @endunless
                            </strong>
                            <small>{{ $f->careerCount }} carrera(s) · {{ $f->userCount }} usuario(s)</small>
                        </div>
                        <div class="acciones">
                            <button class="btn mini" wire:click="verCarreras('{{ $f->id }}')">Carreras</button>
                            <button class="btn sec mini" wire:click="editarFacultad('{{ $f->id }}')">Editar</button>
                            <button class="btn sec mini" wire:click="alternarFacultad('{{ $f->id }}')">{{ $f->active ? 'Desactivar' : 'Activar' }}</button>
                            @if ($f->canBeDeleted())
                                <button class="btn peligro mini" wire:click="eliminarFacultad('{{ $f->id }}')"
                                        wire:confirm="¿Eliminar la facultad {{ $f->name }}?">Eliminar</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="vacio">Aún no hay facultades. Registra la primera arriba.</div>
                @endforelse
            </div>
        </section>

        {{-- Paso 2: carreras de la facultad seleccionada --}}
        <section class="panel" aria-labelledby="t-carreras">
            @if (! $seleccionada)
                <h2 id="t-carreras">Carreras</h2>
                <div class="vacio">Selecciona una facultad con el botón <strong>Carreras</strong> para ver y registrar sus carreras.</div>
            @else
                <h2 id="t-carreras">Carreras de {{ $seleccionada->name }}</h2>
                <p class="hint">Los estudiantes y tutores de esta facultad elegirán una de estas carreras en "Mi perfil".</p>

                @if ($seleccionada->active)
                    <form wire:submit="guardarCarrera">
                        <input type="text" wire:model="carreraNombre" maxlength="150" aria-label="Nombre de la carrera"
                               placeholder="{{ $carreraEditandoId ? 'Nuevo nombre' : 'Nueva carrera (ej. Ingeniería de Sistemas)' }}">
                        <input type="text" wire:model="carreraCodigo" maxlength="20" aria-label="Código" placeholder="Código (opcional)">
                        <div class="form-botones">
                            <button class="btn" type="submit">{{ $carreraEditandoId ? 'Guardar' : 'Agregar' }}</button>
                            @if ($carreraEditandoId)
                                <button class="btn sec" type="button" wire:click="cancelarCarrera">Cancelar</button>
                            @endif
                        </div>
                        @error('carreraNombre') <div class="error">{{ $message }}</div> @enderror
                        @error('carreraCodigo') <div class="error">{{ $message }}</div> @enderror
                    </form>
                @else
                    <div class="err">Esta facultad está desactivada. Actívala para registrar carreras.</div>
                @endif

                <div class="lista">
                    @forelse ($carreras as $c)
                        <div wire:key="car-{{ $c->id }}" class="item {{ $c->active ? '' : 'off' }}">
                            <div>
                                <strong>{{ $c->name }}
                                    @if ($c->code) <span class="chip">{{ $c->code }}</span> @endif
                                    @unless ($c->active) <span class="chip">Inactiva</span> @endunless
                                </strong>
                                <small>{{ $c->userCount }} usuario(s)</small>
                            </div>
                            <div class="acciones">
                                <button class="btn sec mini" wire:click="editarCarrera('{{ $c->id }}', @js($c->name), @js($c->code))">Editar</button>
                                <button class="btn sec mini" wire:click="alternarCarrera('{{ $c->id }}')">{{ $c->active ? 'Desactivar' : 'Activar' }}</button>
                                @if ($c->canBeDeleted())
                                    <button class="btn peligro mini" wire:click="eliminarCarrera('{{ $c->id }}')"
                                            wire:confirm="¿Eliminar la carrera {{ $c->name }}?">Eliminar</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="vacio">Esta facultad aún no tiene carreras.</div>
                    @endforelse
                </div>
            @endif
        </section>
    </div>
</div>
