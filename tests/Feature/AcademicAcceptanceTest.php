<?php

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\User;
use App\Services\CourseGradeCalculator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

uses(DatabaseTransactions::class);

function phase27Fixture(array $activitySpecs = [['Actividad A', 40], ['Actividad B', 60]], string $courseName = 'Integración'): array
{
    $token = bin2hex(random_bytes(6));
    $now = now();
    $levelId = DB::table('niveles')->insertGetId([
        'nivel' => "Nivel {$token}", 'created_at' => $now, 'updated_at' => $now,
    ]);
    $salonId = DB::table('salones')->insertGetId([
        'id_nivel' => $levelId, 'id_grado' => null, 'id_seccion' => null, 'id_facultad' => null,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $courseId = DB::table('cursos')->insertGetId([
        'materia' => $courseName, 'created_at' => $now, 'updated_at' => $now,
    ]);
    DB::table('curso_salon')->insert([
        'id_curso' => $courseId, 'id_salon' => $salonId, 'created_at' => $now, 'updated_at' => $now,
    ]);

    $teacherId = DB::table('users')->insertGetId(phase27UserData($token, 'docente'));
    DB::table('docente_salon')->insert([
        'id_usuario' => $teacherId, 'id_salon' => $salonId, 'id_curso' => $courseId,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $adminId = DB::table('users')->insertGetId(phase27UserData($token . 'a', 'administrador'));

    $guardianId = DB::table('apoderados')->insertGetId([
        'nombre' => 'Apoderado', 'apellido' => $token, 'dni' => 'G' . $token,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $studentId = DB::table('alumnos')->insertGetId([
        'id_apoderado' => $guardianId, 'id_salon' => $salonId,
        'nombre' => 'Alumno', 'apellido' => $token, 'dni' => 'S' . $token,
        'fecha_nacimiento' => '2012-01-01', 'usuario' => 'student_' . $token,
        'contrasena' => bcrypt('integration-only'), 'qr' => null,
        'created_at' => $now, 'updated_at' => $now,
    ]);

    $activityIds = [];
    foreach ($activitySpecs as [$name, $percentage]) {
        $activityId = DB::table('actividades')->insertGetId([
            'actividad' => $name, 'descripcion' => null, 'porcentaje' => $percentage,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $activityIds[] = DB::table('curso_actividades')->insertGetId([
            'id_curso' => $courseId, 'id_actividad' => $activityId,
            'fecha_entrega' => now()->addDays(2)->toDateString(), 'hora_entrega' => null,
            'porcentaje' => $percentage, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    return compact('token', 'levelId', 'salonId', 'courseId', 'teacherId', 'adminId', 'guardianId', 'studentId', 'activityIds');
}

function phase27UserData(string $token, string $role, ?int $courseId = null): array
{
    $dateSeed = crc32($token);
    $year = 1960 + ($dateSeed % 60);
    $month = 1 + (intdiv($dateSeed, 60) % 12);
    $day = 1 + (intdiv($dateSeed, 720) % 27);

    return [
        'id_curso' => $courseId,
        'nombre' => ucfirst($role), 'apellido' => $token, 'dni' => 'U' . $token,
        'fecha_nacimiento' => sprintf('%04d-%02d-%02d', $year, $month, $day),
        'usuario' => $role . '_' . $token, 'contrasena' => bcrypt('integration-only'),
        'foto' => null, 'rol' => $role, 'created_at' => now(), 'updated_at' => now(),
    ];
}

test('real course routes authorize administrator, teacher, auxiliary, student and guardian separately', function () {
    $fixture = phase27Fixture();
    $auxiliaryId = DB::table('users')->insertGetId(phase27UserData($fixture['token'] . 'x', 'auxiliar'));
    DB::table('docente_salon')->insert([
        'id_usuario' => $auxiliaryId, 'id_salon' => $fixture['salonId'], 'id_curso' => $fixture['courseId'],
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $detailPath = "/admin/salones/{$fixture['salonId']}/detalle?id_curso={$fixture['courseId']}";

    $this->actingAs(User::findOrFail($fixture['adminId']))->getJson($detailPath)->assertOk();
    $this->actingAs(User::findOrFail($fixture['teacherId']))
        ->getJson("/docente/salones/{$fixture['salonId']}/detalle?id_curso={$fixture['courseId']}")->assertOk();
    $this->actingAs(User::findOrFail($auxiliaryId))
        ->getJson("/docente/salones/{$fixture['salonId']}/detalle?id_curso={$fixture['courseId']}")->assertOk();

    $student = Alumno::findOrFail($fixture['studentId']);
    $this->actingAs($student, 'alumno')
        ->getJson("/alumno/courses/{$fixture['courseId']}/detalle")
        ->assertOk()->assertJsonPath('estado_promedio', CourseGradeCalculator::NO_GRADES);

    $guardian = Apoderado::findOrFail($fixture['guardianId']);
    $this->actingAs($guardian, 'apoderado')
        ->getJson("/apoderado/courses/{$fixture['courseId']}/detalle")
        ->assertOk()->assertJsonPath('alumnos.0.estado_promedio', CourseGradeCalculator::NO_GRADES);

    $this->actingAs(User::findOrFail($fixture['adminId']))->postJson("/admin/salones/{$fixture['salonId']}/guardar-notas", [
        'id_curso' => $fixture['courseId'],
        'notas' => [
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => 10],
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][1], 'nota' => 18],
        ],
    ])->assertOk();
    $this->actingAs(User::findOrFail($fixture['teacherId']))
        ->getJson("/docente/salones/{$fixture['salonId']}/detalle?id_curso={$fixture['courseId']}")
        ->assertOk()->assertJsonPath("promedios.{$fixture['studentId']}.promedio", '14.80');
    $this->actingAs(Alumno::findOrFail($fixture['studentId']), 'alumno')
        ->getJson("/alumno/courses/{$fixture['courseId']}/detalle")
        ->assertOk()->assertJsonPath('promedio', '14.80');
    $this->actingAs(Apoderado::findOrFail($fixture['guardianId']), 'apoderado')
        ->getJson("/apoderado/courses/{$fixture['courseId']}/detalle")
        ->assertOk()->assertJsonPath('alumnos.0.promedio', '14.80');

    $this->actingAs($student, 'alumno')->postJson("/docente/salones/{$fixture['salonId']}/guardar-notas", [
        'id_curso' => $fixture['courseId'], 'notas' => [],
    ])->assertForbidden();
});

test('HTTP grade save updates valid scores and rejects invalid context or grade without partial writes', function () {
    $fixture = phase27Fixture();
    $teacher = User::findOrFail($fixture['teacherId']);
    $url = "/docente/salones/{$fixture['salonId']}/guardar-notas";

    $this->actingAs($teacher)->postJson($url, [
        'id_curso' => $fixture['courseId'],
        'notas' => [
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => 0],
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][1], 'nota' => 20],
        ],
    ])->assertOk()->assertJsonPath("promedios.{$fixture['studentId']}.promedio", '12.00');

    $this->actingAs($teacher)->postJson($url, [
        'id_curso' => $fixture['courseId'],
        'notas' => [
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => 5],
            ['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][1], 'nota' => 20.01],
        ],
    ])->assertUnprocessable();

    expect((string) DB::table('notas')->where('id_alumno', $fixture['studentId'])
        ->where('id_curso_actividad', $fixture['activityIds'][0])->value('nota'))->toBe('0.00');

    $foreign = phase27Fixture();
    $this->actingAs($teacher)->postJson($url, [
        'id_curso' => $fixture['courseId'],
        'notas' => [['id_alumno' => $foreign['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => 19]],
    ])->assertUnprocessable();
    expect(DB::table('notas')->where('id_alumno', $foreign['studentId'])->exists())->toBeFalse();

    $unassigned = User::create(phase27UserData($fixture['token'] . 'u', 'docente'));
    $this->actingAs($unassigned)->postJson($url, [
        'id_curso' => $fixture['courseId'],
        'notas' => [['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => $fixture['activityIds'][0], 'nota' => 18]],
    ])->assertForbidden();

    $this->actingAs($teacher)->postJson($url, [
        'id_curso' => $fixture['courseId'],
        'notas' => [['id_alumno' => $fixture['studentId'], 'id_curso_actividad' => 99999999, 'nota' => 18]],
    ])->assertUnprocessable();
});

test('salon replacement accepts an empty set and preserves course links and user course field', function () {
    $fixture = phase27Fixture();
    $otherCourseId = DB::table('cursos')->insertGetId([
        'materia' => 'Curso independiente ' . $fixture['token'], 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('users')->where('id_usuario', $fixture['teacherId'])->update(['id_curso' => $otherCourseId]);
    DB::table('docente_salon')->insert([
        'id_usuario' => $fixture['teacherId'], 'id_salon' => $fixture['salonId'], 'id_curso' => $otherCourseId,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $auxiliaryId = DB::table('users')->insertGetId(phase27UserData($fixture['token'] . 'x', 'auxiliar'));
    DB::table('docente_salon')->insert([
        'id_usuario' => $auxiliaryId, 'id_salon' => $fixture['salonId'], 'id_curso' => $fixture['courseId'],
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs(User::findOrFail($fixture['adminId']))->post('/admin/courses/asignar-salones', [
        'docente_id' => $fixture['teacherId'], 'id_curso' => $fixture['courseId'], 'salones' => [],
    ])->assertRedirect();

    expect(DB::table('docente_salon')->where('id_usuario', $fixture['teacherId'])->where('id_curso', $fixture['courseId'])->count())->toBe(0)
        ->and(DB::table('docente_salon')->where('id_usuario', $fixture['teacherId'])->where('id_curso', $otherCourseId)->count())->toBe(1)
        ->and((int) DB::table('users')->where('id_usuario', $fixture['teacherId'])->value('id_curso'))->toBe($otherCourseId)
        ->and(DB::table('curso_salon')->where('id_curso', $fixture['courseId'])->where('id_salon', $fixture['salonId'])->exists())->toBeTrue();

    $this->actingAs(User::findOrFail($fixture['adminId']))->post('/admin/courses/asignar-salones', [
        'docente_id' => $auxiliaryId, 'id_curso' => $fixture['courseId'], 'salones' => [$fixture['salonId']],
    ])->assertRedirect();
    expect(DB::table('docente_salon')->where('id_usuario', $auxiliaryId)->where('id_curso', $fixture['courseId'])->exists())->toBeTrue();

    $this->actingAs(User::findOrFail($fixture['adminId']))->postJson('/admin/courses/asignar-salones', [
        'docente_id' => $fixture['adminId'], 'id_curso' => $fixture['courseId'], 'salones' => [],
    ])->assertUnprocessable();
});

test('percentage editing redistributes remaining weight and ETI individual save uses official calculation', function () {
    $fixture = phase27Fixture([['Uno', 20], ['Dos', 30], ['Tres', 50]]);
    $admin = User::findOrFail($fixture['adminId']);
    $this->actingAs($admin)->putJson('/admin/activities/' . $fixture['activityIds'][0] . '/fecha', [
        'fecha_entrega' => now()->addDays(3)->toDateString(), 'porcentaje' => 25,
    ])->assertOk();
    $weights = DB::table('curso_actividades')->where('id_curso', $fixture['courseId'])->orderBy('id_curso_actividad')->pluck('porcentaje')->map(fn ($v) => (int) $v)->all();
    expect($weights)->toBe([25, 28, 47])->and(array_sum($weights))->toBe(100);

    $eta = phase27Fixture([['Proyecto', 40], ['Evaluación', 60]], 'ETA');
    $auxiliaryId = DB::table('users')->insertGetId(phase27UserData($eta['token'] . 'x', 'auxiliar'));
    DB::table('docente_salon')->insert([
        'id_usuario' => $auxiliaryId, 'id_salon' => $eta['salonId'], 'id_curso' => $eta['courseId'],
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->actingAs(User::findOrFail($auxiliaryId))->postJson('/auxiliar/eta/guardar-promedio', [
        'alumno_id' => $eta['studentId'], 'curso_actividad_id' => $eta['activityIds'][0], 'nota' => 15,
    ])->assertOk();
    expect((string) DB::table('notas')->where('id_alumno', $eta['studentId'])
        ->where('id_curso_actividad', $eta['activityIds'][0])->value('nota'))->toBe('15.00');
});

test('Excel rejects unknown, ambiguous and duplicate-name rows with location and writes none of the workbook', function () {
    $fixture = phase27Fixture([['Lectura', 50], ['Escritura', 50]]);
    $duplicateId = DB::table('alumnos')->insertGetId([
        'id_apoderado' => $fixture['guardianId'], 'id_salon' => $fixture['salonId'],
        'nombre' => 'Alumno', 'apellido' => $fixture['token'], 'dni' => 'D' . $fixture['token'],
        'fecha_nacimiento' => '2013-01-01', 'usuario' => 'duplicate_' . $fixture['token'],
        'contrasena' => bcrypt('integration-only'), 'qr' => null,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $duplicateActivityId = DB::table('actividades')->insertGetId([
        'actividad' => 'Lectura', 'descripcion' => null, 'porcentaje' => 50,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('curso_actividades')->insert([
        'id_curso' => $fixture['courseId'], 'id_actividad' => $duplicateActivityId,
        'fecha_entrega' => now()->addDays(4)->toDateString(), 'hora_entrega' => null, 'porcentaje' => 0,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $path = storage_path('app/phase26_integration/ambiguous-' . $fixture['token'] . '.xlsx');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->fromArray([
        ['Apellidos y nombres', 'Lectura', 'Escritura', 'No existe'],
        ['Alumno ' . $fixture['token'], 18, 17, 15],
        ['Desconocido ' . $fixture['token'], 10, 12, 12],
    ], null, 'A1');
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
    $spreadsheet->disconnectWorksheets();

    try {
        $response = app(\App\Services\GradebookImportService::class)->import(
            new UploadedFile($path, basename($path), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            $fixture['courseId'], $fixture['salonId']
        );
        $messages = collect($response['errors'])->pluck('message')->implode(' ');

        expect($response['errors'])->not->toBeEmpty()
            ->and($messages)->toContain('actividad del curso')
            ->and($messages)->toContain('El nombre del alumno es ambiguo')
            ->and($messages)->toContain('Desconocido')
            ->and(collect($response['errors'])->contains(fn ($error) => $error['sheet'] === 'Hoja 1' && (int) $error['row'] === 1 && $error['column'] === 'B'))->toBeTrue()
            ->and(collect($response['errors'])->contains(fn ($error) => $error['sheet'] === 'Hoja 1' && (int) $error['row'] === 2 && $error['column'] === 'A'))->toBeTrue()
            ->and(DB::table('notas')->whereIn('id_alumno', [$fixture['studentId'], $duplicateId])->count())->toBe(0);
    } finally {
        if (is_file($path)) unlink($path);
    }
});
