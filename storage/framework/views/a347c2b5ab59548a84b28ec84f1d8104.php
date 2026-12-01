<?php $__env->startSection('title', 'Dashboard - Docente'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Dashboard Docente</h1>
                <p class="text-muted mb-0">Bienvenido, <?php echo e(Auth::user()->nombre); ?>. Aquí está el estado de tus cursos y actividades.</p>
            </div>
            <div class="text-md-end">
                <a href="<?php echo e(route('docente.qualifications')); ?>" class="btn btn-outline-primary me-2">Calificaciones</a>
                <a href="<?php echo e(route('docente.activity')); ?>" class="btn btn-primary">Actividades</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card stats-card bg-primary text-white h-100">
                    <div class="card-body">
                        <small class="text-uppercase">Cursos asignados</small>
                        <h3 class="mt-3"><?php echo e($cantidadCursos); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stats-card bg-success text-white h-100">
                    <div class="card-body">
                        <small class="text-uppercase">Salones</small>
                        <h3 class="mt-3"><?php echo e($cantidadSalones); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stats-card bg-warning text-white h-100">
                    <div class="card-body">
                        <small class="text-uppercase">Alumnos</small>
                        <h3 class="mt-3"><?php echo e($cantidadAlumnos); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stats-card bg-info text-white h-100">
                    <div class="card-body">
                        <small class="text-uppercase">Actividades</small>
                        <h3 class="mt-3"><?php echo e($cantidadActividades); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Últimas actividades</span>
                        <small class="text-muted">Actualizado</small>
                    </div>
                    <div class="card-body">
                        <?php if($ultimasActividades->isEmpty()): ?>
                            <div class="text-muted text-center py-4">No hay actividades recientes.</div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php $__currentLoopData = $ultimasActividades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $actividad): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong><?php echo e($actividad->actividad); ?></strong>
                                                <div class="text-muted small">Curso: <?php echo e($actividad->materia); ?></div>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-secondary"><?php echo e(\Carbon\Carbon::parse($actividad->fecha_entrega)->format('d/m')); ?></span>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Cursos asignados</span>
                        <span class="badge bg-primary"><?php echo e($cantidadCursos); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if($cursosAsignados->isEmpty()): ?>
                            <div class="text-muted text-center py-4">No hay cursos asignados.</div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php $__currentLoopData = $cursosAsignados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $curso): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="javascript:void(0)" class="list-group-item list-group-item-action">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo e($curso->materia); ?></strong>
                                                <div class="small text-muted">ID <?php echo e($curso->id_curso); ?></div>
                                            </div>
                                            <i class="bi bi-chevron-right"></i>
                                        </div>
                                    </a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.Docentelanding', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel\Proyect_Next_Level\resources\views/Docentes/dashboard.blade.php ENDPATH**/ ?>