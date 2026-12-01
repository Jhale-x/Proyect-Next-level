<?php

use App\Models\Alumno;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

function phase4MessageFixture(): array
{
    $token = bin2hex(random_bytes(6));
    $now = now();
    $levelId = DB::table('niveles')->insertGetId([
        'nivel' => 'Mensajería ' . $token,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $salonIds = [];
    foreach ([1, 2] as $index) {
        $salonIds[] = DB::table('salones')->insertGetId([
            'id_nivel' => $levelId,
            'id_grado' => null,
            'id_seccion' => null,
            'id_facultad' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $courseIds = [];
    $courseSalonIds = [];
    foreach ([1, 2] as $index) {
        $courseIds[] = DB::table('cursos')->insertGetId([
            'materia' => 'Mensajería ' . $token . ' ' . $index,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $courseSalonIds[] = DB::table('curso_salon')->insertGetId([
            'id_curso' => $courseIds[$index - 1],
            'id_salon' => $salonIds[$index - 1],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $createUser = function (string $role, int $index) use ($token, $now): int {
        $candidateDate = now()->subDays(crc32($token . $index) % 30000)->toDateString();
        while (DB::table('users')->where('fecha_nacimiento', $candidateDate)->exists()) {
            $candidateDate = now()->subDays(random_int(1, 30000))->toDateString();
        }

        return DB::table('users')->insertGetId([
            'id_curso' => null,
            'nombre' => ucfirst($role),
            'apellido' => $token . $index,
            'dni' => 'M' . $token . $index,
            'fecha_nacimiento' => $candidateDate,
            'usuario' => $role . '_message_' . $token . $index,
            'contrasena' => bcrypt('phase4-test-only'),
            'foto' => null,
            'rol' => $role,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    };

    $teacherId = $createUser('docente', 1);
    $auxiliaryId = $createUser('auxiliar', 2);
    $administratorId = $createUser('administrador', 3);
    $unassignedTeacherId = $createUser('docente', 4);

    foreach ([[$teacherId, 0], [$auxiliaryId, 0], [$unassignedTeacherId, 1]] as [$userId, $contextIndex]) {
        DB::table('docente_salon')->insert([
            'id_usuario' => $userId,
            'id_salon' => $salonIds[$contextIndex],
            'id_curso' => $courseIds[$contextIndex],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $createStudent = function (int $index, int $contextIndex) use ($token, $salonIds, $now): int {
        return DB::table('alumnos')->insertGetId([
            'id_apoderado' => null,
            'id_salon' => $salonIds[$contextIndex],
            'nombre' => 'Alumno',
            'apellido' => $token . $index,
            'dni' => 'S' . $token . $index,
            'fecha_nacimiento' => now()->subYears(10 + $index)->toDateString(),
            'usuario' => 'student_message_' . $token . $index,
            'contrasena' => bcrypt('phase4-test-only'),
            'qr' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    };

    $studentId = $createStudent(1, 0);
    $foreignStudentId = $createStudent(2, 1);

    return compact('teacherId', 'auxiliaryId', 'administratorId', 'unassignedTeacherId', 'studentId', 'foreignStudentId', 'courseIds', 'salonIds', 'courseSalonIds');
}

test('messaging recipient directories enforce the approved role and course-salon scope', function () {
    $fixture = phase4MessageFixture();
    $contextId = $fixture['courseSalonIds'][0];

    $teacherResponse = $this->actingAs(User::findOrFail($fixture['teacherId']))
        ->getJson("/docente/messages/usuarios/{$contextId}")->assertOk();
    $teacherRecipientIds = collect($teacherResponse->json())->pluck('id')->map(fn ($id) => (int) $id);
    expect($teacherRecipientIds)->toContain($fixture['auxiliaryId'], $fixture['studentId'], $fixture['administratorId'])
        ->not->toContain($fixture['foreignStudentId'], $fixture['unassignedTeacherId']);

    $student = Alumno::findOrFail($fixture['studentId']);
    $studentResponse = $this->actingAs($student, 'alumno')
        ->getJson("/alumno/messages/usuarios/{$contextId}")->assertOk();
    $studentRecipientIds = collect($studentResponse->json())->pluck('id')->map(fn ($id) => (int) $id);
    expect($studentRecipientIds)->toContain($fixture['teacherId'], $fixture['auxiliaryId'])
        ->not->toContain($fixture['administratorId'], $fixture['studentId']);

    $this->getJson('/alumno/messages/usuarios/' . $fixture['courseSalonIds'][1])->assertForbidden();
});

test('messaging writes validate sender context and recipient before persistence', function () {
    $fixture = phase4MessageFixture();
    $contextId = $fixture['courseSalonIds'][0];
    $baseCount = DB::table('messages')->count();
    $teacher = User::findOrFail($fixture['teacherId']);

    $this->actingAs($teacher)->postJson('/docente/messages/responder', [
        'id_usuario' => $fixture['studentId'],
        'tipo' => 'alumno',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'Mensaje de prueba autorizado',
    ])->assertOk()->assertJsonStructure(['success', 'message_id']);

    $afterAuthorizedWrite = DB::table('messages')->count();
    expect($afterAuthorizedWrite)->toBe($baseCount + 1);
    $this->assertDatabaseHas('messages', [
        'id_emisor_usuario' => $fixture['teacherId'],
        'id_receptor_alumno' => $fixture['studentId'],
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
    ]);

    $this->postJson('/docente/messages/responder', [
        'id_usuario' => $fixture['foreignStudentId'],
        'tipo' => 'alumno',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'No debe persistir',
    ])->assertForbidden();
    expect(DB::table('messages')->count())->toBe($afterAuthorizedWrite);

    $this->actingAs(Alumno::findOrFail($fixture['studentId']), 'alumno')
        ->postJson('/alumno/messages/responder', [
            'id_usuario' => $fixture['teacherId'],
            'tipo' => 'user',
            'id_curso' => $fixture['courseIds'][0],
            'id_curso_salon' => $contextId,
            'contenido' => 'Respuesta de alumno autorizada',
        ])->assertOk()->assertJsonStructure(['success', 'message_id']);

    $countAfterStudentWrite = DB::table('messages')->count();
    $this->postJson('/alumno/messages/responder', [
        'id_usuario' => $fixture['administratorId'],
        'tipo' => 'user',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'No debe persistir',
    ])->assertForbidden();
    expect(DB::table('messages')->count())->toBe($countAfterStudentWrite);
});

test('message reads are limited to participant conversations and auxiliary docente routes are explicit', function () {
    $fixture = phase4MessageFixture();
    $contextId = $fixture['courseSalonIds'][0];
    $now = now();
    DB::table('messages')->insert([
        'id_emisor' => $fixture['teacherId'],
        'emisor_tipo' => 'user',
        'id_emisor_usuario' => $fixture['teacherId'],
        'id_emisor_alumno' => null,
        'id_receptor' => $fixture['studentId'],
        'receptor_tipo' => 'alumno',
        'id_receptor_usuario' => null,
        'id_receptor_alumno' => $fixture['studentId'],
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'Conversación aislada',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $this->actingAs(User::findOrFail($fixture['teacherId']))
        ->getJson("/docente/messages/chat/{$contextId}?usuario={$fixture['studentId']}&tipo=alumno")
        ->assertOk()->assertJsonCount(1)->assertJsonPath('0.contenido', 'Conversación aislada');
    $this->getJson('/docente/messages/chat/' . $fixture['courseSalonIds'][1] . '?usuario=' . $fixture['foreignStudentId'] . '&tipo=alumno')
        ->assertForbidden();
    $this->getJson("/docente/messages/conversaciones/{$contextId}")
        ->assertOk()->assertJsonFragment(['id' => $fixture['studentId'], 'tipo' => 'alumno']);

    $this->actingAs(User::findOrFail($fixture['auxiliaryId']))
        ->getJson("/docente/salones/{$fixture['salonIds'][0]}/detalle?id_curso={$fixture['courseIds'][0]}")
        ->assertOk();
    $this->getJson('/docente/eti')->assertRedirect();
    $this->getJson('/docente/messages')->assertRedirect();
});

test('administrator and auxiliary messaging follow their approved scopes', function () {
    $fixture = phase4MessageFixture();
    $contextId = $fixture['courseSalonIds'][0];

    $this->actingAs(User::findOrFail($fixture['administratorId']))
        ->getJson("/admin/messages/usuarios/{$contextId}")
        ->assertOk()
        ->assertJsonFragment(['id' => $fixture['studentId'], 'tipo' => 'alumno']);
    $this->getJson('/admin/messages/usuarios/' . $fixture['courseSalonIds'][1])
        ->assertOk()
        ->assertJsonFragment(['id' => $fixture['foreignStudentId'], 'tipo' => 'alumno']);

    $this->postJson('/admin/messages/responder', [
        'id_usuario' => $fixture['studentId'],
        'tipo' => 'alumno',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'Mensaje administrativo autorizado',
    ])->assertOk();

    $auxiliary = User::findOrFail($fixture['auxiliaryId']);
    $auxiliaryRecipients = $this->actingAs($auxiliary)
        ->getJson("/auxiliar/messages/usuarios/{$contextId}")
        ->assertOk();
    expect(collect($auxiliaryRecipients->json())->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->toContain($fixture['teacherId'], $fixture['administratorId'], $fixture['studentId'])
        ->not->toContain($fixture['unassignedTeacherId'], $fixture['foreignStudentId']);

    $this->postJson('/auxiliar/messages/responder', [
        'id_usuario' => $fixture['studentId'],
        'tipo' => 'alumno',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'Mensaje auxiliar autorizado',
    ])->assertOk();

    $countAfterAllowedWrites = DB::table('messages')->count();
    $this->postJson('/auxiliar/messages/responder', [
        'id_usuario' => $fixture['unassignedTeacherId'],
        'tipo' => 'user',
        'id_curso' => $fixture['courseIds'][0],
        'id_curso_salon' => $contextId,
        'contenido' => 'Mensaje auxiliar no autorizado',
    ])->assertForbidden();
    expect(DB::table('messages')->count())->toBe($countAfterAllowedWrites);
});

test('guardian cannot access messaging routes', function () {
    $routes = app('router')->getRoutes();
    $guardianMessageRoutes = collect($routes)->filter(fn ($route) => str_starts_with($route->uri(), 'apoderado/messages'));

    expect($guardianMessageRoutes)->toBeEmpty();
    $this->getJson('/apoderado/messages')->assertNotFound();
});
