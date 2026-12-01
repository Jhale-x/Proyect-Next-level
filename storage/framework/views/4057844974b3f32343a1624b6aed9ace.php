<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Dashboard | Next Level School</title>
    <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/react/admin.jsx'); ?>
</head>
<body>
    <div id="admin-react-root"></div>
    <script>
        window.nextLevelAdminDashboard = <?php echo e(Illuminate\Support\Js::from($dashboardData)); ?>;
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/Admin/dashboard-react.blade.php ENDPATH**/ ?>