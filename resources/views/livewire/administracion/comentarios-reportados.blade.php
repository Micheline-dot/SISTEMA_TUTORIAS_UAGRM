<div class="cr">
    <style>
        .cr { display: grid; gap: 16px; max-width: 900px; }
        .cr .filtros { display: flex; gap: 8px; flex-wrap: wrap; }
        .cr .filtros button { padding: 8px 14px; border-radius: 999px; border: 1px solid #c5d1e0; background: white; font: inherit; font-size: 14px; cursor: pointer; color: #243047; }
        .cr .filtros button.on { background: #174ea6; border-color: #174ea6; color: #fff; font-weight: 700; }
        .cr .reporte { background: white; border-radius: 12px; padding: 18px 20px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); display: grid; gap: 10px; }
        .cr .cab { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; align-items: center; }
        .cr .sub { color: #65738a; font-size: 13.5px; }
        .cr .estrellas { color: #e0a100; letter-spacing: 1px; }
        .cr blockquote { margin: 0; padding: 10px 14px; background: #fdf6f5; border-left: 3px solid #b42318; border-radius: 6px; color: #3a2a2a; line-height: 1.55; overflow-wrap: anywhere; }
        .cr .motivo { font-size: 14px; color: #243047; }
        .cr .estado { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .cr .PENDIENTE { background: #fff4d6; color: #8b6414; }
        .cr .ELIMINADO { background: #fdecea; color: #9b2c22; }
        .cr .DESESTIMADO { background: #eceff3; color: #4a5568; }
        .cr .acciones { display: flex; gap: 8px; flex-wrap: wrap; }
        .cr .btn { padding: 9px 14px; border: 0; border-radius: 8px; font: inherit; font-weight: 700; cursor: pointer; }
        .cr .btn.peligro { background: #b42318; color: #fff; }
        .cr .btn.sec { background: #e9eef5; color: #243047; }
        .cr .ok { background: #e8f6ee; color: #1d6b3f; border-radius: 8px; padding: 12px 14px; }
        .cr .err { background: #fdecea; color: #9b2c22; border-radius: 8px; padding: 12px 14px; }
        .cr .vacio { background: white; border-radius: 12px; padding: 30px; text-align: center; color: #718096; }
    </style>

    @if (session('ok')) <div class="ok">{{ session('ok') }}</div> @endif
    @if (session('error')) <div class="err">{{ session('error') }}</div> @endif

    <div class="filtros" role="group" aria-label="Filtrar por estado">
        @foreach (['PENDIENTE' => 'Pendientes', 'ELIMINADO' => 'Retirados', 'DESESTIMADO' => 'Desestimados', 'TODOS' => 'Todos'] as $valor => $texto)
            <button type="button" class="{{ $estado === $valor ? 'on' : '' }}" wire:click="$set('estado', '{{ $valor }}')">{{ $texto }}</button>
        @endforeach
    </div>

    @forelse ($reportes as $r)
        <article class="reporte" wire:key="rep-{{ $r->id }}">
            <div class="cab">
                <div>
                    <strong>{{ $r->courseTitle }}</strong>
                    <div class="sub">Reportado por {{ $r->tutorName }} (tutor) · {{ $r->createdAt }}</div>
                </div>
                <span class="estado {{ $r->status }}">{{ ['PENDIENTE' => 'Pendiente', 'ELIMINADO' => 'Retirado', 'DESESTIMADO' => 'Desestimado'][$r->status] }}</span>
            </div>
            <div class="sub">
                Comentario de <strong>{{ $r->studentName }}</strong>
                · <span class="estrellas" aria-label="{{ $r->score }} de 5">{{ str_repeat('★', $r->score) }}{{ str_repeat('☆', 5 - $r->score) }}</span>
            </div>
            <blockquote>{{ $r->comment }}</blockquote>
            <div class="motivo"><strong>Motivo del reporte:</strong> {{ $r->reason }}</div>
            @if ($r->isPending())
                <div class="acciones">
                    <button class="btn peligro" wire:click="retirar('{{ $r->id }}')"
                            wire:confirm="El comentario quedará oculto de forma permanente y se avisará al estudiante. ¿Retirarlo?">Retirar comentario</button>
                    <button class="btn sec" wire:click="desestimar('{{ $r->id }}')">Desestimar reporte</button>
                </div>
            @endif
        </article>
    @empty
        <div class="vacio">No hay comentarios {{ ['PENDIENTE' => 'pendientes de revisión', 'ELIMINADO' => 'retirados', 'DESESTIMADO' => 'desestimados'][$estado] ?? 'reportados' }}.</div>
    @endforelse
</div>
