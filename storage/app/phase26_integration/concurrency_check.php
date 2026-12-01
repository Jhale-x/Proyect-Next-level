<?php

use App\Http\Controllers\CourseController;
use App\Models\User;
use App\Services\CourseSalonAssignmentRules;
use App\Services\EtaGradebookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

$projectRoot = dirname(__DIR__, 3);
require $projectRoot . '/vendor/autoload.php';
$app = require $projectRoot . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (($argv[1] ?? '') === 'worker') {
    [, , $teacherId, $courseId, $salonList] = $argv;
    $salonIds = array_map('intval', explode(',', $salonList));
    app(CourseController::class)->asignarSalones(Request::create('/', 'POST', [
        'docente_id' => (int) $teacherId,
        'id_curso' => (int) $courseId,
        'salones' => $salonIds,
    ]), app(CourseSalonAssignmentRules::class));
    echo "replacement completed\n";
    exit(0);
}

if (($argv[1] ?? '') === 'grade-worker') {
    [, , $teacherId, $studentId, $firstActivityId, $secondActivityId, $grade] = $argv;
    Auth::login(User::findOrFail((int) $teacherId));
    usleep(250000);
    app(EtaGradebookService::class)->saveMany([
        ['alumno_id' => (int) $studentId, 'curso_actividad_id' => (int) $firstActivityId, 'nota' => $grade],
        ['alumno_id' => (int) $studentId, 'curso_actividad_id' => (int) $secondActivityId, 'nota' => $grade],
    ]);
    echo "grade batch completed\n";
    exit(0);
}

$now = now();
$token = bin2hex(random_bytes(6));
$ids = [];
$cleanup = static function () use (&$ids): void {
    if (isset($ids['studentId'])) {
        DB::table('notas')->where('id_alumno', $ids['studentId'])->delete();
        DB::table('alumnos')->where('id_alumno', $ids['studentId'])->delete();
    }
    if (isset($ids['activityIds'])) {
        DB::table('notas')->whereIn('id_curso_actividad', $ids['activityIds'])->delete();
        DB::table('curso_actividades')->whereIn('id_curso_actividad', $ids['activityIds'])->delete();
        DB::table('actividades')->whereIn('id_actividad', $ids['baseActivityIds'])->delete();
    }
    if (isset($ids['teacherId'])) {
        DB::table('docente_salon')->where('id_usuario', $ids['teacherId'])->delete();
        DB::table('users')->where('id_usuario', $ids['teacherId'])->delete();
    }
    if (isset($ids['courseIds'])) {
        DB::table('curso_salon')->whereIn('id_curso', $ids['courseIds'])->delete();
        DB::table('cursos')->whereIn('id_curso', $ids['courseIds'])->delete();
    }
    if (isset($ids['salonIds'])) {
        DB::table('salones')->whereIn('id_salon', $ids['salonIds'])->delete();
    }
    if (isset($ids['levelId'])) {
        DB::table('niveles')->where('id_nivel', $ids['levelId'])->delete();
    }
};

try {
    $ids['levelId'] = DB::table('niveles')->insertGetId([
        'nivel' => "Concurrencia {$token}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $ids['courseIds'][] = DB::table('cursos')->insertGetId([
        'materia' => "Curso concurrencia {$token}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $ids['courseIds'][] = DB::table('cursos')->insertGetId([
        'materia' => "Otro curso concurrencia {$token}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    foreach ([1, 2, 3, 4] as $unused) {
        $ids['salonIds'][] = DB::table('salones')->insertGetId([
            'id_nivel' => $ids['levelId'],
            'id_grado' => null,
            'id_seccion' => null,
            'id_facultad' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $ids['teacherId'] = DB::table('users')->insertGetId([
        'id_curso' => null,
        'nombre' => 'Concurrencia',
        'apellido' => $token,
        'dni' => 'C' . $token,
        'fecha_nacimiento' => '1970-01-' . str_pad((string) ((hexdec(substr($token, 0, 2)) % 27) + 1), 2, '0', STR_PAD_LEFT),
        'usuario' => 'concurrencia_' . $token,
        'contrasena' => bcrypt('integration-only'),
        'rol' => 'docente',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $links = [];
    foreach (array_slice($ids['salonIds'], 0, 3) as $salonId) {
        $links[] = ['id_curso' => $ids['courseIds'][0], 'id_salon' => $salonId, 'created_at' => $now, 'updated_at' => $now];
    }
    $links[] = ['id_curso' => $ids['courseIds'][1], 'id_salon' => $ids['salonIds'][3], 'created_at' => $now, 'updated_at' => $now];
    DB::table('curso_salon')->insert($links);
    DB::table('docente_salon')->insert([
        ['id_usuario' => $ids['teacherId'], 'id_salon' => $ids['salonIds'][0], 'id_curso' => $ids['courseIds'][0], 'created_at' => $now, 'updated_at' => $now],
        ['id_usuario' => $ids['teacherId'], 'id_salon' => $ids['salonIds'][3], 'id_curso' => $ids['courseIds'][1], 'created_at' => $now, 'updated_at' => $now],
    ]);

    $connection = DB::connection();
    $connection->beginTransaction();
    User::where('id_usuario', $ids['teacherId'])->lockForUpdate()->firstOrFail();

    $workers = [
        new Process([PHP_BINARY, __FILE__, 'worker', (string) $ids['teacherId'], (string) $ids['courseIds'][0], implode(',', array_slice($ids['salonIds'], 1, 2))], $projectRoot),
        new Process([PHP_BINARY, __FILE__, 'worker', (string) $ids['teacherId'], (string) $ids['courseIds'][0], (string) $ids['salonIds'][2]], $projectRoot),
    ];
    foreach ($workers as $worker) {
        $worker->setTimeout(20);
        $worker->start();
    }
    usleep(750000);
    foreach ($workers as $worker) {
        if (!$worker->isRunning()) {
            throw new RuntimeException('Un proceso de reemplazo terminó antes de liberar el bloqueo de fila. ' . $worker->getErrorOutput());
        }
    }
    $connection->commit();

    foreach ($workers as $worker) {
        $worker->wait();
        if (!$worker->isSuccessful()) {
            throw new RuntimeException('Falló una petición concurrente: ' . $worker->getErrorOutput());
        }
    }

    $final = DB::table('docente_salon')->where('id_usuario', $ids['teacherId'])->where('id_curso', $ids['courseIds'][0])
        ->pluck('id_salon')->map(fn ($id) => (int) $id)->sort()->values()->all();
    $optionA = collect(array_slice($ids['salonIds'], 1, 2))->sort()->values()->all();
    $optionB = [(int) $ids['salonIds'][2]];
    if ($final !== $optionA && $final !== $optionB) {
        throw new RuntimeException('Las asignaciones finales no corresponden a uno de los dos reemplazos completos.');
    }
    if ((int) DB::table('docente_salon')->where('id_usuario', $ids['teacherId'])->where('id_curso', $ids['courseIds'][1])->value('id_salon') !== (int) $ids['salonIds'][3]) {
        throw new RuntimeException('La asignación concurrente de otro curso fue alterada.');
    }

    $ids['courseIds'][] = DB::table('cursos')->insertGetId([
        'materia' => 'ETA', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('curso_salon')->insert([
        'id_curso' => $ids['courseIds'][2], 'id_salon' => $ids['salonIds'][3],
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('docente_salon')->insert([
        'id_usuario' => $ids['teacherId'], 'id_salon' => $ids['salonIds'][3], 'id_curso' => $ids['courseIds'][2],
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $ids['studentId'] = DB::table('alumnos')->insertGetId([
        'id_apoderado' => null, 'id_salon' => $ids['salonIds'][3],
        'nombre' => 'Alumno ETA', 'apellido' => $token, 'dni' => 'E' . $token,
        'fecha_nacimiento' => '2011-03-04', 'usuario' => 'eta_concurrencia_' . $token,
        'contrasena' => bcrypt('integration-only'), 'qr' => null,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $ids['baseActivityIds'] = [];
    $ids['activityIds'] = [];
    foreach ([1, 2] as $index) {
        $ids['baseActivityIds'][] = DB::table('actividades')->insertGetId([
            'actividad' => "Actividad ETA {$index} {$token}", 'descripcion' => null, 'porcentaje' => 50,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ids['activityIds'][] = DB::table('curso_actividades')->insertGetId([
            'id_curso' => $ids['courseIds'][2], 'id_actividad' => $ids['baseActivityIds'][$index - 1],
            'fecha_entrega' => now()->addDays($index)->toDateString(), 'hora_entrega' => null, 'porcentaje' => 50,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $gradeWorkers = [
        new Process([PHP_BINARY, __FILE__, 'grade-worker', (string) $ids['teacherId'], (string) $ids['studentId'], (string) $ids['activityIds'][0], (string) $ids['activityIds'][1], '10'], $projectRoot),
        new Process([PHP_BINARY, __FILE__, 'grade-worker', (string) $ids['teacherId'], (string) $ids['studentId'], (string) $ids['activityIds'][0], (string) $ids['activityIds'][1], '20'], $projectRoot),
    ];
    foreach ($gradeWorkers as $worker) {
        $worker->setTimeout(20);
        $worker->start();
    }
    foreach ($gradeWorkers as $worker) {
        $worker->wait();
        if (!$worker->isSuccessful()) {
            throw new RuntimeException('Concurrent grade batch failed: ' . $worker->getErrorOutput());
        }
    }

    $finalGrades = DB::table('notas')->where('id_alumno', $ids['studentId'])
        ->whereIn('id_curso_actividad', $ids['activityIds'])->orderBy('id_curso_actividad')
        ->pluck('nota')->map(fn ($grade) => (int) $grade)->all();
    if ($finalGrades !== [10, 10] && $finalGrades !== [20, 20]) {
        throw new RuntimeException('Concurrent ETI/ETA batches left a partial combination of grades.');
    }
    echo 'PASS: concurrent ETI/ETA grade batches completed without partial results.' . PHP_EOL;
    echo 'PASS: dos reemplazos concurrentes se serializaron y el resultado final coincide íntegramente con una solicitud; la asignación de otro curso se conservó.' . PHP_EOL;
} finally {
    if (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    $cleanup();
}
