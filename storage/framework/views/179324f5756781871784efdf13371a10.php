 <!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Cursos | Next Level School</title>
    <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/react/admin-courses.jsx'); ?>
</head>
<body>
    <div id="admin-courses-react-root"></div>
    <script>
        window.nextLevelAdminCourses = <?php echo e(Illuminate\Support\Js::from($pageData)); ?>;
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/Admin/courses-react.blade.php ENDPATH**/ ?>