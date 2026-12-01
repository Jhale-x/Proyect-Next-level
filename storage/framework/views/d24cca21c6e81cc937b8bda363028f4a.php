<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Noticias y comunicados oficiales de Next Level School.">
    <title>Página Institucional | Next Level School</title>
    <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/react/institucional.jsx'); ?>
</head>
<body>
    <div id="public-institutional-root"></div>
    <script>
        window.nextLevelPublicInstitutional = <?php echo e(Illuminate\Support\Js::from($publicPageData)); ?>;
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/pagina_institucional-react.blade.php ENDPATH**/ ?>