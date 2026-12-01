<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\EtiController;
use App\Http\Controllers\EtisController;
use App\Http\Controllers\SalonController;
use App\Models\User;
use App\Services\CourseGradeCalculator;
use App\Services\CourseSalonAssignmentRules;
use App\Services\EtaGradebookService;
use App\Services\GradebookImportService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

uses(DatabaseTransactions::class);

function phase26Fixture(string $courseName, array $activitySpecs, bool $eta = false): array
{
    $token = bin2hex(random_bytes(5));
    $now = now();
    $levelId = DB::table('niveles')->insertGetId([
        'nivel' => "Integracion {$token}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $salonId = DB::table('salones')->insertGetId([
        'id_nivel' => $levelId,
        'id_grado' => null,
        'id_seccion' => null,
        'id_facultad' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $courseId = DB::table('cursos')->insertGetId([
        'materia' => $eta ? 'ETA' : "{$courseName} {$token}",
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('curso_salon')->insert([
        'id_curso' => $courseId,
        'id_salon' => $salonId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $teacherId = DB::table('users')->insertGetId([
        'id_curso' => null,
        'nombre' => 'Docente',
        'apellido' => $token,
        'dni' => "D{$token}",
        'fecha_nacimiento' => '1980-01-' . str_pad((string) ((hexdec(substr($token, 0, 2)) % 27) + 1), 2, '0', STR_PAD_LEFT),
        'usuario' => "docente_{$token}",
        'contrasena' => bcrypt('integration-only'),
        'rol' => 'docente',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('docente_salon')->insert([
        'id_usuario' => $teacherId,
        'id_salon' => $salonId,
        'id_curso' => $courseId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $studentId = DB::table('alumnos')->insertGetId([
        'id_apoderado' => null,
        'id_salon' => $salonId,
        'nombre' => 'Alumno',
        'apellido' => $token,
        'dni' => "A{$token}",
        'fecha_nacimiento' => '2012-01-' . str_pad((string) ((hexdec(substr($token, 2, 2)) % 27) + 1), 2, '0', STR_PAD_LEFT),
        'usuario' => "alumno_{$token}",
        'contrasena' => bcrypt('integration-only'),
        'qr' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $activityIds = [];
    foreach ($activitySpecs as $index => [$name, $percentage]) {
        $activityId = DB::table('actividades')->insertGetId([
            'actividad' => $name,
            'descripcion' => null,
            'porcentaje' => $percentage,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $activityIds[] = DB::table('curso_actividades')->insertGetId([
            'id_curso' => $courseId,
            'id_actividad' => $activityId,
            'fecha_entrega' => now()->addDays($index + 1)->toDateString(),
            'hora_entrega' => null,
            'porcentaje' => $percentage,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    return compact('levelId', 'salonId', 'courseId', 'teacherId', 'studentId', 'activityIds', 'token');
}

function phase26Workbook(string $path, array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
    $spreadsheet->disconnectWorksheets();

    return new UploadedFile(
        $path,
        basename($path),
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );
}

test('course salon replacement is scoped to the chosen teacher and course', function () {
    $fixture = phase26Fixture('Cursos', [['Actividad 1', 100]]);
    $now = now();
    $extraSalonIds = [];
    foreach ([1, 2] as $index) {
        $extraSalonIds[] = DB::table('salones')->insertGetId([
            'id_nivel' => $fixture['levelId'],
            'id_grado' => null,
            'id_seccion' => null,
            'id_facultad' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
    $unlinkedSalonId = DB::table('salones')->insertGetId([
        'id_nivel' => $fixture['levelId'],
        'id_grado' => null,
        'id_seccion' => null,
        'id_facultad' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $otherCourseId = DB::table('cursos')->insertGetId([
        'materia' => 'Otro curso ' . $fixture['token'],
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('curso_salon')->insert([
        'id_curso' => $otherCourseId,
        'id_salon' => $extraSalonIds[1],
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $otherTeacherId = DB::table('users')->insertGetId([
        'id_curso' => null,
        'nombre' => 'Otro',
        'apellido' => $fixture['token'],
        'dni' => 'O' . $fixture['token'],
        'fecha_nacimiento' => '1981-02-01',
        'usuario' => 'otro_' . $fixture['token'],
        'contrasena' => bcrypt('integration-only'),
        'rol' => 'docente',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('curso_salon')->insert([
        ['id_curso' => $fixture['courseId'], 'id_salon' => $extraSalonIds[0], 'created_at' => $now, 'updated_at' => $now],
        ['id_curso' => $fixture['courseId'], 'id_salon' => $extraSalonIds[1], 'created_at' => $now, 'updated_at' => $now],
    ]);
    DB::table('docente_salon')->insert([
        ['id_usuario' => $fixture['teacherId'], 'id_salon' => $extraSalonIds[1], 'id_curso' => $otherCourseId, 'created_at' => $now, 'updated_at' => $now],
        ['id_usuario' => $otherTeacherId, 'id_salon' => $extraSalonIds[0], 'id_curso' => $fixture['courseId'], 'created_at' => $now, 'updated_at' => $now],
    ]);

    $controller = app(CourseController::class);
    $controller->asignarSalones(Request::create('/', 'POST', [
        'docente_id' => $fixture['teacherId'],
        'id_curso' => $fixture['courseId'],
        'salones' => [$extraSalonIds[0]],
    ]), app(CourseSalonAssignmentRules::class));

    expect(DB::table('docente_salon')->where('id_usuario', $fixture['teacherId'])->where('id_curso', $fixture['courseId'])->pluck('id_salon')->map(fn ($id) => (int) $id)->all())
        ->toBe([$extraSalonIds[0]])
        ->and(DB::table('docente_salon')->where('id_usuario', $otherTeacherId)->where('id_curso', $fixture['courseId'])->value('id_salon'))
        ->toBe($extraSalonIds[0])
        ->and(DB::table('docente_salon')->where('id_usuario', $fixture['teacherId'])->where('id_curso', $otherCourseId)->value('id_salon'))
        ->toBe($extraSalonIds[1])
        ->and(DB::table('curso_salon')->where('id_curso', $fixture['courseId'])->count())
        ->toBe(3);

    expect(fn () => $controller->asignarSalones(Request::create('/', 'POST', [
        'docente_id' => $fixture['teacherId'],
        'id_curso' => $fixture['courseId'],
        'salones' => [$unlinkedSalonId],
    ]), app(CourseSalonAssignmentRules::class)))->toThrow(ValidationException::class);
});

test('course note endpoint calculates official average and rejects activity from another course', function () {
    $fixture = phase26Fixture('Ciencias', [['Práctica A', 40], ['Práctica B', 60]]);
    Auth::login(User::findOrFail($fixture['teacherId']));
    $controller = app(CourseController::class);
    $response = $controller->guardarNotasSalon(Request::create('/', 'POST', [
        'id_curso' => $fixture['courseId'],
        'notas' => [
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => '10'],
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][1], 'nota' => '0'],
        ],
    ]), $fixture['salonId'], app(CourseGradeCalculator::class));
    $result = $response->getData(true)['promedios'][$fixture['studentId']];

    expect($result['estado_promedio'])->toBe(CourseGradeCalculator::DEFINITIVE)
        ->and($result['promedio'])->toBe('4.00')
        ->and(\App\Models\Nota::where('id_alumno', $fixture['studentId'])->count())->toBe(2);

    $foreign = phase26Fixture('Otro', [['Actividad externa', 100]]);
    expect(fn () => $controller->guardarNotasSalon(Request::create('/', 'POST', [
        'id_curso' => $fixture['courseId'],
        'notas' => [
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => '18'],
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $foreign['activityIds'][0], 'nota' => '18'],
        ],
    ]), $fixture['salonId'], app(CourseGradeCalculator::class)))->toThrow(ValidationException::class);

    expect((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->value('nota'))
        ->toBe('10.00');
});

test('ETI batch saves are atomic, authorized, and return the Laravel average', function () {
    $fixture = phase26Fixture('ETA', [['Proyecto', 40], ['Evaluación', 60]], true);
    $foreign = phase26Fixture('Matemáticas', [['Actividad ajena', 100]]);
    Auth::login(User::findOrFail($fixture['teacherId']));
    $service = app(EtaGradebookService::class);

    $response = app(EtisController::class)->guardarMultiplesPromedios(Request::create('/', 'POST', ['notas' => [
        ['alumno_id' => $fixture['studentId'], 'curso_actividad_id' => $fixture['activityIds'][0], 'nota' => '15'],
        ['alumno_id' => $fixture['studentId'], 'curso_actividad_id' => $fixture['activityIds'][1], 'nota' => '17'],
    ]]), $service);
    $averages = $response->getData(true)['promedios'];
    $key = $fixture['studentId'] . '-' . $fixture['courseId'];

    expect($averages[$key]['estado_promedio'])->toBe(CourseGradeCalculator::DEFINITIVE)
        ->and($averages[$key]['promedio'])->toBe('16.20');

    try {
        $service->saveMany([
            ['alumno_id' => $fixture['studentId'], 'curso_actividad_id' => $fixture['activityIds'][0], 'nota' => '10'],
            ['alumno_id' => $fixture['studentId'], 'curso_actividad_id' => $foreign['activityIds'][0], 'nota' => '10'],
        ]);
        test()->fail('El lote debió rechazarse por incluir una actividad de otro curso.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('notas.1')
            ->and($exception->errors()['notas.1'][0])->toContain((string) $fixture['studentId'])
            ->and($exception->errors()['notas.1'][0])->toContain((string) $foreign['activityIds'][0]);
    }

    expect((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->value('nota'))
        ->toBe('15.00')
        ->and(\App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $foreign['activityIds'][0])->exists())
        ->toBeFalse();

    DB::table('users')->where('id_usuario', $fixture['teacherId'])->update(['rol' => 'auxiliar']);
    Auth::login(User::findOrFail($fixture['teacherId']));
    $auxiliaryResponse = app(EtiController::class)->guardarMultiplesPromedios(Request::create('/', 'POST', ['notas' => [
        ['alumno_id' => $fixture['studentId'], 'curso_actividad_id' => $fixture['activityIds'][0], 'nota' => '14'],
    ]]), $service);
    expect($auxiliaryResponse->getStatusCode())->toBe(200)
        ->and((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->value('nota'))
        ->toBe('14.00');
});

test('Excel import preserves absent activity columns, deletes blank cells, rejects invalid files atomically, and exports the official average', function () {
    $fixture = phase26Fixture('Comunicación', [['Lectura', 50], ['Escritura', 50]]);
    Auth::login(User::findOrFail($fixture['teacherId']));
    $directory = storage_path('app/phase26_integration');
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    $importer = app(GradebookImportService::class);
    $studentName = 'Alumno ' . $fixture['token'];

    $oneColumnPath = $directory . DIRECTORY_SEPARATOR . 'one-column-' . $fixture['token'] . '.xlsx';
    $oneColumn = phase26Workbook($oneColumnPath, [
        ['Apellidos y nombres', 'Lectura'],
        [$studentName, '12'],
    ]);
    $result = $importer->import($oneColumn, $fixture['courseId'], $fixture['salonId']);
    expect($result['errors'])->toBeEmpty()
        ->and($result['written'])->toBe(1)
        ->and((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->value('nota'))
        ->toBe('12.00');

    \App\Models\Nota::updateOrCreate(
        ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][1]],
        ['nota' => 10]
    );
    expect(\App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][1])->value('nota'))
        ->toBe('10.00');

    $blankPath = $directory . DIRECTORY_SEPARATOR . 'blank-cell-' . $fixture['token'] . '.xlsx';
    $blank = phase26Workbook($blankPath, [
        ['Apellidos y nombres', 'Lectura', 'Escritura'],
        [$studentName, null, '18'],
    ]);
    $blankResult = $importer->import($blank, $fixture['courseId'], $fixture['salonId']);
    expect($blankResult['errors'])->toBeEmpty()
        ->and(\App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->exists())->toBeFalse()
        ->and((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][1])->value('nota'))->toBe('18.00');

    $invalidPath = $directory . DIRECTORY_SEPARATOR . 'invalid-grade-' . $fixture['token'] . '.xlsx';
    $invalid = phase26Workbook($invalidPath, [
        ['Apellidos y nombres', 'Lectura', 'Escritura'],
        [$studentName, '14', '21'],
    ]);
    $invalidResult = $importer->import($invalid, $fixture['courseId'], $fixture['salonId']);
    expect($invalidResult['errors'])->not->toBeEmpty()
        ->and(\App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][0])->exists())->toBeFalse()
        ->and((string) \App\Models\Nota::where('id_alumno', $fixture['studentId'])->where('id_curso_actividad', $fixture['activityIds'][1])->value('nota'))->toBe('18.00');

    $response = app(SalonController::class)->export($fixture['salonId'], $fixture['courseId'], app(CourseGradeCalculator::class));
    $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
    expect((float) $sheet->getCell('E6')->getValue())->toBe(18.0);

    foreach ([$oneColumnPath, $blankPath, $invalidPath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
});
