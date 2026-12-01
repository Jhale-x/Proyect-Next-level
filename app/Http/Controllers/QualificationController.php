<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\CourseGradeCalculator;

class QualificationController extends Controller
{
    public function index()
    {
        if (Auth::guard('alumno')->check()) {
            return view('Alumno.qualifications');
        }

        $user = Auth::user();
        if ($user && mb_strtolower(trim((string) $user->rol)) === 'administrador') {
            if (!request()->boolean('legacy')) {
                $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-qualifications');
                $pageData['endpoints'] = [
                    'courses' => route('admin.qualifications.cursos'),
                    'salonsBase' => url('/admin/qualifications/cursos'),
                ];
                return view('react.utility-module', ['moduleData' => $pageData]);
            }
            return view('Admin.qualifications');
        }

        return view('Docentes.qualifications');
    }

    public function cursos()
    {
        if (Auth::guard('alumno')->check()) {
            $alumno = Auth::guard('alumno')->user();

            $cursos = DB::table('cursos as c')
                ->join('curso_salon as cs', 'cs.id_curso', '=', 'c.id_curso')
                ->where('cs.id_salon', $alumno->id_salon)
                ->select('c.id_curso', 'c.materia')
                ->distinct()
                ->orderBy('c.materia')
                ->get();

            return response()->json($cursos);
        }

        $user = Auth::user();

        if ($user && in_array(mb_strtolower(trim((string) $user->rol)), ['docente', 'auxiliar'], true)) {
            $cursos = DB::table('cursos as c')
                ->join('docente_salon as ds', 'ds.id_curso', '=', 'c.id_curso')
                ->where('ds.id_usuario', $user->id_usuario)
                ->select('c.id_curso', 'c.materia')
                ->distinct()
                ->orderBy('c.materia')
                ->get();

            return response()->json($cursos);
        }

        abort_unless($user && mb_strtolower(trim((string) $user->rol)) === 'administrador', 403);

        $cursos = DB::table('cursos')
            ->select('id_curso', 'materia')
            ->orderBy('materia')
            ->get();

        return response()->json($cursos);
    }

    public function salones($idCurso)
    {
        if (Auth::guard('alumno')->check()) {
            $alumnoId = Auth::guard('alumno')->id();

            $salones = DB::table('alumnos as a')
                ->join('salones as s', 's.id_salon', '=', 'a.id_salon')
                ->join('niveles as n', 'n.id_nivel', '=', 's.id_nivel')
                ->leftJoin('grados as g', 'g.id_grado', '=', 's.id_grado')
                ->leftJoin('secciones as sec', 'sec.id_seccion', '=', 's.id_seccion')
                ->where('a.id_alumno', $alumnoId)
                ->whereExists(function ($query) use ($idCurso) {
                    $query->select(DB::raw(1))
                        ->from('curso_salon as cs')
                        ->whereColumn('cs.id_salon', 'a.id_salon')
                        ->where('cs.id_curso', $idCurso);
                })
                ->select(
                    's.id_salon',
                    DB::raw("CONCAT(n.nivel, ' - ', COALESCE(g.grado, ''), ' ', COALESCE(sec.seccion, '')) as salon")
                )
                ->distinct()
                ->get();

            return response()->json($salones);
        }

        $user = Auth::user();
        abort_unless($user, 403);
        $role = mb_strtolower(trim((string) $user->rol));

        abort_unless(in_array($role, ['administrador', 'docente', 'auxiliar'], true), 403);
        $salones = DB::table('curso_salon as cs')
            ->join('salones as s', 's.id_salon', '=', 'cs.id_salon')
            ->join('niveles as n', 'n.id_nivel', '=', 's.id_nivel')
            ->leftJoin('grados as g', 'g.id_grado', '=', 's.id_grado')
            ->leftJoin('secciones as sec', 'sec.id_seccion', '=', 's.id_seccion')
            ->when($role !== 'administrador', function ($query) use ($user) {
                $query->join('docente_salon as ds', function ($join) use ($user) {
                    $join->on('ds.id_curso', '=', 'cs.id_curso')
                        ->on('ds.id_salon', '=', 'cs.id_salon')
                        ->where('ds.id_usuario', '=', $user->id_usuario);
                });
            })
            ->where('cs.id_curso', $idCurso)
            ->select(
                's.id_salon',
                DB::raw("CONCAT(n.nivel, ' - ', COALESCE(g.grado, ''), ' ', COALESCE(sec.seccion, '')) as salon")
            )
            ->distinct()
            ->orderBy('salon')
            ->get();

        return response()->json($salones);
    }

    public function notas($idCurso, $idSalon, CourseGradeCalculator $calculator)
    {
        abort_unless(DB::table('curso_salon')->where('id_curso', $idCurso)->where('id_salon', $idSalon)->exists(), 404, 'El curso no está asociado a este salón.');
        if (Auth::guard('alumno')->check()) {
            abort_unless((int) Auth::guard('alumno')->user()->id_salon === (int) $idSalon, 403);
        } else {
            $user = Auth::user();
            if (!$user || mb_strtolower(trim((string) $user->rol)) !== 'administrador') {
                abort_unless($user && DB::table('docente_salon')->where('id_usuario', $user->id_usuario)
                    ->where('id_curso', $idCurso)->where('id_salon', $idSalon)->exists(), 403);
            }
        }
        $alumnos = DB::table('alumnos')
            ->where('id_salon', $idSalon)
            ->select('id_alumno', 'nombre', 'apellido')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();

        if (Auth::guard('alumno')->check()) {
            $alumnoId = Auth::guard('alumno')->id();

            $alumnos = $alumnos->where('id_alumno', $alumnoId)->values();
        }

        $actividades = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->where('ca.id_curso', $idCurso)
            ->select(
                'ca.id_curso_actividad',
                'a.actividad as titulo',
                'ca.porcentaje',
                'a.porcentaje as porcentaje_base'
            )
            ->orderBy('ca.id_curso_actividad')
            ->get()
            ->reject(fn ($activity) => $calculator->isCalculatedMarker(['actividad' => $activity->titulo]))
            ->map(function ($activity) use ($calculator) {
                $activity->porcentaje = $calculator->effectivePercentage($activity);
                return $activity;
            })
            ->values();

        $notas = DB::table('notas')
            ->whereIn('id_alumno', $alumnos->pluck('id_alumno'))
            ->whereIn('id_curso_actividad', $actividades->pluck('id_curso_actividad'))
            ->select('id_alumno', 'id_curso_actividad', 'nota')
            ->get();

        $promedios = $alumnos->mapWithKeys(fn ($alumno) => [
            $alumno->id_alumno => $calculator->calculate(
                $actividades,
                $notas->where('id_alumno', $alumno->id_alumno)->map(fn ($note) => (array) $note)
            ),
        ]);

        return response()->json([
            'alumnos' => $alumnos,
            'actividades' => $actividades,
            'notas' => $notas,
            'promedios' => $promedios,
        ]);
    }
}
