<?php

namespace App\Http\Controllers;


use App\Models\Nivel;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\Facultad;
use App\Models\Salon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Alumno;
use App\Models\Course;
use App\Models\CursoActividad;
use App\Models\Nota;
use App\Services\CourseGradeCalculator;
use App\Services\GradebookImportService;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SalonController extends Controller
{
    public function crearCompleto(Request $request)
    {
        dd($request->all());

        $request->validate([
            'nivel'     => 'required',
            'grado'     => 'nullable',
            'seccion'   => 'nullable',
            'facultad'  => 'nullable',
        ]);

        // =========================
        // NIVEL
        // =========================
        $nivel = Nivel::firstOrCreate([
            'nivel' => $request->nivel
        ]);

        // =========================
        // GRADO
        // =========================
        $grado = null;

        if ($request->filled('grado')) {
            $grado = Grado::firstOrCreate([
                'grado' => $request->grado,
                'id_nivel' => $nivel->id_nivel
            ]);
        }

        // =========================
        // SECCIÓN
        // =========================
        $seccion = null;

        if ($request->filled('seccion')) {
            $seccion = Seccion::firstOrCreate([
                'seccion' => $request->seccion
            ]);
        }

        // =========================
        // FACULTAD
        // =========================
        $facultad = null;

        if ($request->filled('facultad')) {
            $facultad = Facultad::firstOrCreate([
                'facultad' => $request->facultad
            ]);
        }

        // =========================
        // BUSCAR SALÓN (IMPORTANTE)
        // =========================
        $salon = Salon::where('id_nivel', $nivel->id_nivel)
            ->where('id_grado', $grado?->id_grado)
            ->where('id_seccion', $seccion?->id_seccion)
            ->where('id_facultad', $facultad?->id_facultad)
            ->first();

        // =========================
        // CREAR SI NO EXISTE
        // =========================
        if (!$salon) {
            $salon = Salon::create([
                'id_nivel'    => $nivel->id_nivel,
                'id_grado'    => $grado?->id_grado,
                'id_seccion'  => $seccion?->id_seccion,
                'id_facultad' => $facultad?->id_facultad,
            ]);
        }

        return back()->with('success', 'Salón creado correctamente 🔥');
    }
    public function index()
    {
        return view('Admin.salones');
    }
    public function export(int $idSalon, int $idCurso, CourseGradeCalculator $calculator)
    {
        abort_unless(DB::table('curso_salon')->where('id_curso', $idCurso)->where('id_salon', $idSalon)->exists(), 404, 'El curso no está asociado a este salón.');
        $this->authorizeCourseSalon($idCurso, $idSalon);
        $salon = Salon::with(['nivel', 'grado', 'seccion', 'facultad'])->findOrFail($idSalon);
        $alumnos = Alumno::where('id_salon', $idSalon)->orderBy('apellido')->orderBy('nombre')->get();
        $curso = Course::findOrFail($idCurso);
        $actividades = CursoActividad::with('actividad')
            ->where('id_curso', $curso->id_curso)
            ->get()
            ->reject(fn ($activity) => $calculator->isCalculatedMarker($activity))->values();

        $allNotes = Nota::whereIn('id_alumno', $alumnos->pluck('id_alumno'))
            ->whereIn('id_curso_actividad', $actividades->pluck('id_curso_actividad'))->get();
        $rows = [];
        foreach ($alumnos as $al) {
            $studentNotes = $allNotes->where('id_alumno', $al->id_alumno);
            $byActivity = $studentNotes->keyBy('id_curso_actividad');
            $fila = ['id_alumno' => $al->id_alumno, 'alumno' => $al->apellido . ' ' . $al->nombre, 'notas' => []];
            foreach ($actividades as $act) {
                $fila['notas'][] = $byActivity->get($act->id_curso_actividad)?->nota ?? '';
            }
            $fila['promedio'] = $calculator->calculate($actividades, $studentNotes);
            $rows[] = $fila;
        }

        $nivel = $salon->nivel?->nivel ?? 'Salon';
        $ubicacion = $salon->facultad?->facultad ?? trim(($salon->grado?->grado ?? '') . ' ' . ($salon->seccion?->seccion ?? ''));
        $nombreArchivo = sprintf(
            '%s %s %s',
            $curso->materia,
            $nivel,
            $ubicacion
        );
        $nombreArchivo = preg_replace('/[^A-Za-z0-9 _-]/', '', $nombreArchivo);
        $nombreArchivo = preg_replace('/\s+/', ' ', $nombreArchivo);
        $nombreArchivo = trim($nombreArchivo);
        $nombreArchivo = str_replace(' ', '_', $nombreArchivo);

        // download using Laravel Excel collection exporter
        return Excel::download(
            new \App\Exports\SalonExport($curso, $actividades, $rows),
            "{$nombreArchivo}.xlsx"
        );
    }

    public function import(Request $request, int $idSalon, GradebookImportService $importer)
    {
        $validated = $request->validate([
            'excel' => 'required|file|mimes:xlsx,xls',
            'id_curso' => 'required|integer|exists:cursos,id_curso',
        ]);
        $this->authorizeCourseSalon((int) $validated['id_curso'], $idSalon);
        $result = $importer->import($validated['excel'], (int) $validated['id_curso'], $idSalon);
        if ($result['errors'] !== []) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'La importación se canceló. Corrige los errores del libro y vuelve a intentarlo.',
                    'errors' => $result['errors'],
                ], 422);
            }
            return back()->with('error', 'La importación se canceló. Corrige los errores del libro y vuelve a intentarlo.')
                ->with('import_errors', $result['errors']);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'message' => "Importación completada: {$result['written']} celdas procesadas."]);
        }

        return back()->with('success', "Importación completada: {$result['written']} celdas procesadas.");
    }

    public function porNivel()
    {
        $primaria = DB::table('salones')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->join('grados', 'salones.id_grado', '=', 'grados.id_grado')
            ->join('secciones', 'salones.id_seccion', '=', 'secciones.id_seccion')
            ->where('niveles.nivel', 'Primaria')
            ->select(
                'salones.id_salon as id',
                'grados.grado',
                'secciones.seccion'
            )
            ->get();

        $secundaria = DB::table('salones')
            ->join('niveles', 'salones.id_nivel', '=', 'niveles.id_nivel')
            ->join('grados', 'salones.id_grado', '=', 'grados.id_grado')
            ->join('secciones', 'salones.id_seccion', '=', 'secciones.id_seccion')
            ->where('niveles.nivel', 'Secundaria')
            ->select(
                'salones.id_salon as id',
                'grados.grado',
                'secciones.seccion'
            )
            ->get();

        return response()->json([
            'primaria' => $primaria,
            'secundaria' => $secundaria
        ]);
    }

    private function authorizeCourseSalon(int $courseId, int $salonId): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }
        $role = mb_strtolower(trim((string) $user->rol));
        if ($role === 'administrador') {
            return;
        }
        abort_unless(in_array($role, ['docente', 'auxiliar'], true)
            && DB::table('docente_salon')->where('id_usuario', $user->id_usuario)
                ->where('id_curso', $courseId)->where('id_salon', $salonId)->exists(), 403);
    }
}
