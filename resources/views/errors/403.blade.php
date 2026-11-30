<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso no permitido · Tutorías UAGRM</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f4f7fb; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #172b4d; }
        main { width: min(100%, 480px); background: white; border: 1px solid #dce4ef; border-radius: 16px; padding: 32px; text-align: center; box-shadow: 0 16px 48px #19365b12; }
        .codigo { font-size: 46px; font-weight: 800; color: #174ea6; margin: 0; }
        h1 { font-size: 1.3rem; margin: 6px 0 10px; }
        p { color: #52657e; line-height: 1.55; margin: 0 0 20px; }
        .acciones { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a, button { padding: 11px 18px; border-radius: 8px; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; border: 0; }
        .pri { background: #174ea6; color: white; }
        .sec { background: #e9eef5; color: #243047; }
    </style>
</head>
<body>
    <main>
        <p class="codigo">403</p>
        <h1>No tienes acceso a esta sección</h1>
        <p>
            {{ $exception->getMessage() ?: 'Esta página corresponde a otro tipo de usuario.' }}
            @auth
                <br>Tu cuenta tiene el rol: <strong>{{ implode(', ', array_map(fn ($r) => ucfirst(mb_strtolower($r)), auth()->user()->nombresRoles())) }}</strong>.
            @endauth
        </p>
        <div class="acciones">
            @auth
                <a class="pri" href="{{ route('home') }}">Ir a mi inicio</a>
            @else
                <a class="pri" href="{{ route('login') }}">Iniciar sesión</a>
            @endauth
            <button class="sec" type="button" onclick="history.back()">Volver</button>
        </div>
    </main>
</body>
</html>
