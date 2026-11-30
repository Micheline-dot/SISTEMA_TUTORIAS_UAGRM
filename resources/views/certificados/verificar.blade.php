<x-layouts.publico titulo="Verificar certificado">
    <h1>Verificar certificado</h1>
    <p>Escribe el código que aparece en el certificado (por ejemplo, <strong>UAGRM-AB3D-7KQ9</strong>).</p>

    @if ($noEncontrado)
        <div class="empty">No existe ningún certificado con el código <strong>{{ $codigo }}</strong>. Revisa que esté bien escrito.</div>
    @endif

    <form method="GET" action="{{ route('certificados.verificar') }}">
        <label for="codigo">Código del certificado</label>
        <input id="codigo" name="codigo" type="text" value="{{ $codigo }}" maxlength="20" placeholder="UAGRM-XXXX-XXXX" required style="text-transform: uppercase;">
        <button type="submit">Verificar</button>
    </form>
</x-layouts.publico>
