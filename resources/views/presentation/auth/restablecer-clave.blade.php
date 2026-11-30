<div class="restablecer-container">
    <h1>Crear contraseña nueva</h1>

    @if (! $enlaceValido)
        <div class="empty">El enlace no es válido o ya venció. Los enlaces duran {{ \App\Business\Usuarios\UseCases\RecoverPassword::VALID_MINUTES }} minutos y solo se pueden usar una vez.</div>
        <p><a href="{{ route('password.request') }}">Solicitar un enlace nuevo</a></p>
    @else
        <p>Cuenta: <strong>{{ $correo }}</strong></p>

        <form wire:submit="guardar">
            <label for="clave">Contraseña nueva</label>
            <input id="clave" type="password" wire:model="clave" autocomplete="new-password" minlength="{{ \App\Business\Usuarios\UseCases\RegisterUser::MIN_PASSWORD_LENGTH }}" required>
            @error('clave') <div class="error">{{ $message }}</div> @enderror

            <label for="confirmacion">Repite la contraseña nueva</label>
            <input id="confirmacion" type="password" wire:model="confirmacion" autocomplete="new-password" required>
            @error('confirmacion') <div class="error">{{ $message }}</div> @enderror

            <button type="submit" wire:loading.attr="disabled">Guardar contraseña</button>
        </form>
    @endif

    <p><a href="{{ route('login') }}">← Volver a iniciar sesión</a></p>
</div>
