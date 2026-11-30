<div class="olvide-container">
    <h1>Recuperar contraseña</h1>

    @if ($enviado)
        <div class="notice">
            Si <strong>{{ $correo }}</strong> está registrado, te enviamos un correo con un enlace para crear una contraseña nueva.
            Revisa también la carpeta de spam. El enlace vence en {{ \App\Business\Usuarios\UseCases\RecoverPassword::VALID_MINUTES }} minutos.
        </div>
        <p><a href="{{ route('login') }}">← Volver a iniciar sesión</a></p>
    @else
        <p>Escribe el correo de tu cuenta y te enviaremos un enlace para crear una contraseña nueva.</p>

        <form wire:submit="enviar">
            <label for="correo">Correo electrónico</label>
            <input id="correo" type="email" wire:model="correo" autocomplete="email" required>
            @error('correo') <div class="error">{{ $message }}</div> @enderror

            <button type="submit" wire:loading.attr="disabled">Enviar enlace</button>
        </form>

        <p><a href="{{ route('login') }}">← Volver a iniciar sesión</a></p>
    @endif
</div>
