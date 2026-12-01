<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Role
{
    /**
     * The auxiliary role historically passed every docente route. Keep only
     * the academic read/write endpoints whose controllers also enforce an
     * assigned course-salon, plus explicitly role-aware gradebook endpoints.
     */
    private const AUXILIARY_DOCENTE_ROUTES = [
        'GET docente/courses',
        'GET docente/courses/{id_curso}/salones',
        'GET docente/salones/{idSalon}/detalle',
        'POST docente/salones/{idSalon}/guardar-notas',
        'GET docente/salones/{idSalon}/export/{idCurso}',
        'POST docente/salones/{idSalon}/import',
        'GET docente/qualifications',
        'GET docente/qualifications/cursos',
        'GET docente/qualifications/cursos/{idCurso}/salones',
        'GET docente/qualifications/cursos/{idCurso}/salones/{idSalon}/notas',
    ];

    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login.user')->with('error', 'Debes iniciar sesión.');
        }

        $userRol = strtolower(trim(Auth::user()->rol));
        $roleExpected = strtolower(trim($role));

        if ($roleExpected === 'docente' && $userRol === 'auxiliar') {
            $route = $request->route();
            $routeKey = strtoupper($request->method()) . ' ' . ltrim((string) $route?->uri(), '/');

            if (in_array($routeKey, self::AUXILIARY_DOCENTE_ROUTES, true)) {
                return $next($request);
            }
        }

        // Comparación normal para otros roles
        if ($userRol !== $roleExpected) {
            // Redirigir según el rol real
            if ($userRol === 'administrador') {
                return redirect()->route('admin.pagina_institucional');
            } elseif ($userRol === 'docente') {
                return redirect()->route('docente.pagina_institucional');
            } elseif ($userRol === 'auxiliar') {
                return redirect()->route('auxiliar.dashboard');
            }
            abort(403, 'No tienes permiso.');
        }

        return $next($request);
    }
}
