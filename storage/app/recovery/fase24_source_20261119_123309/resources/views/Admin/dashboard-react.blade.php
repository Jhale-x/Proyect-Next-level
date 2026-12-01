<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard | Next Level School</title>
    @viteReactRefresh
    @vite('resources/js/react/admin.jsx')
</head>
<body>
    <div id="admin-react-root"></div>
    <script>
        window.nextLevelAdminDashboard = {{ Illuminate\Support\Js::from($dashboardData) }};
    </script>
</body>
</html>
