<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ucfirst($moduleData['module']) }} · Next Level</title>
    @vite('resources/js/react/utility.jsx')
</head>
<body>
    <div id="next-level-utility-root"></div>
    <script>window.nextLevelUtilityModule = {{ Illuminate\Support\Js::from($moduleData) }};</script>
</body>
</html>
