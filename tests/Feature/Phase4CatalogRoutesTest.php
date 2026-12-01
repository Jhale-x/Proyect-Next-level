<?php

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

function phase4CUnsavedAdmin(): User
{
    $admin = new User();
    $admin->setAttribute('id_usuario', 0);
    $admin->setAttribute('rol', 'administrador');
    $admin->setAttribute('nombre', 'Smoke Test');
    $admin->setAttribute('apellido', 'Transitorio');

    return $admin;
}

test('admin courses smoke loads the catalog form and canonical endpoints', function () {
    $response = $this->actingAs(phase4CUnsavedAdmin())->get('/admin/courses')->assertOk();

    $response->assertSee('admin-courses-react-root');
    $response->assertSee('levelsStore');
    $response->assertSee('sectionsStore');
    $response->assertSee('gradesStore');
    $response->assertSee('facultiesStore');
});

test('admin catalog aliases validate and persist section grade and faculty behavior within transaction', function () {
    $admin = phase4CUnsavedAdmin();
    $token = bin2hex(random_bytes(5));

    $this->actingAs($admin)->from('/admin/courses')
        ->post('/admin/config/secciones/multiple', [])
        ->assertSessionHasErrors(['secciones']);
    $this->from('/admin/courses')
        ->post('/admin/config/grados/multiple', ['grados' => [['grado' => '', 'id_nivel' => 99999999]]])
        ->assertSessionHasErrors(['grados.0.grado', 'grados.0.id_nivel']);
    $this->from('/admin/courses')
        ->post('/admin/config/facultades/multiple', ['facultades' => ['']])
        ->assertSessionHasErrors(['facultades.0']);

    $sectionName = 'F4C1 Seccion ' . $token;
    $this->from('/admin/courses')->post('/admin/config/secciones/multiple', [
        'secciones' => [$sectionName],
    ])->assertRedirect('/admin/courses')->assertSessionHas('success');
    $sectionId = (int) DB::table('secciones')->where('seccion', $sectionName)->value('id_seccion');
    expect($sectionId)->toBeGreaterThan(0)
        ->and(DB::table('salones')->where('id_seccion', $sectionId)->count())
        ->toBe(DB::table('grados')->count());

    $levelId = (int) DB::table('niveles')->orderBy('id_nivel')->value('id_nivel');
    $gradeName = 'F4C1 Grado ' . $token;
    $this->from('/admin/courses')->post('/admin/config/grados/multiple', [
        'grados' => [['grado' => $gradeName, 'id_nivel' => $levelId]],
    ])->assertRedirect('/admin/courses')->assertSessionHas('success');
    $gradeId = (int) DB::table('grados')->where('grado', $gradeName)->value('id_grado');
    expect($gradeId)->toBeGreaterThan(0)
        ->and(DB::table('salones')->where('id_grado', $gradeId)->count())
        ->toBe(DB::table('secciones')->count());

    $facultyName = 'F4C1 Facultad ' . $token;
    $this->from('/admin/courses')->post('/admin/config/facultades/multiple', [
        'facultades' => [$facultyName],
    ])->assertRedirect('/admin/courses')->assertSessionHas('success');
    $facultyId = (int) DB::table('facultades')->where('facultad', $facultyName)->value('id_facultad');
    expect($facultyId)->toBeGreaterThan(0);
    $this->assertDatabaseHas('salones', [
        'id_nivel' => 3,
        'id_grado' => null,
        'id_seccion' => null,
        'id_facultad' => $facultyId,
    ]);
});

test('catalog aliases reject non-administrator actors before validation', function () {
    $teacher = new User();
    $teacher->setAttribute('id_usuario', 0);
    $teacher->setAttribute('rol', 'docente');

    $unauthorizedRedirect = route('docente.pagina_institucional');
    $this->actingAs($teacher)->postJson('/admin/config/secciones/multiple', ['secciones' => ['No persistir']])
        ->assertRedirect($unauthorizedRedirect);
    $this->postJson('/admin/config/grados/multiple', ['grados' => []])->assertRedirect($unauthorizedRedirect);
    $this->postJson('/admin/config/facultades/multiple', ['facultades' => ['No persistir']])->assertRedirect($unauthorizedRedirect);
});
