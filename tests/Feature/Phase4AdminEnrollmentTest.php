<?php

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);

function phase4AdminEnrollmentFixture(): array
{
    $token = bin2hex(random_bytes(8));
    $now = now();
    $levelId = DB::table('niveles')->insertGetId([
        'nivel' => 'Registro ' . $token,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $gradeId = DB::table('grados')->insertGetId([
        'id_nivel' => $levelId,
        'grado' => 'Grado ' . $token,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $sectionId = DB::table('secciones')->insertGetId([
        'seccion' => 'Sección ' . $token,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $salonId = DB::table('salones')->insertGetId([
        'id_nivel' => $levelId,
        'id_grado' => $gradeId,
        'id_seccion' => $sectionId,
        'id_facultad' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $adminId = DB::table('users')->insertGetId([
        'id_curso' => null,
        'nombre' => 'Admin Test',
        'apellido' => $token,
        'dni' => 'A' . $token,
        'fecha_nacimiento' => '1980-01-01',
        'usuario' => 'admin_enrollment_' . $token,
        'contrasena' => bcrypt('phase4-test-only'),
        'foto' => null,
        'rol' => 'administrador',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return compact('token', 'levelId', 'gradeId', 'sectionId', 'salonId', 'adminId');
}

function phase4AdminEnrollmentPayload(array $fixture, array $overrides = []): array
{
    return array_merge([
        'nombre' => 'Alumno',
        'apellido' => $fixture['token'],
        'dni' => substr((string) random_int(10000000, 99999999), 0, 8),
        'fecha_nacimiento' => '2012-06-15',
        'usuario' => 'alumno_' . $fixture['token'],
        'contrasena' => 'phase4-test-only',
        'id_nivel' => $fixture['levelId'],
        'id_grado' => $fixture['gradeId'],
        'id_seccion' => $fixture['sectionId'],
        'registrar_apoderado' => '1',
        'apoderado_nombre' => 'Apoderado',
        'apoderado_apellido' => $fixture['token'],
        'apoderado_dni' => substr((string) random_int(10000000, 99999999),  0, 8),
    ], $overrides);
}

test('administrative enrollment atomically creates student guardian and QR reference', function () {
    $fixture = phase4AdminEnrollmentFixture();
    $payload = phase4AdminEnrollmentPayload($fixture);
    $disk = Mockery::mock();
    $disk->shouldReceive('put')->once()->andReturnTrue();
    Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

    $response = $this->actingAs(User::findOrFail($fixture['adminId']))
        ->post(route('admin.alumnos.store'), $payload);

    $response->assertRedirect(route('admin.alumnos.index'));
    $student = DB::table('alumnos')->where('usuario', 'alumno_' . $fixture['token'])->first();
    expect($student)->not->toBeNull()
        ->and($student->id_salon)->toBe($fixture['salonId'])
        ->and($student->id_apoderado)->not->toBeNull()
        ->and($student->qr)->toBe('qr/alumnos/ALU-' . $student->id_alumno . '.svg');
    $this->assertDatabaseHas('apoderados', [
        'id_apoderado' => $student->id_apoderado,
        'dni' => $payload['apoderado_dni'],
    ]);
});

test('administrative enrollment rejects incomplete guardian data without writing rows', function () {
    $fixture = phase4AdminEnrollmentFixture();
    $payload = phase4AdminEnrollmentPayload($fixture, ['apoderado_dni' => '']);
    $guardianCount = DB::table('apoderados')->count();
    $response = $this->actingAs(User::findOrFail($fixture['adminId']))
        ->from('/admin/users')->post(route('admin.alumnos.store'), $payload);

    $response->assertSessionHasErrors(['apoderado_dni']);
    $this->assertDatabaseMissing('alumnos', ['usuario' => 'alumno_' . $fixture['token']]);
    expect(DB::table('apoderados')->count())->toBe($guardianCount);
});

test('administrative enrollment rolls back student and guardian when QR storage fails', function () {
    $fixture = phase4AdminEnrollmentFixture();
    $payload = phase4AdminEnrollmentPayload($fixture);
    $disk = Mockery::mock();
    $disk->shouldReceive('put')->once()->andReturnFalse();
    $disk->shouldReceive('delete')->once()->withArgs(fn ($path) => str_starts_with($path, 'qr/alumnos/ALU-'));
    Storage::shouldReceive('disk')->twice()->with('public')->andReturn($disk);

    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs(User::findOrFail($fixture['adminId']))
        ->post(route('admin.alumnos.store'), $payload))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseMissing('alumnos', ['usuario' => 'alumno_' . $fixture['token']]);
    $this->assertDatabaseMissing('apoderados', ['dni' => $payload['apoderado_dni']]);
});

test('administrative enrollment rejects invalid DNI catalogs and mismatched salon without persistence', function () {
    $fixture = phase4AdminEnrollmentFixture();
    $payload = phase4AdminEnrollmentPayload($fixture, ['dni' => '123']);
    $admin = User::findOrFail($fixture['adminId']);

    $this->actingAs($admin)->from('/admin/users')->post(route('admin.alumnos.store'), $payload)
        ->assertSessionHasErrors(['dni']);
    $this->assertDatabaseMissing('alumnos', ['usuario' => 'alumno_' . $fixture['token']]);

    $duplicateDni = '8' . substr((string) random_int(1000000, 9999999), 0, 7);
    DB::table('alumnos')->insert([
        'id_apoderado' => null,
        'id_salon' => $fixture['salonId'],
        'nombre' => 'Alumno existente',
        'apellido' => $fixture['token'],
        'dni' => $duplicateDni,
        'fecha_nacimiento' => '2012-06-15',
        'usuario' => 'existing_dni_' . $fixture['token'],
        'contrasena' => bcrypt('phase4-test-only'),
        'qr' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $payload = phase4AdminEnrollmentPayload($fixture, ['dni' => $duplicateDni]);
    $this->actingAs($admin)->from('/admin/users')->post(route('admin.alumnos.store'), $payload)
        ->assertSessionHasErrors(['dni']);
    $this->assertDatabaseMissing('alumnos', ['usuario' => 'alumno_' . $fixture['token']]);

    $payload = phase4AdminEnrollmentPayload($fixture, ['id_nivel' => 99999999]);
    $this->actingAs($admin)->from('/admin/users')->post(route('admin.alumnos.store'), $payload)
        ->assertSessionHasErrors(['id_nivel']);

    $otherLevelId = DB::table('niveles')->insertGetId([
        'nivel' => 'Otro nivel ' . $fixture['token'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $otherGradeId = DB::table('grados')->insertGetId([
        'id_nivel' => $otherLevelId,
        'grado' => 'Otro grado ' . $fixture['token'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $payload = phase4AdminEnrollmentPayload($fixture, ['id_grado' => $otherGradeId]);
    $this->actingAs($admin)->from('/admin/users')->post(route('admin.alumnos.store'), $payload)
        ->assertSessionHas('error');

    $this->assertDatabaseMissing('alumnos', ['usuario' => 'alumno_' . $fixture['token']]);
    $this->assertDatabaseMissing('apoderados', ['dni' => $payload['apoderado_dni']]);
});
