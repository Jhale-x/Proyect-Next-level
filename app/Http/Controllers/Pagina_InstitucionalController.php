<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anuncio;
use App\Models\Alumno;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\CourseGradeCalculator;
use App\Models\CursoActividad;
use App\Models\Nota;
use App\Support\VisualMigrationPayload;

class Pagina_InstitucionalController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            $rol = strtolower(Auth::user()->rol);
            if ($rol === 'docente') {
                return redirect()->route('docente.pagina_institucional');
            } elseif ($rol === 'administrador') {
                return redirect()->route('admin.pagina_institucional');
            } elseif ($rol === 'auxiliar') {
                return redirect()->route('auxiliar.pagina_institucional');
            }
        }

        if (Auth::guard('alumno')->check()) {
            return redirect()->route('alumno.pagina_institucional');
        }

        $anuncios = $this->anunciosPublicadosQuery()
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        if (request()->boolean('legacy')) {
            return view('pagina_institucional', compact('anuncios'));
        }

        $publicPageData = [
            'title' => 'Página Institucional',
            'description' => 'Noticias y comunicados oficiales de Next Level.',
            'logoUrl' => asset('images/next-level-logo.png'),
            'pageUrl' => route('pagina_institucional'),
            'intranetUrl' => route('portal'),
            'announcements' => $anuncios->map(function ($anuncio) {
                return [
                    'id' => $anuncio->id,
                    'title' => $anuncio->titulo,
                    'description' => $anuncio->descripcion,
                    'status' => ucfirst($anuncio->estado),
                    'statusKey' => $anuncio->estado,
                    'publishedAt' => $anuncio->fecha_publicacion?->format('d/m/Y'),
                    'imageUrl' => $anuncio->imagen ? asset('storage/' . $anuncio->imagen) : null,
                ];
            })->values(),
        ];

        return view('pagina_institucional-react', compact('publicPageData'));
    }

    public function docenteIndex()
    {
        $anuncios = $this->anunciosPublicadosQuery()
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        if (request()->boolean('legacy')) {
            return view('Docentes.pagina_institucional', compact('anuncios'));
        }

        return view('react.utility-module', [
            'moduleData' => $this->announcementPageData(
                'docente',
                $anuncios,
                'Comunicados y anuncios oficiales para docentes.',
                'Los anuncios publicados por administración aparecerán aquí.'
            ),
        ]);
    }

    public function docenteDashboard()
    {
        $user = Auth::user();

        $cursoIds = DB::table('docente_salon')
            ->where('id_usuario', $user->id_usuario)
            ->distinct()
            ->pluck('id_curso');

        $cursosAsignados = Course::whereIn('id_curso', $cursoIds)->get();
        $cantidadCursos = $cursosAsignados->count();

        $cantidadSalones = DB::table('docente_salon')
            ->where('id_usuario', $user->id_usuario)
            ->distinct()
            ->count('id_salon');

        $cantidadAlumnos = DB::table('alumnos')
            ->join('docente_salon', 'alumnos.id_salon', '=', 'docente_salon.id_salon')
            ->where('docente_salon.id_usuario', $user->id_usuario)
            ->distinct()
            ->count('alumnos.id_alumno');

        $cantidadActividades = DB::table('curso_actividades')
            ->whereIn('id_curso', $cursoIds)
            ->count();

        $cantidadMensajes = DB::table('messages')
            ->where(function ($query) use ($user) {
                $query->where('id_emisor_usuario', $user->id_usuario)
                    ->orWhere('id_receptor_usuario', $user->id_usuario);
            })
            ->count();

        $ultimasActividades = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'ca.id_actividad', '=', 'a.id_actividad')
            ->join('cursos as c', 'ca.id_curso', '=', 'c.id_curso')
            ->whereIn('ca.id_curso', $cursoIds)
            ->select('a.actividad', 'c.materia', 'ca.fecha_entrega', 'ca.created_at')
            ->orderBy('ca.created_at', 'desc')
            ->limit(5)
            ->get();

        if (!request()->boolean('legacy')) {
            $pageData = VisualMigrationPayload::build('docente', 'dashboard');
            $pageData['links']['courses'] = route('docente.courses');
            $pageData['links']['courses'] = route('docente.courses');
            $pageData['links']['qualifications'] = route('docente.qualifications');
            $pageData['links']['activity'] = route('docente.activity');
            $pageData['metrics'] = [
                ['label' => 'Cursos asignados', 'value' => $cantidadCursos],
                ['label' => 'Salones', 'value' => $cantidadSalones],
                ['label' => 'Alumnos', 'value' => $cantidadAlumnos],
                ['label' => 'Actividades', 'value' => $cantidadActividades],
            ];
            $pageData['recentActivities'] = $ultimasActividades->map(fn ($activity) => [
                'name' => $activity->actividad,
                'course' => $activity->materia,
                'date' => $activity->fecha_entrega ? \Carbon\Carbon::parse($activity->fecha_entrega)->format('d/m') : '-',
            ])->values();
            $pageData['courses'] = $cursosAsignados->map(fn ($course) => [
                'id' => $course->id_curso,
                'name' => $course->materia,
            ])->values();

            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Docentes.dashboard', compact(
            'cantidadCursos',
            'cantidadSalones',
            'cantidadAlumnos',
            'cantidadActividades',
            'cantidadMensajes',
            'ultimasActividades',
            'cursosAsignados'
        ));
    }

    public function adminIndex()
    {
        // 📊 Usuarios del sistema
        $totalUsuariosSistema = User::count();
        $totalAlumnos = Alumno::count();
        $totalUsuarios = $totalUsuariosSistema + $totalAlumnos;

        $admins = User::where('rol', 'administrador')->count();
        $docentes = User::where('rol', 'docente')->count();
        $auxiliares = User::where('rol', 'auxiliar')->count();

        $usuariosRecientes = User::orderBy('created_at', 'desc')->take(5)->get();

        // 🎓 ALUMNOS POR TIPO (según tu BD real)
        $alumnos = $totalAlumnos;

        $academia = DB::table('alumnos')
            ->join('salones', 'alumnos.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->whereRaw('LOWER(niveles.nivel) LIKE ?', ['%academia%'])
            ->count();

        $colegio = DB::table('alumnos')
            ->join('salones', 'alumnos.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->whereIn(DB::raw('LOWER(niveles.nivel)'), ['inicial', 'primaria', 'secundaria'])
            ->count();

        // 📰 Anuncios
        $recientes = Anuncio::with('user')
            ->orderBy('fecha_publicacion', 'desc')
            ->take(3)
            ->get();

        $historial = Anuncio::with('user')
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        $legacyData = [
            'totalUsuarios' => $totalUsuarios,
            'admins' => $admins,
            'docentes' => $docentes,
            'auxiliares' => $auxiliares,
            'alumnos' => $alumnos,       // 🔥 IMPORTANTE (antes no estaba)
            'academia' => $academia,
            'colegio' => $colegio,
            'usuariosRecientes' => $usuariosRecientes,
            'recientes' => $recientes,
            'historial' => $historial,
        ];

        if (request()->boolean('legacy')) {
            return view('Admin.pagina_institucional', $legacyData);
        }

        $announcementPayload = function ($anuncio) {
            return [
                'id' => $anuncio->id,
                'title' => $anuncio->titulo,
                'description' => $anuncio->descripcion,
                'status' => $anuncio->estado,
                'publishedAt' => $anuncio->fecha_publicacion?->format('d/m/Y'),
                'user' => $anuncio->user->nombre ?? '-',
                'imageUrl' => $anuncio->imagen ? asset('storage/' . $anuncio->imagen) : null,
                'updateUrl' => route('admin.pagina_institucional.update', $anuncio->id),
                'deleteUrl' => route('admin.pagina_institucional.destroy', $anuncio->id),
            ];
        };

        $errorBag = session('errors');
        $institutionalData = [
            'user' => [
                'name' => trim(Auth::user()->nombre . ' ' . Auth::user()->apellido),
                'role' => Auth::user()->rol,
            ],
            'assets' => [
                'logo' => asset('images/next-level-logo.png'),
                'campus' => asset('images/next-level-campus.png'),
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
                'logout' => route('logout'),
                'messages' => route('admin.messages'),
                'store' => route('admin.pagina_institucional.store'),
            ],
            'searchPlaceholder' => 'Buscar páginas, anuncios, contenidos...',
            'recent' => $recientes->map($announcementPayload)->values(),
            'history' => $historial->map($announcementPayload)->values(),
            'success' => session('success'),
            'errors' => $errorBag ? $errorBag->getBag('default')->messages() : [],
            'old' => [
                'title' => old('titulo', ''),
                'description' => old('descripcion', ''),
                'status' => old('estado', 'activo'),
            ],
        ];

        return view('Admin.pagina-institucional-react', compact('institutionalData'));
    }

    public function adminDashboard(CourseGradeCalculator $calculator)
    {
        $totalUsuariosSistema = User::count();
        $totalAlumnos = Alumno::count();
        $totalUsuarios = $totalUsuariosSistema + $totalAlumnos;

        $admins = User::where('rol', 'administrador')->count();
        $docentes = User::where('rol', 'docente')->count();
        $auxiliares = User::where('rol', 'auxiliar')->count();

        $usuariosRecientes = User::orderBy('created_at', 'desc')->take(5)->get();

        $academia = DB::table('alumnos')
            ->join('salones', 'alumnos.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->whereRaw('LOWER(niveles.nivel) LIKE ?', ['%academia%'])
            ->count();

        $colegio = DB::table('alumnos')
            ->join('salones', 'alumnos.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->whereIn(DB::raw('LOWER(niveles.nivel)'), ['inicial', 'primaria', 'secundaria'])
            ->count();

        $cursosCount = DB::table('cursos')->count();

        $cursosActivosCount = DB::table('cursos as c')
            ->join('curso_salon as cs', 'c.id_curso', '=', 'cs.id_curso')
            ->distinct('c.id_curso')
            ->count('c.id_curso');

        $mensajesCount = DB::table('messages')->count();

        $recentUsersCount = User::where('created_at', '>=', now()->subDays(30))->count()
            + Alumno::where('created_at', '>=', now()->subDays(30))->count();

        $activeUsersPercent = $totalUsuarios > 0
            ? round(($recentUsersCount * 100) / $totalUsuarios)
            : 0;

        $actividadReciente = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'ca.id_actividad', '=', 'a.id_actividad')
            ->join('cursos as c', 'ca.id_curso', '=', 'c.id_curso')
            ->select(
                'a.actividad as titulo',
                'a.descripcion',
                'c.materia as curso',
                'ca.fecha_entrega',
                'ca.created_at'
            )
            ->orderBy('ca.created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(function ($item) {
                return [
                    'titulo' => $item->titulo,
                    'descripcion' => $item->descripcion ?: "Curso: {$item->curso}",
                    'curso' => $item->curso,
                    'fecha_entrega' => $item->fecha_entrega,
                    'creado' => \Carbon\Carbon::parse($item->created_at)->diffForHumans(),
                ];
            });

        if (request()->boolean('legacy')) {
            return view('Admin.dashboard', [
                'totalUsuarios' => $totalUsuarios,
                'admins' => $admins,
                'docentes' => $docentes,
                'auxiliares' => $auxiliares,
                'alumnos' => $totalAlumnos,
                'academia' => $academia,
                'colegio' => $colegio,
                'usuariosRecientes' => $usuariosRecientes,
                'cursos' => $cursosCount,
                'cursosActivos' => $cursosActivosCount,
                'mensajes' => $mensajesCount,
                'usuariosActivosPercent' => $activeUsersPercent,
                'actividadReciente' => $actividadReciente,
            ]);
        }

        $now = now();
        $rendimientoAcademico = $this->currentCoursePerformance($calculator);

        $distribucionAlumnos = DB::table('alumnos')
            ->join('salones', 'alumnos.id_salon', '=', 'salones.id_salon')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->select('niveles.nivel as nombre', DB::raw('COUNT(DISTINCT alumnos.id_alumno) as cantidad'))
            ->groupBy('niveles.id_nivel', 'niveles.nivel')
            ->orderBy('niveles.nivel')
            ->get();

        $proximasActividades = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'ca.id_actividad', '=', 'a.id_actividad')
            ->join('cursos as c', 'ca.id_curso', '=', 'c.id_curso')
            ->whereBetween('ca.fecha_entrega', [$now->toDateString(), $now->copy()->addDays(30)->toDateString()])
            ->select('a.actividad as titulo', 'c.materia as curso', 'ca.fecha_entrega', 'ca.hora_entrega')
            ->orderBy('ca.fecha_entrega')
            ->orderBy('ca.hora_entrega')
            ->limit(5)
            ->get();

        $anunciosRecientes = Anuncio::query()
            ->where('estado', 'activo')
            ->where('fecha_publicacion', '<=', $now)
            ->orderByDesc('fecha_publicacion')
            ->limit(3)
            ->get(['id', 'titulo', 'descripcion', 'fecha_publicacion']);

        $diasConActividad = DB::table('curso_actividades')
            ->whereBetween('fecha_entrega', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->select('fecha_entrega')
            ->distinct()
            ->pluck('fecha_entrega')
            ->map(fn ($date) => (int) \Carbon\Carbon::parse($date)->format('j'))
            ->values();

        $dashboardData = [
            'assets' => [
                'logo' => asset('images/next-level-logo.png'),
                'campus' => asset('images/next-level-campus.png'),
            ],
            'user' => [
                'name' => trim(Auth::user()->nombre . ' ' . Auth::user()->apellido),
                'role' => Auth::user()->rol,
            ],
            'stats' => [
                ['label' => 'Estudiantes', 'value' => $totalAlumnos, 'detail' => 'Academia ' . $academia . ' · Colegio ' . $colegio, 'tone' => 'red'],
                ['label' => 'Cursos', 'value' => $cursosCount, 'detail' => $cursosActivosCount . ' con salones asignados', 'tone' => 'blue'],
                ['label' => 'Docentes', 'value' => $docentes, 'detail' => 'Personal registrado', 'tone' => 'red'],
                ['label' => 'Actividades', 'value' => DB::table('curso_actividades')->count(), 'detail' => 'Actividades asignadas a cursos', 'tone' => 'blue'],
            ],
            'rendimiento' => $rendimientoAcademico,
            'distribucion' => $distribucionAlumnos,
            'anuncios' => $anunciosRecientes,
            'proximasActividades' => $proximasActividades,
            'diasConActividad' => $diasConActividad,
            'mesCalendario' => ucfirst($now->locale('es')->translatedFormat('F Y')),
            'quickLinks' => [
                ['label' => 'Gestionar estudiantes', 'url' => route('admin.alumnos.index'), 'tone' => 'blue'],
                ['label' => 'Registrar calificaciones', 'url' => route('admin.qualifications'), 'tone' => 'red'],
                ['label' => 'Crear actividad', 'url' => route('admin.activity'), 'tone' => 'light'],
                ['label' => 'Abrir ETA', 'url' => route('admin.eti'), 'tone' => 'light'],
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
        ];

        return view('Admin.dashboard-react', [
            'totalUsuarios' => $totalUsuarios,
            'admins' => $admins,
            'docentes' => $docentes,
            'auxiliares' => $auxiliares,
            'alumnos' => $totalAlumnos,
            'academia' => $academia,
            'colegio' => $colegio,
            'usuariosRecientes' => $usuariosRecientes,
            'cursos' => $cursosCount,
            'cursosActivos' => $cursosActivosCount,
            'mensajes' => $mensajesCount,
            'usuariosActivosPercent' => $activeUsersPercent,
            'actividadReciente' => $actividadReciente,
            'dashboardData' => $dashboardData,
        ]);
    }

    private function currentCoursePerformance(CourseGradeCalculator $calculator)
    {
        $courses = DB::table('cursos')->select('id_curso', 'materia')->orderBy('materia')->get();
        if ($courses->isEmpty()) {
            return collect();
        }

        $courseIds = $courses->pluck('id_curso');
        $activities = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->whereIn('ca.id_curso', $courseIds)
            ->select('ca.id_curso', 'ca.id_curso_actividad', 'ca.porcentaje', 'a.porcentaje as porcentaje_base', 'a.actividad as nombre')
            ->orderBy('ca.id_curso_actividad')->get()->groupBy('id_curso');
        $enrollment = DB::table('curso_salon as cs')
            ->join('alumnos as al', 'al.id_salon', '=', 'cs.id_salon')
            ->whereIn('cs.id_curso', $courseIds)
            ->select('cs.id_curso', 'al.id_alumno')->distinct()->get()->groupBy('id_curso');
        $activityIds = $activities->flatten(1)->pluck('id_curso_actividad');
        $studentIds = $enrollment->flatten(1)->pluck('id_alumno')->unique();
        $notes = Nota::whereIn('id_alumno', $studentIds)->whereIn('id_curso_actividad', $activityIds)->get();

        return $courses->map(function ($course) use ($activities, $enrollment, $notes, $calculator) {
            $courseActivities = $activities->get($course->id_curso, collect())->values();
            $students = $enrollment->get($course->id_curso, collect())->pluck('id_alumno')->unique();
            $studentResults = $students->map(fn ($studentId) => $calculator->calculate(
                $courseActivities,
                $notes->where('id_alumno', $studentId)->whereIn('id_curso_actividad', $courseActivities->pluck('id_curso_actividad'))
            ));
            $summary = $students->isEmpty()
                ? $calculator->calculate($courseActivities, [])
                : $calculator->aggregateStudents($studentResults);

            return [
                'id_curso' => $course->id_curso,
                'curso' => $course->materia,
                'promedio' => $summary['promedio'],
                'estado_promedio' => $summary['estado_promedio'],
                'estudiantes_con_nota' => $summary['actividades_calificadas'],
                'estudiantes' => $students->count(),
            ];
        });
    }
    public function auxiliarIndex()
    {
        $anuncios = $this->anunciosPublicadosQuery()
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        if (request()->boolean('legacy')) {
            return view('auxiliar.pagina_institucional', compact('anuncios'));
        }

        return view('react.utility-module', [
            'moduleData' => $this->announcementPageData(
                'auxiliar',
                $anuncios,
                'Comunicados y anuncios oficiales para auxiliares.',
                'Los anuncios publicados por administración aparecerán aquí.'
            ),
        ]);
    }

    public function alumnoIndex()
    {
        $anuncios = $this->anunciosPublicadosQuery()
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        $actividades = collect();

        if (Auth::guard('alumno')->check()) {
            $alumno = Auth::guard('alumno')->user();
            $cursoIds = DB::table('curso_salon')
                ->where('id_salon', $alumno->id_salon)
                ->pluck('id_curso');

            if ($cursoIds->isNotEmpty()) {
                $actividades = DB::table('curso_actividades as ca')
                    ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                    ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
                    ->whereIn('ca.id_curso', $cursoIds)
                    ->select(
                        'ca.id_curso_actividad',
                        'a.actividad as titulo',
                        'a.descripcion',
                        'ca.fecha_entrega',
                        'ca.hora_entrega',
                        DB::raw("c.materia as curso")
                    )
                    ->orderBy('ca.fecha_entrega', 'desc')
                    ->get();
            }
        }

        if (request()->boolean('legacy')) {
            return view('Alumno.pagina_institucional', compact('anuncios', 'actividades'));
        }

        return view('react.utility-module', [
            'moduleData' => $this->announcementPageData(
                'alumno',
                $anuncios,
                'Últimos anuncios y comunicados oficiales.',
                'Cuando el administrador publique anuncios aparecerán aquí.'
            ),
        ]);
    }

    public function apoderadoIndex()
    {
        $anuncios = $this->anunciosPublicadosQuery()
            ->orderBy('fecha_publicacion', 'desc')
            ->get();

        $actividades = collect();

        if (Auth::guard('alumno')->check()) {
            $alumno = Auth::guard('alumno')->user();
            $cursoIds = DB::table('curso_salon')
                ->where('id_salon', $alumno->id_salon)
                ->pluck('id_curso');

            if ($cursoIds->isNotEmpty()) {
                $actividades = DB::table('curso_actividades as ca')
                    ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                    ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
                    ->whereIn('ca.id_curso', $cursoIds)
                    ->select(
                        'ca.id_curso_actividad',
                        'a.actividad as titulo',
                        'a.descripcion',
                        'ca.fecha_entrega',
                        'ca.hora_entrega',
                        DB::raw("c.materia as curso")
                    )
                    ->orderBy('ca.fecha_entrega', 'desc')
                    ->get();
            }
        }

        if (request()->boolean('legacy')) {
            return view('Apoderado.pagina_institucional', compact('anuncios', 'actividades'));
        }

        return view('react.utility-module', [
            'moduleData' => $this->announcementPageData(
                'apoderado',
                $anuncios,
                'Últimos anuncios y comunicados oficiales.',
                'Cuando el administrador publique anuncios aparecerán aquí.'
            ),
        ]);
    }

    private function announcementPageData(string $role, $anuncios, string $description, string $emptyMessage): array
    {
        $pageData = VisualMigrationPayload::build($role, 'institutional');
        $pageData['description'] = $description;
        $pageData['emptyMessage'] = $emptyMessage;
        $pageData['preserveContentLines'] = in_array($role, ['docente', 'auxiliar'], true);
        $pageData['announcements'] = $anuncios->map(fn ($anuncio) => [
            'title' => $anuncio->titulo,
            'description' => $anuncio->descripcion,
            'status' => ucfirst($anuncio->estado),
            'publishedAt' => \Carbon\Carbon::parse($anuncio->fecha_publicacion)->format('d/m/Y'),
            'content' => $anuncio->contenido,
            'imageUrl' => $anuncio->imagen ? asset('storage/' . $anuncio->imagen) : null,
        ])->values();

        return $pageData;
    }

    public function storeAnuncio(Request $request)
    {
        $validated = $request->validate([
            'titulo'            => 'required|string|max:255',
            'descripcion'       => 'required|string',
            'contenido'         => 'nullable|string',
            'imagen'            => 'nullable|image|max:2048',
            'estado'            => 'required|in:activo,inactivo,programado',
        ]);

        // La fecha de publicación se maneja automáticamente desde el servidor.
        $validated['fecha_publicacion'] = now()->toDateString();

        if (Auth::check()) {
            $validated['id_usuario'] = Auth::user()->id_usuario;
        }

        if ($request->hasFile('imagen')) {
            $path = $request->file('imagen')->store('anuncios', 'public');
            $validated['imagen'] = $path;
        }

        Anuncio::create($validated);

        return redirect()->route('admin.pagina_institucional')
            ->with('success', 'Anuncio publicado correctamente.');
    }

    public function destroyAnuncio(int $id)
    {
        $anuncio = Anuncio::findOrFail($id);

        if ($anuncio->imagen) {
            Storage::disk('public')->delete($anuncio->imagen);
        }

        $anuncio->delete();

        return redirect()->route('admin.pagina_institucional')
            ->with('success', 'Anuncio eliminado correctamente.');
    }

    public function updateAnuncio(Request $request, int $id)
    {
        $anuncio = Anuncio::findOrFail($id);

        $validated = $request->validate([
            'titulo'      => 'required|string|max:255',
            'descripcion' => 'required|string',
            'contenido'   => 'nullable|string',
            'imagen'      => 'nullable|image|max:2048',
            'estado'      => 'required|in:activo,inactivo,programado',
        ]);

        if ($request->hasFile('imagen')) {
            if ($anuncio->imagen) {
                Storage::disk('public')->delete($anuncio->imagen);
            }

            $validated['imagen'] = $request->file('imagen')->store('anuncios', 'public');
        }

        $anuncio->update($validated);

        return redirect()->route('admin.pagina_institucional')
            ->with('success', 'Anuncio actualizado correctamente.');
    }

    private function anunciosPublicadosQuery()
    {
        return Anuncio::where(function ($query) {
            $query->where('estado', 'activo')
                ->orWhere(function ($subquery) {
                    $subquery->where('estado', 'programado')
                        ->where('fecha_publicacion', '<=', now());
                });
        });
    }
}
