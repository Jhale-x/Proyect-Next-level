<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\EtaGradebookService;
use App\Services\CourseGradeCalculator;

class EtisController extends Controller
{
    /* =========================
        VISTA PRINCIPAL
    ==========================*/
    public function index(CourseGradeCalculator $calculator)
    {
        $user = Auth::user();

        $role = mb_strtolower(trim((string) ($user->rol ?? '')));
        if ($user && in_array($role, ['administrador', 'docente'], true)) {

            $niveles = DB::table('niveles')->get();
            $grados = DB::table('grados')->get();
            $secciones = DB::table('secciones')->get();
            $facultades = DB::table('facultades')->get();

            $activityQuery = DB::table('curso_actividades as ca')
                ->join('cursos as c', 'ca.id_curso', '=', 'c.id_curso')
                ->join('actividades as a', 'ca.id_actividad', '=', 'a.id_actividad')
                ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta']);
            if ($role === 'docente') {
                $courseIds = DB::table('docente_salon')->where('id_usuario', $user->id_usuario)->pluck('id_curso');
                $activityQuery->whereIn('ca.id_curso', $courseIds);
            }
            $actividades = $activityQuery
                ->select(
                    'ca.id_curso_actividad',
                    'ca.id_curso',
                    'a.id_actividad',
                    'a.actividad',
                    'ca.porcentaje',
                    'a.porcentaje as porcentaje_base'
                )
                ->orderByRaw("
                    CASE 
                        WHEN LOWER(a.actividad) = 'promedio' THEN 999 
                        ELSE a.id_actividad 
                    END
                ")
                ->get();

            $actividades->each(function ($activity) use ($calculator) {
                $activity->porcentaje = $calculator->effectivePercentage($activity);
            });

            $view = $role === 'administrador' ? 'Admin.eti' : 'Docentes.eti';
            if ($role === 'administrador' && !request()->boolean('legacy')) {
                $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-eta');
                $pageData['eta'] = [
                    'activities' => $actividades->map(fn ($activity) => [
                        'activityId' => $activity->id_curso_actividad,
                        'courseId' => $activity->id_curso,
                        'name' => $activity->actividad,
                        'percentage' => $activity->porcentaje,
                    ])->values(),
                    'levels' => $niveles->map(fn ($item) => ['id' => $item->id_nivel, 'name' => $item->nivel])->values(),
                    'sections' => $secciones->map(fn ($item) => ['id' => $item->id_seccion, 'name' => $item->seccion])->values(),
                    'faculties' => $facultades->map(fn ($item) => ['id' => $item->id_facultad, 'name' => $item->facultad])->values(),
                ];
                $pageData['endpoints'] = [
                    'base' => url('/admin/eti'),
                    'export' => url('/admin/eti/exportar'),
                ];
                return view('react.utility-module', ['moduleData' => $pageData]);
            }
            return view($view, compact(
                'niveles',
                'grados',
                'secciones',
                'facultades',
                'actividades'
            ));
        }

        if (Auth::guard('alumno')->check()) {
            return view('Alumno.eti');
        }

        return redirect('/auth/intranet');
    }

    public function etiIndex(CourseGradeCalculator $calculator)
    {
        return $this->index($calculator);
    }

    /* =========================
        GRADOS POR NIVEL
    ==========================*/
    public function getGradosByNivel(int $id_nivel)
    {
        return response()->json(
            DB::table('grados')->where('id_nivel', $id_nivel)->get()
        );
    }

    /* =========================
        OBTENER ALUMNOS
    ==========================*/
    public function getAlumnos(Request $request)
    {
        try {

            $query = DB::table('alumnos as a')
                ->leftJoin('salones as s', 'a.id_salon', '=', 's.id_salon')
                ->select(
                    'a.id_alumno as id',
                    'a.nombre',
                    'a.apellido',
                    'a.dni'
                );

            $user = Auth::user();
            $query->whereExists(function ($scope) use ($user) {
                $scope->selectRaw('1')->from('curso_salon as cs')->join('cursos as c', 'c.id_curso', '=', 'cs.id_curso')
                    ->whereColumn('cs.id_salon', 's.id_salon')->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta']);
                if (!$user || mb_strtolower(trim((string) $user->rol)) !== 'administrador') {
                    $scope->whereExists(function ($assigned) use ($user) {
                        $assigned->selectRaw('1')->from('docente_salon as ds')
                            ->whereColumn('ds.id_salon', 'cs.id_salon')->whereColumn('ds.id_curso', 'cs.id_curso')
                            ->where('ds.id_usuario', $user?->id_usuario);
                    });
                }
            });

            if ($request->colegio) {

                if ($request->nivel) {
                    $query->where('s.id_nivel', $request->nivel);
                }

                if ($request->grado) {
                    $query->where('s.id_grado', $request->grado);
                }

                if ($request->seccion) {
                    $query->where('s.id_seccion', $request->seccion);
                }
            } else {

                if ($request->facultad) {
                    $query->where('s.id_facultad', $request->facultad);
                }
            }

            $alumnos = $query->get();

            return response()->json([
                'success' => true,
                'alumnos' => $alumnos
            ]);
        } catch (\Exception $e) {

            Log::error($e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getNotas(Request $request, EtaGradebookService $gradebook)
    {
        $data = $gradebook->notes();

        return response()->json([
            'success' => true,
            ...$data,
        ]);
    }

    /* =========================
        GUARDAR NOTAS
    ==========================*/
    public function guardarPromedio(Request $request, EtaGradebookService $gradebook)
    {
        $validated = $request->validate([
            'alumno_id' => 'required|integer|exists:alumnos,id_alumno',
            'curso_actividad_id' => 'required|integer|exists:curso_actividades,id_curso_actividad',
            'nota' => 'nullable|numeric|decimal:0,2|min:0|max:20',
        ]);
        $averages = $gradebook->save((int) $validated['alumno_id'], (int) $validated['curso_actividad_id'], $validated['nota'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Nota guardada correctamente',
            'promedios' => $averages,
        ]);
    }

    /* =========================
        PROMEDIO DESDE BD (REAL)
    ==========================*/
    public function getPromedios(Request $request, EtaGradebookService $gradebook)
    {
        $studentIds = DB::table('alumnos as al')
            ->join('curso_salon as cs', 'cs.id_salon', '=', 'al.id_salon')
            ->join('cursos as c', 'c.id_curso', '=', 'cs.id_curso')
            ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->distinct()->pluck('al.id_alumno')->all();

        return response()->json([
            'success' => true,
            'promedios' => $gradebook->averages($studentIds),
        ]);
    }

    /* =========================
        GUARDAR TODAS LAS NOTAS (FRONT)
        (YA NO GUARDA PROMEDIO)
    ==========================*/
    public function guardarMultiplesPromedios(Request $request, EtaGradebookService $gradebook)
    {
        $validated = $request->validate(['notas' => 'required|array|min:1']);
        $promedios = $gradebook->saveMany($validated['notas']);

        return response()->json([
            'success' => true,
            'promedios' => $promedios,
            'message' => 'Las notas se guardaron correctamente.',
        ]);
    }
    public function exportarPromedios(EtaGradebookService $gradebook)
    {
        $studentIds = DB::table('alumnos as al')->join('curso_salon as cs', 'cs.id_salon', '=', 'al.id_salon')
            ->join('cursos as c', 'c.id_curso', '=', 'cs.id_curso')->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->distinct()->pluck('al.id_alumno')->all();
        $averages = $gradebook->averages($studentIds);
        $students = DB::table('alumnos')->whereIn('id_alumno', $studentIds)->get()->keyBy('id_alumno');
        $courses = DB::table('cursos')->whereRaw('LOWER(TRIM(materia)) = ?', ['eta'])->get()->keyBy('id_curso');
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Alumno', 'Curso', 'Promedio', 'Estado']);
        foreach ($averages as $key => $result) {
            [$studentId, $courseId] = array_map('intval', explode('-', $key, 2));
            $student = $students->get($studentId);
            fputcsv($stream, [trim(($student->apellido ?? '') . ' ' . ($student->nombre ?? '')), $courses->get($courseId)->materia ?? 'ETA', $result['promedio'] ?? '', $result['estado_promedio']]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename=promedios_eta.csv');
    }
}
