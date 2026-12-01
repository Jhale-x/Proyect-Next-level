<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gestión de contenidos | Next Level School</title>
    @viteReactRefresh
    @vite('resources/js/react/admin-institucional.jsx')
</head>
<body>
    <div id="admin-institutional-root"></div>
    <script>
        window.nextLevelAdminInstitutional = {{ Illuminate\Support\Js::from($institutionalData) }};
    </script>
</body>
</html>
