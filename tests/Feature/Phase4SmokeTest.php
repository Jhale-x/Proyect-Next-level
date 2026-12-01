<?php

use App\Models\Alumno;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function phase4CTransientUser(string $role): User
{
    $user = new User();
    $user->setAttribute('id_usuario', 0);
    $user->setAttribute('rol', $role);
    $user->setAttribute('nombre', 'Smoke');
    $user->setAttribute('apellido', ucfirst($role));
    return $user;
}

function phase4CTransientStudent(): Alumno
{
    $student = new Alumno();
    $student->setAttribute('id_alumno', 0);
    $student->setAttribute('id_salon', 0);
    $student->setAttribute('nombre', 'Smoke');
    $student->setAttribute('apellido', 'Student');
    return $student;
}

test('read-only authenticated smoke covers principal screens for admin teacher auxiliary and student', function () {
    $roles = [
        [phase4CTransientUser('administrador'), 'web', [
            '/admin/dashboard', '/admin/courses', '/admin/qualifications',
            '/admin/messages', '/admin/alumnos/registro', '/admin/calendar',
        ]],
        [phase4CTransientUser('docente'), 'web', [
            '/docente/dashboard', '/docente/courses', '/docente/qualifications',
            '/docente/messages', '/docente/calendar',
        ]],
        [phase4CTransientUser('auxiliar'), 'web', [
            '/auxiliar/dashboard', '/auxiliar/eta', '/auxiliar/messages',
        ]],
        [phase4CTransientStudent(), 'alumno', [
            '/alumno/dashboard', '/alumno/courses', '/alumno/qualifications',
            '/alumno/messages', '/alumno/calendar',
        ]],
    ];

    foreach ($roles as [$actor, $guard, $paths]) {
        $this->actingAs($actor, $guard);
        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }
});

test('read-only smoke rejects cross-role admin access and preserves the auxiliary route boundary', function () {
    $this->actingAs(phase4CTransientUser('docente'))
        ->get('/admin/courses')
        ->assertRedirect(route('docente.pagina_institucional'));

    $this->actingAs(phase4CTransientUser('auxiliar'))
        ->get('/docente/eti')
        ->assertRedirect(route('auxiliar.dashboard'));

    $this->actingAs(phase4CTransientStudent(), 'alumno')
        ->get('/admin/courses')
        ->assertForbidden();
});
