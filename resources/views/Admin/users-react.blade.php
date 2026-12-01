<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Registro de usuarios | Next Level School</title>
    @viteReactRefresh
    @vite('resources/js/react/admin-users.jsx')
</head>
<body>
    <div id="admin-users-react-root"></div>
    <script>
        window.nextLevelAdminUsers = {{ Illuminate\Support\Js::from($registrationData) }};
    </script>
</body>
</html>
