<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        .campo-clave { position: relative; display: flex; align-items: center; }
        .campo-clave input { width: 100%; padding-right: 2.5rem; }
        .alternar-clave {
            position: absolute; right: .35rem; display: inline-flex; align-items: center;
            justify-content: center; width: 2rem; height: 2rem; padding: 0; border: 0;
            border-radius: .35rem; background: transparent; color: var(--suave); cursor: pointer;
        }
        .alternar-clave:hover { color: var(--texto); }
        .alternar-clave:focus-visible { outline: 2px solid var(--primario); outline-offset: 1px; color: var(--texto); }
        .alternar-clave svg { width: 1.15rem; height: 1.15rem; display: block; }
        .alternar-clave [hidden] { display: none; }
    </style>
</head>
<body class="pagina-login">
<main class="login">
    <h1>{{ config('app.name') }}</h1>
    <p class="suave">Ingresa con tu usuario para continuar.</p>

    <form method="post" action="{{ route('login.store') }}" novalidate>
        @csrf

        @if ($errors->any())
            <div class="panel errores" role="alert">{{ $errors->first() }}</div>
        @endif

        <label class="campo">Usuario
            <input type="text" name="username" value="{{ old('username') }}" required autofocus maxlength="32"
                   autocomplete="username" autocapitalize="characters" spellcheck="false">
        </label>

        <label class="campo">Contraseña
            <span class="campo-clave">
                <input id="login-password" type="password" name="password" required autocomplete="current-password">
                <button
                    type="button"
                    class="alternar-clave"
                    id="toggle-password"
                    aria-label="Mostrar contraseña"
                    aria-controls="login-password"
                    aria-pressed="false"
                    title="Mostrar contraseña"
                >
                    <svg data-icono="mostrar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg data-icono="ocultar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    </svg>
                </button>
            </span>
        </label>

        <button class="boton" type="submit">Ingresar</button>
    </form>
</main>
<script>
    (function () {
        var input = document.getElementById('login-password');
        var boton = document.getElementById('toggle-password');
        if (!input || !boton) return;

        var iconoMostrar = boton.querySelector('[data-icono="mostrar"]');
        var iconoOcultar = boton.querySelector('[data-icono="ocultar"]');

        boton.addEventListener('click', function () {
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';

            var etiqueta = visible ? 'Mostrar contraseña' : 'Ocultar contraseña';
            boton.setAttribute('aria-label', etiqueta);
            boton.setAttribute('title', etiqueta);
            boton.setAttribute('aria-pressed', visible ? 'false' : 'true');

            if (iconoMostrar) iconoMostrar.hidden = !visible;
            if (iconoOcultar) iconoOcultar.hidden = visible;
        });
    })();
</script>
</body>
</html>
