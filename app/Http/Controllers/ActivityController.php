<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\CourseGradeCalculator;
use App\Services\PercentageDistributionService;
use App\Support\VisualMigrationPayload;

class ActivityController extends Controller
{
    public function index(CourseGradeCalculator $calculator)
    {
        $qb = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
            ->leftJoin('curso_salon as cs', 'cs.id_curso', '=', 'c.id_curso')
            ->leftJoin('salones as s', 's.id_salon', '=', 'cs.id_salon')
            ->leftJoin('alumnos as al', 'al.id_salon', '=', 's.id_salon')
            ->leftJoin('niveles as n', 'n.id_nivel', '=', 's.id_nivel')
            ->leftJoin('grados as g', 'g.id_grado', '=', 's.id_grado')
            ->leftJoin('secciones as sec', 'sec.id_seccion', '=', 's.id_seccion')
            ->select(
                'a.id_actividad',
                'a.actividad',
                'a.descripcion',
                'ca.id_curso',
                'ca.fecha_entrega',
                'ca.hora_entrega',
                'ca.porcentaje',
                'a.porcentaje as porcentaje_base',
                'c.materia',
                's.id_salon',
                DB::raw("COALESCE(CONCAT(n.nivel, ' - ', g.grado, ' ', sec.seccion), 'Sin salon asignado') as salon_nombre")
            )
            ->orderBy('c.materia')
            ->orderBy('ca.fecha_entrega', 'desc');

        // APODERADO
        if (Auth::guard('apoderado')->check()) {

            $apoderado = Auth::guard('apoderado')->user();

            $alumnosIds = $apoderado->alumnos->pluck('id_alumno');

            $qb->whereIn('al.id_alumno', $alumnosIds);

            $activities = $qb->get()->map(function ($activity) use ($calculator) {
                $activity->porcentaje = $calculator->effectivePercentage($activity);
                return $activity;
            });
            $activitiesBySalon = collect($activities)->groupBy('salon_nombre');

            if (request()->boolean('legacy')) {
                return view('Apoderado.activity', compact('activities', 'activitiesBySalon'));
            }

            return view('react.utility-module', [
                'moduleData' => $this->activityPageData('apoderado', $activities),
            ]);
        }

        // ALUMNO
        if (Auth::guard('alumno')->check()) {
            $alumno = Auth::guard('alumno')->user();

            if ($alumno && $alumno->id_salon) {
                $qb->where('s.id_salon', $alumno->id_salon);
            }

            $activities = $qb->get()->map(function ($activity) use ($calculator) {
                $activity->porcentaje = $calculator->effectivePercentage($activity);
                return $activity;
            });
            $actividades = $activities;
            $activitiesBySalon = collect($activities)->groupBy('salon_nombre');

            if (request()->boolean('legacy')) {
                return view('Alumno.activity', compact('activities', 'actividades', 'activitiesBySalon'));
            }

            return view('react.utility-module', [
                'moduleData' => $this->activityPageData('alumno', $activities),
            ]);
        }

        // ADMIN
        if (Auth::check() && mb_strtolower(trim((string) Auth::user()->rol)) === 'administrador') {

            $activities = $qb->get()->map(function ($activity) use ($calculator) {
                $activity->porcentaje = $calculator->effectivePercentage($activity);
                return $activity;
            });
            $actividades = $activities;
            $activitiesBySalon = collect($activities)->groupBy('salon_nombre');

            if (request()->boolean('legacy')) {
                return view('Admin.activity', compact('activities', 'actividades', 'activitiesBySalon'));
            }

            return view('react.utility-module', [
                'moduleData' => $this->activityPageData('admin', $activities),
            ]);
        }

        // DOCENTE
        if (Auth::check() && in_array(mb_strtolower(trim((string) Auth::user()->rol)), ['docente', 'auxiliar'], true)) {

            $docente = Auth::user();

            $cursosDocente = DB::table('docente_salon')
                ->where('id_usuario', $docente->id_usuario)
                ->pluck('id_curso');

            $activities = $qb
                ->whereIn('ca.id_curso', $cursosDocente)
                ->get()->map(function ($activity) use ($calculator) {
                    $activity->porcentaje = $calculator->effectivePercentage($activity);
                    return $activity;
                });

            $activitiesBySalon = collect($activities)->groupBy('salon_nombre');

            $role = mb_strtolower(trim((string) $docente->rol));
            if ($role !== 'auxiliar' && request()->boolean('legacy')) {
                return view('Docentes.activity', compact('activities', 'activitiesBySalon'));
            }

            return view('react.utility-module', [
                'moduleData' => $this->activityPageData($role, $activities),
            ]);
        }

        abort(403);
    }

    public function porCurso(CourseGradeCalculator $calculator)
    {
        return $this->index($calculator);
    }

    private function activityPageData(string $role, $activities): array
    {
        $data = VisualMigrationPayload::build($role, 'activity');
        $data['pageTitle'] = in_array($role, ['docente', 'auxiliar'], true) ? 'Actividad Académica' : 'Actividad Reciente';
        $data['emptyMessage'] = $role === 'alumno' ? 'Tus actividades aparecerán aquí.' : 'Las actividades aparecerán aquí.';
        $data['showSalon'] = in_array($role, ['admin', 'docente', 'auxiliar'], true);
        $data['showViewButton'] = $role === 'admin';
        $data['activities'] = $activities->map(fn ($activity) => [
            'title' => $activity->actividad ?? '',
            'description' => $activity->descripcion,
            'date' => \Carbon\Carbon::parse($activity->fecha_entrega)->toDateString(),
            'time' => $activity->hora_entrega,
            'course' => $activity->materia,
            'salon' => $activity->salon_nombre ?? 'Sin salón asignado',
        ])->values();

        return $data;
    }

    public function store(Request $request, CourseGradeCalculator $calculator, PercentageDistributionService $distribution)
    {
        $validated = $request->validate([
            'actividad' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'id_curso' => 'required|exists:cursos,id_curso',
            'porcentaje' => 'nullable|integer|min:0|max:100',
            'fecha_entrega' => 'required|date',
            'hora_entrega' => 'nullable|date_format:H:i',
        ]);

        $activityName = trim($validated['actividad']);
        if (mb_strtolower($activityName) === 'promedio') {
            throw \Illuminate\Validation\ValidationException::withMessages(['actividad' => 'El marcador promedio es calculado y no se registra como actividad calificable.']);
        }
        $this->authorizeCourse((int) $validated['id_curso']);

        $alreadyExistsInCourse = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->where('ca.id_curso', $validated['id_curso'])
            ->whereRaw('LOWER(TRIM(a.actividad)) = ?', [mb_strtolower($activityName)])
            ->exists();
        if ($alreadyExistsInCourse) {
            return back()->withInput()->withErrors(['actividad' => 'Esta actividad ya está registrada en este curso.']);
        }

        DB::transaction(function () use ($validated, $activityName, $calculator, $distribution) {
            $existing = DB::table('curso_actividades as ca')
                ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                ->where('ca.id_curso', $validated['id_curso'])
                ->select('ca.id_curso_actividad', 'ca.porcentaje', 'a.porcentaje as porcentaje_base', 'a.actividad')
                ->lockForUpdate()->get();

            $activity = Activity::create([
                'actividad' => $activityName,
                'descripcion' => $validated['descripcion'] ?? null,
                'porcentaje' => $validated['porcentaje'] ?? 0,
            ]);
            $newId = DB::table('curso_actividades')->insertGetId([
                'id_curso' => $validated['id_curso'],
                'id_actividad' => $activity->id_actividad,
                'fecha_entrega' => $validated['fecha_entrega'],
                'hora_entrega' => $validated['hora_entrega'] ?? null,
                'porcentaje' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $others = $existing->reject(fn ($item) => $calculator->isCalculatedMarker($item));
            if ($others->isEmpty()) {
                $weights = [$newId => 100];
            } elseif (!is_null($validated['porcentaje'] ?? null)) {
                $fixed = (int) $validated['porcentaje'];
                $base = $others->mapWithKeys(fn ($item) => [$item->id_curso_actividad => (int) ($calculator->effectivePercentage($item) ?? 0)])->all();
                $weights = [$newId => $fixed] + $distribution->distribute(100 - $fixed, $base);
            } else {
                $base = $others->mapWithKeys(fn ($item) => [$item->id_curso_actividad => (int) ($calculator->effectivePercentage($item) ?? 0)])->all();
                $weights = $distribution->distribute(100, array_fill_keys([$newId, ...array_keys($base)], 1));
            }

            foreach ($weights as $id => $weight) {
                DB::table('curso_actividades')->where('id_curso_actividad', $id)->update(['porcentaje' => $weight, 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Actividad registrada correctamente.');
    }

    public function asignar(Request $request, CourseGradeCalculator $calculator, PercentageDistributionService $distribution)
    {
        $request->validate([
            'id_curso' => 'required|exists:cursos,id_curso',
            'id_actividad' => 'required|exists:actividades,id_actividad',
            'fecha_entrega' => 'required|date',
            'hora_entrega' => 'nullable|date_format:H:i',
        ]);
        $this->authorizeCourse((int) $request->id_curso);

        $alreadyAssigned = DB::table('curso_actividades')
            ->where('id_curso', $request->id_curso)
            ->where('id_actividad', $request->id_actividad)
            ->exists();

        if ($alreadyAssigned) {
            return back()
                ->withInput()
                ->withErrors(['id_actividad' => 'Esta actividad ya fue asignada a este curso.']);
        }

        $actividad = Activity::findOrFail($request->id_actividad);
        if ($calculator->isCalculatedMarker($actividad)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['id_actividad' => 'El marcador promedio no se asigna como actividad calificable.']);
        }

        DB::transaction(function () use ($request, $actividad, $calculator, $distribution) {
            $existing = DB::table('curso_actividades as ca')
                ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                ->where('ca.id_curso', $request->id_curso)
                ->select('ca.id_curso_actividad', 'ca.porcentaje', 'a.porcentaje as porcentaje_base', 'a.actividad')
                ->lockForUpdate()->get()
                ->reject(fn ($item) => $calculator->isCalculatedMarker($item));
            $newId = DB::table('curso_actividades')->insertGetId([
                'id_curso' => $request->id_curso,
                'id_actividad' => $actividad->id_actividad,
                'porcentaje' => 0,
                'fecha_entrega' => $request->fecha_entrega,
                'hora_entrega' => $request->hora_entrega,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $weights = $existing->mapWithKeys(fn ($item) => [$item->id_curso_actividad => (int) ($calculator->effectivePercentage($item) ?? 0)])->all();
                $weights[$newId] = (int) ($calculator->effectivePercentage(['porcentaje' => null, 'porcentaje_base' => $actividad->porcentaje]) ?? 0);
            $weights = $distribution->distribute(100, $weights);
            foreach ($weights as $id => $weight) {
                DB::table('curso_actividades')->where('id_curso_actividad', $id)->update(['porcentaje' => $weight, 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Actividad asignada correctamente 🔥');
    }

    public function updateFecha(Request $request, int $id, CourseGradeCalculator $calculator, PercentageDistributionService $distribution)
    {
        $request->validate([
            'fecha_entrega' => 'required|date',
            'hora_entrega'  => 'nullable|date_format:H:i',
            'porcentaje'    => 'nullable|integer|min:0|max:100',
        ]);

        $updateData = [
            'fecha_entrega' => $request->fecha_entrega,
            'hora_entrega'  => $request->hora_entrega,
            'updated_at'    => now(),
        ];

        $actividadActual = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->where('ca.id_curso_actividad', $id)
            ->select('ca.*', 'a.actividad as nombre_actividad')
            ->first();

        if (!$actividadActual) {
            return response()->json(['ok' => false, 'message' => 'Actividad no encontrada.'], 404);
        }
        $this->authorizeCourse((int) $actividadActual->id_curso);

        if ($calculator->isCalculatedMarker(['actividad' => $actividadActual->nombre_actividad])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['porcentaje' => 'El marcador promedio no tiene porcentaje editable.']);
        }

        DB::transaction(function () use ($id, $updateData, $actividadActual, $request, $calculator, $distribution) {
            $activities = DB::table('curso_actividades as ca')
                ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                ->where('ca.id_curso', $actividadActual->id_curso)
                ->select('ca.id_curso_actividad', 'ca.porcentaje', 'a.porcentaje as porcentaje_base', 'a.actividad')
                ->lockForUpdate()->get()
                ->reject(fn ($item) => $calculator->isCalculatedMarker($item));

            $selected = $activities->firstWhere('id_curso_actividad', $id);
            if (!$selected) {
                throw \Illuminate\Validation\ValidationException::withMessages(['actividad' => 'La actividad dejÃ³ de pertenecer al curso.']);
            }

            DB::table('curso_actividades')->where('id_curso_actividad', $id)->update($updateData);

            if ($request->filled('porcentaje')) {
                $fixed = (int) $request->input('porcentaje');
                $others = $activities->reject(fn ($item) => (int) $item->id_curso_actividad === $id);
                if ($others->isEmpty()) {
                    $weights = [$id => 100];
                } else {
                    $base = $others->mapWithKeys(fn ($item) => [$item->id_curso_actividad => (int) ($calculator->effectivePercentage($item) ?? 0)])->all();
                    $weights = [$id => $fixed] + $distribution->distribute(100 - $fixed, $base);
                }
            } else {
                $weights = [];
            }

            foreach ($weights as $activityId => $weight) {
                DB::table('curso_actividades')->where('id_curso_actividad', $activityId)->update(['porcentaje' => $weight, 'updated_at' => now()]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Fecha, hora y porcentajes actualizados correctamente.']);
    }

    private function authorizeCourse(int $courseId): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }
        $role = mb_strtolower(trim((string) $user->rol));
        if ($role === 'administrador') {
            return;
        }
        abort_unless($role === 'docente' && DB::table('docente_salon')
            ->where('id_usuario', $user->id_usuario)->where('id_curso', $courseId)->exists(), 403,
            'No tienes asignado este curso.');
    }
}
