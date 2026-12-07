{{-- (+) CU33 Mapa de calor día × hora. Espera $mapa = GetAdminAnalytics::mapaCalor(...) --}}
@php
    $dias = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    $nombresDia = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];
    // Escala azul: más inscritos → más oscuro.
    $color = fn (int $nivel) => $nivel === 0 ? '#dfe8f4' : 'hsl(214, 70%, '.(88 - (int) round($nivel * 0.5)).'%)';
@endphp

@if ($mapa['horas'] === [])
    <div class="vacio-txt">Ninguna tutoría tiene horario definido todavía.</div>
@else
    @if ($mapa['top'] !== [])
        <p class="nota">Franjas con más inscritos:
            @foreach ($mapa['top'] as $t)
                <strong>{{ $nombresDia[$t['dia']] }} {{ sprintf('%02d:00', $t['hora']) }}</strong> ({{ $t['inscritos'] }})@if (! $loop->last), @endif
            @endforeach
        </p>
    @endif
    <div class="mapa">
        <table>
            <thead>
                <tr><th></th>@foreach ($dias as $d) <th>{{ $d }}</th> @endforeach</tr>
            </thead>
            <tbody>
                @foreach ($mapa['horas'] as $h)
                    <tr>
                        <th>{{ sprintf('%02d:00', $h) }}</th>
                        @foreach (array_keys($dias) as $d)
                            @php $c = $mapa['celdas'][$d][$h] ?? null; @endphp
                            @if ($c === null)
                                <td></td>
                            @else
                                <td style="background: {{ $color($c['nivel']) }}; color: {{ $c['nivel'] > 55 ? '#fff' : '#1d3557' }}"
                                    title="{{ $nombresDia[$d] }} {{ sprintf('%02d:00', $h) }}: {{ $c['inscritos'] }} inscritos en {{ $c['tutorias'] }} tutoría(s)">{{ $c['inscritos'] }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="leyenda">
        <span>Sin tutorías</span><span class="c" style="background:#f1f4f8"></span>
        <span>Pocos inscritos</span><span class="c" style="background:{{ $color(10) }}"></span><span class="c" style="background:{{ $color(50) }}"></span><span class="c" style="background:{{ $color(100) }}"></span><span>Más inscritos</span>
    </div>
@endif
