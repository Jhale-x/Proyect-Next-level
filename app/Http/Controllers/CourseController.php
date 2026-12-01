<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use App\Models\CursoActividad;
use App\Models\Nota;
use App\Models\Alumno;
use App\Models\Course;
use App\Models\Salon;
use App\Models\User;
use App\Models\Nivel;
use App\Models\CursoSalon;
use App\Models\Apoderado;
use App\Models\Facultad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\CourseGradeCalculator;
use App\Services\CourseSalonAssignmentRules;

class CourseController extends Controller
{
    // =====================
    // 👨‍💼 ADMIN
    // =====================
    public function index()
    {
        $cursos = Course::all();
        $salones = Salon::all();
        $users = User::all();
        $niveles = Nivel::all();
        $actividades = Activity::all();

        $salonesPrimaria = Salon::with(['grado', 'seccion', 'nivel'])
            ->whereHas('nivel', function ($q) {
                $q->where('nivel', 'Primaria');
            })
            ->get();

        $salonesSecundaria = Salon::with(['grado', 'seccion', 'nivel'])
            ->whereHas('nivel', function ($q) {
                $q->where('nivel', 'Secundaria');
            })
            ->get();

        $facultadesAcademia =  Salon::with(['facultad', 'nivel'])
            ->whereHas('nivel', function ($q) {
                $q->where('nivel', 'academia');
            })
            ->get();

        if (!request()->boolean('legacy')) {
            $user = Auth::user();
            $courseSalons = DB::table('curso_salon')->get()->groupBy('id_curso')
                ->map(fn ($links) => $links->pluck('id_salon')->map(fn ($id) => (int) $id)->values())
                ->all();
            $pageData = [
                'assets' => [
                    'logo' => asset('images/next-level-logo.png'),
                    'campus' => asset('images/next-level-campus.png'),
                ],
                'user' => [
                    'name' => trim(($user->nombre ?? '') . ' ' . ($user->apellido ?? '')),
                    'role' => $user->rol ?? 'Administrador',
                ],
                'navigation' => [
                    ['label' => 'Inicio', 'url' => route('admin.dashboard'), 'icon' => 'house'],
                    ['label' => 'Página institucional', 'url' => route('admin.pagina_institucional'), 'icon' => 'house'],
                    ['label' => 'Estudiantes', 'url' => route('admin.alumnos.index'), 'icon' => 'people'],
                    ['label' => 'Cursos', 'url' => route('admin.courses'), 'icon' => 'book'],
                    ['label' => 'Docentes', 'url' => route('admin.users.listado'), 'icon' => 'person'],
                    ['label' => 'Usuarios', 'url' => route('admin.users.index'), 'icon' => 'people'],
                    ['label' => 'Actividades', 'url' => route('admin.activity'), 'icon' => 'calendar'],
                    ['label' => 'Calificaciones', 'url' => route('admin.qualifications'), 'icon' => 'chart'],
                    ['label' => 'ETA', 'url' => route('admin.eti'), 'icon' => 'chart'],
                    ['label' => 'Comunicaciones', 'url' => route('admin.messages'), 'icon' => 'mail'],
                    ['label' => 'Calendario', 'url' => route('admin.calendar'), 'icon' => 'calendar'],
                    ['label' => 'Herramientas', 'url' => route('admin.tools'), 'icon' => 'settings'],
                ],
                'links' => [
                    'announcements' => route('admin.pagina_institucional'),
                    'calendar' => route('admin.calendar'),
                    'students' => route('admin.alumnos.index'),
                    'courses' => route('admin.courses'),
                    'logout' => route('logout'),
                ],
                'courses' => $cursos->map(fn ($course) => [
                    'id' => $course->id_curso,
                    'name' => $course->materia,
                ])->values(),
                'courseSalons' => $courseSalons,
                'levels' => $niveles->map(fn ($level) => [
                    'id' => $level->id_nivel,
                    'name' => $level->nivel,
                ])->values(),
                'activities' => $actividades->map(fn ($activity) => [
                    'id' => $activity->id_actividad,
                    'name' => $activity->actividad,
                    'percentage' => $activity->porcentaje,
                ])->values(),
                'salons' => [
                    'primary' => $salonesPrimaria->map(fn ($salon) => [
                        'id' => $salon->id_salon,
                        'label' => trim(($salon->grado?->grado ?? '') . ' ' . ($salon->seccion?->seccion ?? '')),
                    ])->values(),
                    'secondary' => $salonesSecundaria->map(fn ($salon) => [
                        'id' => $salon->id_salon,
                        'label' => trim(($salon->grado?->grado ?? '') . ' ' . ($salon->seccion?->seccion ?? '')),
                    ])->values(),
                    'academy' => $facultadesAcademia->map(fn ($salon) => [
                        'id' => $salon->id_salon,
                        'label' => $salon->facultad?->facultad ?? '',
                    ])->values(),
                ],
                'urls' => [
                    'coursesStore' => route('admin.courses.store'),
                    'levelsStore' => route('admin.niveles.storeMultiple'),
                    'gradesStore' => route('admin.grados.storeMultiple'),
                    'sectionsStore' => route('admin.secciones.storeMultiple'),
                    'facultiesStore' => route('admin.facultades.storeMultiple'),
                    'activitiesStore' => route('admin.activities.store'),
                    'activitiesAssign' => route('admin.activities.asignar'),
                    'salonsAssign' => route('admin.courses.asignarSalones'),
                    'activityUpdateBase' => url('/admin/activities'),
                    'salonsBase' => url('/admin/salones'),
                    'coursesBase' => url('/admin/courses'),
                ],
                'csrfToken' => csrf_token(),
                'flash' => [
                    'success' => session('success'),
                    'warning' => session('warning'),
                    'error' => session('error'),
                    'errors' => session('errors')?->all() ?? [],
                    'importErrors' => session('import_errors', []),
                ],
            ];

            return view('Admin.courses-react', compact('pageData'));
        }

        return view('Admin.courses', compact(
            'cursos',
            'salones',
            'users',
            'niveles',
            'actividades',
            'salonesPrimaria',
            'salonesSecundaria',
            'facultadesAcademia'
        ));
    }

    // =====================
    // 👨‍🏫 DOCENTE (ARREGLADO)
    // =====================
    public function docenteIndex()
    {
        $user = Auth::user();

        $cursos = DB::table('docente_salon as ds')
            ->join('cursos as c', 'c.id_curso', '=', 'ds.id_curso')
            ->where('ds.id_usuario', $user->id_usuario)
            ->groupBy('c.id_curso', 'c.materia', 'c.created_at', 'c.updated_at')
            ->select('c.*')
            ->get();

        return view('Docentes.courses', compact(
            'cursos',
        ));
    }


    // =====================
    // 👨‍🎓 ALUMNO
    // =====================
    public function alumnoIndex()
    {
        $alumno = Auth::guard('alumno')->user();

        $cursos = DB::table('cursos as c')
            ->join('curso_salon as cs', 'cs.id_curso', '=', 'c.id_curso')
            ->where('cs.id_salon', $alumno->id_salon)
            ->select('c.*')
            ->get();

        return view('Alumno.courses', compact(
            'cursos'
        ));
    }

    public function alumnoDashboard()
    {
        $alumno = Auth::guard('alumno')->user();

        $cursos = DB::table('cursos as c')
            ->join('curso_salon as cs', 'cs.id_curso', '=', 'c.id_curso')
            ->where('cs.id_salon', $alumno->id_salon)
            ->select('c.*')
            ->get();

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('alumno', 'dashboard');
            $pageData['links']['courses'] = route('alumno.courses');
            $pageData['studentName'] = trim(($alumno->nombre ?? '') . ' ' . ($alumno->apellido ?? ''));
            $pageData['courses'] = $cursos->map(fn ($course) => [
                'id' => $course->id_curso,
                'name' => $course->materia,
                'teacher' => $course->docente ?? 'No asignado',
            ])->values();

            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Alumno.dashboard', compact('alumno', 'cursos'));
    }

    // =====================
    // 👨‍🎓 APODERADO
    // =====================
    public function apoderadoIndex()
    {
        $apoderado = auth('apoderado')->user();

        $apoderado = Apoderado::with('alumnos')->find($apoderado->id_apoderado);

        $idSalones = $apoderado->alumnos->pluck('id_salon')->unique();

        $cursos = CursoSalon::with('curso')
            ->whereIn('id_salon', $idSalones)
            ->get()
            ->pluck('curso')
            ->unique('id_curso')
            ->values();

        return view('Apoderado.courses', compact('cursos'));
    }



    public function store(Request $request)
    {
        $request->validate([
            'materia' => 'required|string|max:100',
        ]);
        Course::create([
            'materia' => $request->materia,
        ]);
        return redirect()->route('admin.courses')->with('success', 'Curso creado correctamente');
    }

    public function docentes(int $id_curso)
    {
        abort_unless(Course::where('id_curso', $id_curso)->exists(), 404);
        $docentes = DB::table('users')
            ->whereRaw('LOWER(TRIM(rol)) IN (?, ?)', ['docente', 'auxiliar'])
            ->select(
                'id_usuario as id',
                DB::raw("CONCAT(nombre, ' ', apellido) as nombre"),
                'rol'
            )
            ->orderBy('nombre')
            ->get();

        return response()->json($docentes);
    }
    public function salonesPorDocente(int $id_usuario)
    {
        $validated = request()->validate([
            'id_curso' => 'required|integer|exists:cursos,id_curso',
        ]);
        $cursoId = (int) $validated['id_curso'];

        $user = User::findOrFail($id_usuario);
        abort_unless(in_array(mb_strtolower(trim((string) $user->rol)), ['docente', 'auxiliar'], true), 422, 'El usuario no tiene un rol asignable.');

        $salones = DB::table('docente_salon')
            ->join('salones', 'docente_salon.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->leftJoin('grados', 'salones.id_grado', '=', 'grados.id_grado')
            ->leftJoin('secciones', 'salones.id_seccion', '=', 'secciones.id_seccion')
            ->leftJoin('facultades', 'salones.id_facultad', '=', 'facultades.id_facultad')
            ->where('docente_salon.id_usuario', $id_usuario)
            ->where('docente_salon.id_curso', $cursoId)
            ->select(
                'salones.id_salon as id',
                'niveles.nivel',
                'grados.grado',
                'secciones.seccion',
                'facultades.facultad'
            )
            ->get();

        return response()->json($salones);
    }

    public function asignarSalones(Request $request, CourseSalonAssignmentRules $rules)
    {
        $validated = $request->validate([
            'docente_id' => 'required|exists:users,id_usuario',
            'id_curso' => 'required|exists:cursos,id_curso',
            'salones' => 'nullable|array',
            'salones.*' => 'distinct|integer|exists:salones,id_salon',
        ]);

        $docenteId = (int) $validated['docente_id'];
        $cursoId = (int) $validated['id_curso'];
        $salones = $validated['salones'] ?? [];

        $user = User::findOrFail($docenteId);
        $rules->assertAssignableRole((string) $user->rol);

        $courseSalonIds = DB::table('curso_salon')
            ->where('id_curso', $cursoId)
            ->whereIn('id_salon', $salones)->pluck('id_salon');
        $rules->assertSalonsBelongToCourse($salones, $courseSalonIds);

        DB::transaction(function () use ($docenteId, $cursoId, $salones, $rules) {
            // Serialize replacements for the same user; recheck role and links while locked.
            $currentUser = User::where('id_usuario', $docenteId)->lockForUpdate()->firstOrFail();
            $rules->assertAssignableRole((string) $currentUser->rol);
            $currentCourseSalonIds = DB::table('curso_salon')
                ->where('id_curso', $cursoId)
                ->whereIn('id_salon', $salones)
                ->lockForUpdate()->pluck('id_salon');
            $rules->assertSalonsBelongToCourse($salones, $currentCourseSalonIds);

            DB::table('docente_salon')
                ->where('id_usuario', $docenteId)
                ->where('id_curso', $cursoId)
                ->delete();

            foreach (array_unique($salones) as $id_salon) {
                DB::table('docente_salon')->insert([
                    'id_usuario' => $docenteId,
                    'id_salon' => $id_salon,
                    'id_curso' => $cursoId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->back()->with('success', 'Salones asignados correctamente ✅');
    }

    public function detalleSalon(int $idSalon, CourseGradeCalculator $calculator)
    {
        $validated = request()->validate(['id_curso' => 'required|integer|exists:cursos,id_curso']);
        $cursoId = (int) $validated['id_curso'];
        abort_unless(DB::table('curso_salon')->where('id_curso', $cursoId)->where('id_salon', $idSalon)->exists(), 404, 'El curso no está asociado a este salón.');
        $this->authorizeSalonCourse($cursoId, $idSalon);

        $curso = Course::findOrFail($cursoId);
        $alumnos = Alumno::where('id_salon', $idSalon)->orderBy('apellido')->orderBy('nombre')->get();

        $actividades = CursoActividad::with('actividad')
            ->where('id_curso', $cursoId)
            ->get()
            ->map(function ($ca) use ($calculator) {
                return [
                    'id_curso_actividad' => $ca->id_curso_actividad,
                    'fecha_entrega'      => $ca->fecha_entrega,
                    'hora_entrega'       => $ca->hora_entrega,
                    'porcentaje'         => $calculator->effectivePercentage($ca),
                    'actividad'          => $ca->actividad,
                ];
            })
            ->reject(fn ($activity) => $calculator->isCalculatedMarker($activity))
            ->values();

        $notas = Nota::whereIn(
            'id_alumno',
            $alumnos->pluck('id_alumno')
        )
            ->whereIn(
                'id_curso_actividad',
                $actividades->pluck('id_curso_actividad')
            )
            ->get();

        $promedios = $alumnos->mapWithKeys(function ($student) use ($actividades, $notas, $calculator) {
            $studentNotes = $notas->where('id_alumno', $student->id_alumno);
            return [$student->id_alumno => $calculator->calculate($actividades, $studentNotes)];
        });

        return response()->json([
            'id_curso' => $cursoId,
            'id_salon' => $idSalon,
            'alumnos' => $alumnos,
            'actividades' => $actividades,
            'notas' => $notas,
            'promedios' => $promedios,
        ]);
    }

    // =====================
    // 👨‍🎓 DETALLE CURSO ALUMNO
    // =====================
    public function detalleAlumno(int $idCurso, CourseGradeCalculator $calculator)
    {
        $alumno = Auth::guard('alumno')->user();
        abort_unless($alumno && DB::table('curso_salon')->where('id_curso', $idCurso)->where('id_salon', $alumno->id_salon)->exists(), 404);
        $actividades = CursoActividad::with('actividad')->where('id_curso', $idCurso)->orderBy('fecha_entrega')->get()
            ->reject(fn ($activity) => $calculator->isCalculatedMarker($activity))->values();
        $notas = Nota::where('id_alumno', $alumno->id_alumno)->whereIn('id_curso_actividad', $actividades->pluck('id_curso_actividad'))->get();
        $promedio = $calculator->calculate($actividades, $notas);

        return response()->json([
            'actividades' => $actividades->map(fn ($activity) => [
                'id_curso_actividad' => $activity->id_curso_actividad,
                'actividad' => $activity->actividad?->actividad,
                'porcentaje' => $calculator->effectivePercentage($activity),
                'fecha_entrega' => $activity->fecha_entrega,
                'hora_entrega' => $activity->hora_entrega,
                'nota' => $notas->firstWhere('id_curso_actividad', $activity->id_curso_actividad)?->nota,
            ]),
            ...$promedio,
        ]);
    }

    // =====================
    // 👨‍🎓 DETALLE CURSO APODERADO
    // =====================
    public function detalleApoderado(int $idCurso, CourseGradeCalculator $calculator)
    {
        $apoderado = Auth::guard('apoderado')->user();
        $activities = CursoActividad::with('actividad')->where('id_curso', $idCurso)->orderBy('fecha_entrega')->get()
            ->reject(fn ($activity) => $calculator->isCalculatedMarker($activity))->values();
        $students = $apoderado->alumnos()->with('salon')->get();
        $studentResults = $students->filter(fn ($student) => DB::table('curso_salon')->where('id_curso', $idCurso)->where('id_salon', $student->id_salon)->exists())
            ->map(function ($student) use ($idCurso, $activities, $calculator) {
                $notes = Nota::where('id_alumno', $student->id_alumno)->whereIn('id_curso_actividad', $activities->pluck('id_curso_actividad'))->get();
                return [
                    'id_alumno' => $student->id_alumno,
                    'nombre' => $student->nombre,
                    'apellido' => $student->apellido,
                    'actividades' => $activities->map(fn ($activity) => [
                        'id_curso_actividad' => $activity->id_curso_actividad,
                        'actividad' => $activity->actividad?->actividad,
                        'porcentaje' => $calculator->effectivePercentage($activity),
                        'fecha_entrega' => $activity->fecha_entrega,
                        'hora_entrega' => $activity->hora_entrega,
                        'nota' => $notes->firstWhere('id_curso_actividad', $activity->id_curso_actividad)?->nota,
                    ]),
                    ...$calculator->calculate($activities, $notes),
                ];
            })->values();

        return response()->json([
            'alumnos' => $studentResults,
        ]);
    }

    public function salonesPorCursoDocente(int $id_curso)
    {
        $user = Auth::user();

        $salones = DB::table('docente_salon')
            ->join('salones', 'docente_salon.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->leftJoin('grados', 'salones.id_grado', '=', 'grados.id_grado')
            ->leftJoin('secciones', 'salones.id_seccion', '=', 'secciones.id_seccion')
            ->leftJoin('facultades', 'salones.id_facultad', '=', 'facultades.id_facultad')
            ->where('docente_salon.id_usuario', $user->id_usuario)
            ->where('docente_salon.id_curso', $id_curso)
            ->select(
                'salones.id_salon as id',
                'niveles.nivel',
                'grados.grado',
                'secciones.seccion',
                'facultades.facultad'
            )
            ->get();

        return response()->json($salones);
    }

    public function guardarNotasSalon(Request $request, int $idSalon, CourseGradeCalculator $calculator)
    {
        $validated = $request->validate([
            'id_curso' => 'required|integer|exists:cursos,id_curso',
            'notas' => 'required|array|min:1',
            'notas.*.id_alumno' => 'required|exists:alumnos,id_alumno',
            'notas.*.id_curso_actividad' => 'required|exists:curso_actividades,id_curso_actividad',
            'notas.*.nota' => 'nullable|numeric|decimal:0,2|min:0|max:20',
        ]);

        $noteKeys = collect($validated['notas'])->map(fn ($item) => $item['id_alumno'] . ':' . $item['id_curso_actividad']);
        if ($noteKeys->unique()->count() !== $noteKeys->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['notas' => 'La solicitud contiene la misma nota más de una vez.']);
        }

        $cursoId = (int) $validated['id_curso'];
        abort_unless(DB::table('curso_salon')->where('id_curso', $cursoId)->where('id_salon', $idSalon)->exists(), 404, 'El curso no está asociado a este salón.');
        $this->authorizeSalonCourse($cursoId, $idSalon);

        $activityIds = collect($validated['notas'])->pluck('id_curso_actividad')->unique();
        $validActivityIds = DB::table('curso_actividades')->where('id_curso', $cursoId)->whereIn('id_curso_actividad', $activityIds)->pluck('id_curso_actividad')->map(fn ($id) => (int) $id);
        if ($validActivityIds->count() !== $activityIds->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['notas' => 'Todas las actividades deben pertenecer al curso indicado.']);
        }

        $studentIds = collect($validated['notas'])->pluck('id_alumno')->unique();
        $validStudentIds = Alumno::where('id_salon', $idSalon)->whereIn('id_alumno', $studentIds)->pluck('id_alumno')->map(fn ($id) => (int) $id);
        if ($validStudentIds->count() !== $studentIds->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['notas' => 'Todos los alumnos deben pertenecer al salón indicado.']);
        }

        DB::transaction(function () use ($validated, $idSalon, $cursoId) {
            $this->authorizeSalonCourse($cursoId, $idSalon);
            if (!DB::table('curso_salon')->where('id_curso', $cursoId)->where('id_salon', $idSalon)->lockForUpdate()->first()) {
                abort(404, 'El curso dejó de estar asociado a este salón.');
            }
            $activityIds = collect($validated['notas'])->pluck('id_curso_actividad')->unique();
            $studentIds = collect($validated['notas'])->pluck('id_alumno')->unique();
            if (DB::table('curso_actividades')->where('id_curso', $cursoId)->whereIn('id_curso_actividad', $activityIds)->lockForUpdate()->count() !== $activityIds->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['notas' => 'Una actividad dejó de pertenecer al curso.']);
            }
            if (Alumno::where('id_salon', $idSalon)->whereIn('id_alumno', $studentIds)->lockForUpdate()->count() !== $studentIds->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['notas' => 'Un alumno dejó de pertenecer al salón.']);
            }
            foreach ($validated['notas'] as $item) {
                if ($item['nota'] === null || $item['nota'] === '') {
                    Nota::where('id_alumno', $item['id_alumno'])
                        ->where('id_curso_actividad', $item['id_curso_actividad'])
                        ->delete();
                    continue;
                }

                Nota::updateOrCreate(
                    [
                        'id_alumno' => $item['id_alumno'],
                        'id_curso_actividad' => $item['id_curso_actividad'],
                    ],
                    [
                        'nota' => $item['nota'],
                    ]
                );
            }
        });

        $activities = CursoActividad::with('actividad')->where('id_curso', $cursoId)->get()
            ->reject(fn ($activity) => $calculator->isCalculatedMarker($activity))->values();
        $students = Alumno::where('id_salon', $idSalon)->get();
        $allNotes = Nota::whereIn('id_alumno', $students->pluck('id_alumno'))
            ->whereIn('id_curso_actividad', $activities->pluck('id_curso_actividad'))->get();
        $averages = $students->mapWithKeys(fn ($student) => [
            $student->id_alumno => $calculator->calculate($activities, $allNotes->where('id_alumno', $student->id_alumno)),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Notas guardadas correctamente.',
            'promedios' => $averages,
        ]);
    }

    private function authorizeSalonCourse(int $courseId, int $salonId): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        if (mb_strtolower(trim((string) $user->rol)) === 'administrador') {
            return;
        }

        $assigned = DB::table('docente_salon')
            ->where('id_usuario', $user->id_usuario)
            ->where('id_curso', $courseId)
            ->where('id_salon', $salonId)
            ->exists();
        abort_unless($assigned, 403, 'No tienes asignado este curso y salón.');
    }
}
