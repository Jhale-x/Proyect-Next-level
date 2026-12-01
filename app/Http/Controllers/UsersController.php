<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Nivel;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\Facultad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UsersController extends Controller
{
    // PANEL PRINCIPAL (GESTIÓN)
    public function index()
    {
        $cursos = Course::all();
        $niveles = Nivel::all();
        $grados = Grado::all();
        $secciones = Seccion::all();
        $facultades = Facultad::all();
        $personales = User::all();

        if (!request()->boolean('legacy')) {
            $registrationData = [
                'assets' => [
                    'logo' => asset('images/next-level-logo.png'),
                    'campus' => asset('images/next-level-campus.png'),
                ],
                'user' => [
                    'name' => trim((Auth::user()->nombre ?? '') . ' ' . (Auth::user()->apellido ?? '')),
                    'role' => Auth::user()->rol ?? 'Administrador',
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
                'form' => [
                    'levels' => $niveles->map(fn ($item) => ['id' => $item->id_nivel, 'name' => $item->nivel])->values(),
                    'sections' => $secciones->map(fn ($item) => ['id' => $item->id_seccion, 'name' => $item->seccion])->values(),
                    'faculties' => $facultades->map(fn ($item) => ['id' => $item->id_facultad, 'name' => $item->facultad])->values(),
                    'courses' => $cursos->map(fn ($item) => ['id' => $item->id_curso, 'name' => $item->materia])->values(),
                    'grades' => $grados->map(fn ($item) => ['id' => $item->id_grado, 'name' => $item->grado, 'levelId' => $item->id_nivel])->values(),
                    'old' => session()->getOldInput(),
                    'errors' => session('errors')?->all() ?? [],
                    'success' => session('success'),
                    'studentStoreUrl' => route('admin.alumnos.store'),
                    'staffStoreUrl' => route('admin.users.store'),
                    'gradesUrl' => url('/admin/grados'),
                ],
            ];

            return view('Admin.users-react', compact('registrationData'));
        }

        return view('Admin.users', compact(
            'cursos',
            'niveles',
            'grados',
            'secciones',
            'facultades',
            'personales'
        ));
    }

    // LISTADO (CON FILTROS)
    public function listado(Request $request)
    {
        $query = User::with('cursoRelacion');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'LIKE', "%$search%")
                    ->orWhere('apellido', 'LIKE', "%$search%")
                    ->orWhere('dni', 'LIKE', "%$search%");
            });
        }

        if ($request->filled('rol')) {
            $query->where('rol', $request->rol);
        }

        $users = $query->get();

        if (!$request->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-staff-list');
            $pageData['staff'] = $users->map(fn ($staff) => [
                'id' => $staff->id_usuario, 'dni' => $staff->dni,
                'name' => trim($staff->nombre . ' ' . $staff->apellido), 'role' => ucfirst($staff->rol),
                'course' => $staff->cursoRelacion?->materia ?? '-', 'username' => $staff->usuario,
            ])->values();
            $pageData['filters'] = ['search' => $request->query('search', ''), 'role' => $request->query('rol', '')];
            $pageData['links']['staff'] = route('admin.users.listado');
            $pageData['links']['staffShowBase'] = url('/admin/users/detalle');
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.ListadoPersonal', compact('users'));
    }

    // DETALLE
    public function show(int $id_usuario)
    {
        $user = User::with('cursoRelacion')->findOrFail($id_usuario);

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-staff-detail');
            $pageData['staffMember'] = [
                'id' => $user->id_usuario, 'dni' => $user->dni,
                'name' => trim($user->nombre . ' ' . $user->apellido), 'username' => $user->usuario,
                'role' => ucfirst($user->rol), 'course' => $user->cursoRelacion?->materia ?? 'N/A',
                'birthDate' => (string) $user->fecha_nacimiento,
            ];
            $pageData['links']['staff'] = route('admin.users.listado');
            $pageData['links']['staffEdit'] = route('admin.users.edit', $user->id_usuario);
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.PersonalDetalle', compact('user'));
    }

    // EDITAR
    public function edit(int $id_usuario)
    {
        $user = User::findOrFail($id_usuario);
        $cursos = Course::all();

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-staff-edit');
            $pageData['staffMember'] = [
                'id' => $user->id_usuario, 'dni' => $user->dni, 'name' => $user->nombre,
                'surname' => $user->apellido, 'username' => $user->usuario,
                'birthDate' => (string) $user->fecha_nacimiento, 'role' => $user->rol, 'courseId' => $user->id_curso,
            ];
            $pageData['courses'] = $cursos->map(fn ($course) => ['id' => $course->id_curso, 'name' => $course->materia])->values();
            $pageData['old'] = session()->getOldInput();
            $pageData['errors'] = session('errors')?->all() ?? [];
            $pageData['links']['staffShow'] = route('admin.users.show', $user->id_usuario);
            $pageData['form'] = ['action' => route('admin.users.update', $user->id_usuario)];
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.PersonalEditar', compact('user', 'cursos'));
    }

    // ACTUALIZAR
    public function update(Request $request, int $id_usuario)
    {
        $user = User::findOrFail($id_usuario);

        $request->validate([
            'nombre'            => 'required|string|max:100',
            'apellido'          => 'required|string|max:100',
            'dni'               => 'required|unique:users,dni,' . $user->id_usuario . ',id_usuario',
            'fecha_nacimiento'  => 'required|date',
            'usuario'           => 'required|unique:users,usuario,' . $user->id_usuario . ',id_usuario',
            'contrasena'        => 'nullable|min:6',
            'rol'               => 'required|in:administrador,docente,auxiliar',
            'id_curso'          => 'nullable|exists:cursos,id_curso|required_if:rol,docente'
        ]);

        $data = [
            'id_curso'         => $request->rol === 'docente' ? $request->id_curso : null,
            'nombre'           => $request->nombre,
            'apellido'         => $request->apellido,
            'dni'              => $request->dni,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'usuario'          => $request->usuario,
            'rol'              => $request->rol,
        ];

        if ($request->filled('contrasena')) {
            $data['contrasena'] = Hash::make($request->contrasena);
        }

        $user->update($data);

        return redirect()->route('admin.users.show', $user->id_usuario)
            ->with('success', 'Personal actualizado correctamente');
    }

    // GUARDAR
    public function store(Request $request)
    {
        $request->validate([
            'nombre'            => 'required|string|max:100',
            'apellido'          => 'required|string|max:100',
            'dni'               => 'required|unique:users,dni',
            'fecha_nacimiento'  => 'required|date',
            'usuario'           => 'required|unique:users,usuario',
            'contrasena'        => 'required|min:6',
            'rol'               => 'required|in:administrador,docente,auxiliar',
            'id_curso'          => 'nullable|exists:cursos,id_curso|required_if:rol,docente'
        ]);

        $user = User::create([
            'id_curso'         => $request->rol === 'docente' ? $request->id_curso : null,
            'nombre'           => $request->nombre,
            'apellido'         => $request->apellido,
            'dni'              => $request->dni,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'usuario'          => $request->usuario,
            'contrasena'       => Hash::make($request->contrasena),
            'rol'              => $request->rol,
        ]);

        return redirect()->route('admin.users.show', $user->id_usuario)
            ->with('success', 'Personal creado correctamente');
    }
}
