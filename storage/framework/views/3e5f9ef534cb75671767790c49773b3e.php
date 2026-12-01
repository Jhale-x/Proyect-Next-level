<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Registro de usuarios | Next Level School</title>
    <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/react/admin-users.jsx'); ?>
</head>
<body>
    <div id="admin-users-react-root"></div>
    <script>
        window.nextLevelAdminUsers = <?php echo e(Illuminate\Support\Js::from($registrationData)); ?>;
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/Admin/users-react.blade.php ENDPATH**/ ?>