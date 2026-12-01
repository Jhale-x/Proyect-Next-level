<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class VisualMigrationPayload
{
    public static function build(string $role, string $module): array
    {
        $user = match ($role) {
            'alumno' => Auth::guard('alumno')->user(),
            'apoderado' => Auth::guard('apoderado')->user(),
            default => Auth::user(),
        };

        $navigation = self::navigation($role);
        $roleNames = [
            'admin' => 'Administrador',
            'docente' => 'Docente',
            'auxiliar' => 'Auxiliar',
            'alumno' => 'Alumno',
            'apoderado' => 'Apoderado',
        ];
        $name = trim(($user->nombre ?? '') . ' ' . ($user->apellido ?? ''));

        return [
            'role' => $role,
            'module' => $module,
            'user' => [
                'name' => $name !== '' ? $name : $roleNames[$role],
                'role' => $roleNames[$role],
            ],
            'roleLabel' => $roleNames[$role],
            'navigationLabel' => 'Navegación para ' . strtolower($roleNames[$role]),
            'assets' => ['logo' => asset('images/next-level-logo.png')],
            'navigation' => $navigation,
            'links' => [
                'logout' => route('logout'),
                'messages' => self::messageUrl($role),
                'tools' => route(self::toolsRoute($role)),
                'support' => route(self::supportRoute($role)),
                'supportBack' => route(self::supportBackRoute($role)),
            ],
            'notificationsEnabled' => false,
        ];
    }

    private static function navigation(string $role): array
    {
        $routes = match ($role) {
            'admin' => [
                ['Inicio', 'admin.dashboard', 'house'],
                ['Página institucional', 'admin.pagina_institucional', 'house'],
                ['Estudiantes', 'admin.alumnos.index', 'people'],
                ['Cursos', 'admin.courses', 'book'],
                ['Docentes', 'admin.users.listado', 'person'],
                ['Usuarios', 'admin.users.index', 'people'],
                ['Actividades', 'admin.activity', 'calendar'],
                ['ETA', 'admin.eti', 'book'],
                ['Comunicaciones', 'admin.messages', 'mail'],
                ['Calendario', 'admin.calendar', 'calendar'],
                ['Herramientas', 'admin.tools', 'settings'],
            ],
            'docente' => [
                ['Página institucional', 'docente.pagina_institucional', 'house'],
                ['Cursos', 'docente.courses', 'book'],
                ['Actividades', 'docente.activity', 'calendar'],
                ['Calificaciones', 'docente.qualifications', 'people'],
                ['ETA', 'docente.eti', 'book'],
                ['Comunicaciones', 'docente.messages', 'mail'],
                ['Calendario', 'docente.calendar', 'calendar'],
                ['Herramientas', 'docente.tools', 'settings'],
            ],
            'auxiliar' => [
                ['Página institucional', 'auxiliar.pagina_institucional', 'house'],
                ['ETA', 'auxiliar.eta', 'book'],
                ['Comunicaciones', 'auxiliar.messages', 'mail'],
                ['Herramientas', 'auxiliar.tools', 'settings'],
            ],
            'alumno' => [
                ['Página institucional', 'alumno.pagina_institucional', 'house'],
                ['Cursos', 'alumno.courses', 'book'],
                ['Actividad', 'alumno.activity', 'calendar'],
                ['Calificaciones', 'alumno.qualifications', 'people'],
                ['Comunicaciones', 'alumno.messages', 'mail'],
                ['Calendario', 'alumno.calendar', 'calendar'],
                ['Herramientas', 'alumno.tools', 'settings'],
            ],
            'apoderado' => [
                ['Página institucional', 'apoderado.pagina_institucional', 'house'],
                ['Cursos', 'apoderado.courses', 'book'],
                ['Actividad', 'apoderado.activity', 'calendar'],
                ['Calendario', 'apoderado.calendar', 'calendar'],
                ['Herramientas', 'apoderado.tools', 'settings'],
            ],
        };

        return array_map(fn (array $item) => [
            'label' => $item[0],
            'url' => route($item[1]),
            'icon' => $item[2],
        ], $routes);
    }

    private static function messageUrl(string $role): ?string
    {
        $routeName = match ($role) {
            'admin' => 'admin.messages',
            'docente' => 'docente.messages',
            'auxiliar' => 'auxiliar.messages',
            'alumno' => 'alumno.messages',
            default => null,
        };

        return $routeName ? route($routeName) : null;
    }

    private static function toolsRoute(string $role): string
    {
        return match ($role) {
            'admin' => 'admin.tools',
            'docente' => 'docente.tools',
            'auxiliar' => 'auxiliar.tools',
            'alumno' => 'alumno.tools',
            default => 'apoderado.tools',
        };
    }

    private static function supportRoute(string $role): string
    {
        return match ($role) {
            'admin' => 'admin.support',
            'docente' => 'docente.support',
            'auxiliar' => 'auxiliar.support',
            'alumno' => 'alumno.suport',
            default => 'apoderado.suport',
        };
    }

    private static function supportBackRoute(string $role): string
    {
        return $role === 'apoderado' ? route('alumno.tools') : route(self::toolsRoute($role));
    }
}
