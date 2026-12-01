<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        window.Laravel = {
            csrfToken: @json(csrf_token())
        };
    </script>

    <title>Next Level - Iniciar sesión</title>

    @viteReactRefresh

    @vite(['resources/css/app.css', 'resources/js/react/main.jsx'])

</head>

<body>

    <div id="react-app"></div>

</body>

</html>
