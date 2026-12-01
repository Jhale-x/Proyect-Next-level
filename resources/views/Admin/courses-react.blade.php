 <!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cursos | Next Level School</title>
    @viteReactRefresh
    @vite('resources/js/react/admin-courses.jsx')
</head>
<body>
    <div id="admin-courses-react-root"></div>
    <script>
        window.nextLevelAdminCourses = {{ Illuminate\Support\Js::from($pageData) }};
    </script>
</body>
</html>
