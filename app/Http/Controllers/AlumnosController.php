<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Nivel;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\Facultad;
use App\Models\Salon;
use App\Models\Course;
use App\Models\Apoderado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;

class AlumnosController extends Controller
{
    public function index(Request $request)
    {
        // 1. Iniciamos consulta con relaciones para evitar error de "propiedad en null"
        $query = Alumno::with(['salon.nivel', 'salon.grado', 'salon.seccion']);

        // 2. Filtro de búsqueda (Nombre, Apellido o DNI)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'LIKE', "%$search%")
                    ->orWhere('apellido', 'LIKE', "%$search%")
                    ->orWhere('dni', 'LIKE', "%$search%");
            });
        }

        // 3. Filtros por Nivel y Grado (vía tabla Salones)
        if ($request->filled('nivel')) {
            $query->whereHas('salon', function ($q) use ($request) {
                $q->where('id_nivel', $request->nivel);
            });
        }

        if ($request->filled('grado')) {
            $query->whereHas('salon', function ($q) use ($request) {
                $q->where('id_grado', $request->grado);
            });
        }

        $alumnos = $query->get();
        $niveles = Nivel::all();
        $grados = Grado::all();

        if (!$request->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-student-list');
            $pageData['students'] = $alumnos->map(fn ($student) => [
                'id' => $student->id_alumno,
                'dni' => $student->dni,
                'name' => trim($student->nombre . ' ' . $student->apellido),
                'username' => $student->usuario,
                'level' => $student->salon?->nivel?->nivel ?? 'N/A',
                'grade' => $student->salon?->grado?->grado,
                'section' => $student->salon?->seccion?->seccion,
            ])->values();
            $pageData['filters'] = [
                'search' => $request->query('search', ''),
                'nivel' => $request->query('nivel', ''),
                'grado' => $request->query('grado', ''),
                'levels' => $niveles->map(fn ($item) => ['id' => $item->id_nivel, 'name' => $item->nivel])->values(),
                'grades' => $grados->map(fn ($item) => ['id' => $item->id_grado, 'name' => $item->grado])->values(),
            ];
            $pageData['links']['students'] = route('admin.alumnos.index');
            $pageData['links']['createStudent'] = route('admin.alumnos.create');
            $pageData['links']['studentShowBase'] = url('/admin/alumnos/detalle');

            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.ListadoAlumno', compact('alumnos', 'niveles', 'grados'));
    }

    public function show(int $id_alumno)
    {
        $alumno = Alumno::with(['salon.nivel', 'salon.grado', 'salon.seccion'])
            ->findOrFail($id_alumno);

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-student-detail');
            $pageData['student'] = [
                'id' => $alumno->id_alumno, 'dni' => $alumno->dni,
                'name' => trim($alumno->nombre . ' ' . $alumno->apellido), 'username' => $alumno->usuario,
                'level' => $alumno->salon?->nivel?->nivel ?? 'N/A', 'grade' => $alumno->salon?->grado?->grado ?? 'N/A',
                'section' => $alumno->salon?->seccion?->seccion ?? 'N/A', 'birthDate' => (string) $alumno->fecha_nacimiento,
            ];
            $pageData['links']['students'] = route('admin.alumnos.index');
            $pageData['links']['studentEdit'] = route('admin.alumnos.edit', $alumno->id_alumno);
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.AlumnoDetalle', compact('alumno'));
    }

    public function edit(int $id_alumno)
    {
        $alumno = Alumno::with(['salon'])->findOrFail($id_alumno);
        $datos = $this->datosFormulario();

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-student-edit');
            $pageData['student'] = [
                'id' => $alumno->id_alumno, 'dni' => $alumno->dni, 'name' => $alumno->nombre,
                'surname' => $alumno->apellido, 'username' => $alumno->usuario,
                'birthDate' => (string) $alumno->fecha_nacimiento,
                'levelId' => $alumno->salon?->id_nivel, 'gradeId' => $alumno->salon?->id_grado, 'sectionId' => $alumno->salon?->id_seccion,
            ];
            $pageData['options'] = [
                'levels' => $datos['niveles']->map(fn ($item) => ['id' => $item->id_nivel, 'name' => $item->nivel])->values(),
                'grades' => $datos['grados']->map(fn ($item) => ['id' => $item->id_grado, 'name' => $item->grado])->values(),
                'sections' => $datos['secciones']->map(fn ($item) => ['id' => $item->id_seccion, 'name' => $item->seccion])->values(),
            ];
            $pageData['old'] = session()->getOldInput();
            $pageData['errors'] = session('errors')?->all() ?? [];
            $pageData['links']['students'] = route('admin.alumnos.index');
            $pageData['links']['studentShow'] = route('admin.alumnos.show', $alumno->id_alumno);
            $pageData['form'] = ['action' => route('admin.alumnos.update', $alumno->id_alumno)];
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.AlumnoEditar', array_merge($datos, compact('alumno')));
    }

    public function update(Request $request, int $id_alumno)
    {
        $alumno = Alumno::findOrFail($id_alumno);

        $request->validate([
            'nombre'           => 'required|string|max:100',
            'apellido'         => 'required|string|max:100',
            'dni'              => 'required|unique:alumnos,dni,' . $alumno->id_alumno . ',id_alumno',
            'fecha_nacimiento' => 'required|date',
            'usuario'          => 'required|unique:alumnos,usuario,' . $alumno->id_alumno . ',id_alumno',
            'contrasena'       => 'nullable|min:6',
            'id_nivel'         => 'required',
        ]);

        $salon = Salon::where('id_nivel', $request->id_nivel)
            ->when($request->id_grado, fn($q) => $q->where('id_grado', $request->id_grado))
            ->when($request->id_seccion, fn($q) => $q->where('id_seccion', $request->id_seccion))
            ->first();

        if (!$salon) {
            return back()->withInput()->with('error', 'No existe un salón con esos datos');
        }

        $alumno->update([
            'id_salon'         => $salon->id_salon,
            'nombre'           => $request->nombre,
            'apellido'         => $request->apellido,
            'dni'              => $request->dni,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'usuario'          => $request->usuario,
            'contrasena'       => $request->filled('contrasena') ? Hash::make($request->input('contrasena')) : $alumno->contrasena,
        ]);

        return redirect()->route('admin.alumnos.show', $alumno->id_alumno)
            ->with('success', 'Alumno actualizado correctamente');
    }

    public function datosFormulario()
    {
        return [
            'niveles'    => Nivel::all(),
            'grados'     => Grado::all(),
            'secciones'  => Seccion::all(),
            'facultades' => Facultad::all(),
            'cursos'     => Course::all(),
        ];
    }

    public function gradosPorNivel(int $id_nivel)
    {
        $grados = Grado::where('id_nivel', $id_nivel)->get();
        return response()->json($grados);
    }

    public function create()
    {
        $datos = $this->datosFormulario();
        return view('Admin.users', $datos);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100',
            'apellido' => 'required|string|max:100',
            'dni' => 'required|numeric|digits:8|unique:alumnos,dni',
            'fecha_nacimiento' => 'required|date',
            'usuario' => 'required|string|max:255|unique:alumnos,usuario',
            'contrasena' => 'required|min:6',
            'id_nivel' => 'required|integer|exists:niveles,id_nivel',
            'id_grado' => 'nullable|integer|exists:grados,id_grado',
            'id_seccion' => 'nullable|integer|exists:secciones,id_seccion',
            'id_facultad' => 'nullable|integer|exists:facultades,id_facultad',
            'registrar_apoderado' => 'sometimes|boolean',
            'apoderado_nombre' => 'nullable|string|max:100',
            'apoderado_apellido' => 'nullable|string|max:100',
            'apoderado_dni' => 'nullable|numeric|digits:8|unique:apoderados,dni',
        ]);

        $facultySelected = $request->filled('id_facultad');
        $gradeSelected = $request->filled('id_grado');
        $sectionSelected = $request->filled('id_seccion');
        $gradeSelectionComplete = $gradeSelected && $sectionSelected;
        $gradeSelectionPartial = ($gradeSelected xor $sectionSelected);
        $guardianRequested = $request->boolean('registrar_apoderado')
            || $request->filled('apoderado_nombre')
            || $request->filled('apoderado_apellido')
            || $request->filled('apoderado_dni');

        if ($gradeSelectionPartial || ($facultySelected === $gradeSelectionComplete)) {
            return back()->withInput()->withErrors([
                'id_grado' => 'Selecciona un salón con facultad o con grado y sección.',
            ]);
        }

        if ($guardianRequested) {
            $request->validate([
                'apoderado_nombre' => 'required|string|max:100',
                'apoderado_apellido' => 'required|string|max:100',
                'apoderado_dni' => 'required|numeric|digits:8|unique:apoderados,dni',
            ]);
        }

        $salonQuery = Salon::where('id_nivel', $validated['id_nivel']);
        if ($facultySelected) {
            $salonQuery->where('id_facultad', $validated['id_facultad'])
                ->whereNull('id_grado')
                ->whereNull('id_seccion');
        } else {
            $salonQuery->where('id_grado', $validated['id_grado'])
                ->where('id_seccion', $validated['id_seccion'])
                ->whereNull('id_facultad');
        }

        $salon = $salonQuery->first();
        if (!$salon) {
            return back()->withInput()->with('error', 'No existe un salón con esos datos');
        }

        $fileName = null;
        try {
            DB::transaction(function () use ($request, $salon, $guardianRequested, &$fileName) {
                $idApoderado = null;
                if ($guardianRequested) {
                    $apoderado = Apoderado::create([
                        'nombre' => $request->input('apoderado_nombre'),
                        'apellido' => $request->input('apoderado_apellido'),
                        'dni' => $request->input('apoderado_dni'),
                    ]);
                    $idApoderado = $apoderado->id_apoderado;
                }

                $alumno = Alumno::create([
                    'id_salon' => $salon->id_salon,
                    'id_apoderado' => $idApoderado,
                    'nombre' => $request->input('nombre'),
                    'apellido' => $request->input('apellido'),
                    'dni' => $request->input('dni'),
                    'fecha_nacimiento' => $request->input('fecha_nacimiento'),
                    'usuario' => $request->input('usuario'),
                    'contrasena' => Hash::make($request->input('contrasena')),
                ]);

                $codigoQR = 'ALU-' . $alumno->id_alumno;
                $fileName = 'qr/alumnos/' . $codigoQR . '.svg';
                $qr = QrCode::size(300)->errorCorrection('H')->generate($codigoQR);
                if (!Storage::disk('public')->put($fileName, $qr)) {
                    throw new \RuntimeException('No se pudo guardar el código QR del alumno.');
                }

                $alumno->qr = $fileName;
                $alumno->save();
            });
        } catch (\Throwable $exception) {
            if ($fileName !== null) {
                Storage::disk('public')->delete($fileName);
            }
            throw $exception;
        }

        return redirect()
            ->route('admin.alumnos.index')
            ->with('success', 'Alumno registrado con apoderado y QR');
    }
}
