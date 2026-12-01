<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <script>
        window.Laravel = {
            csrfToken: <?php echo json_encode(csrf_token(), 15, 512) ?>
        };
    </script>

    <title>Next Level - Iniciar sesión</title>

    <?php echo app('Illuminate\Foundation\Vite')->reactRefresh(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/react/main.jsx']); ?>

</head>

<body>

    <div id="react-app"></div>

</body>

</html>
<?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/auth/react-login.blade.php ENDPATH**/ ?>