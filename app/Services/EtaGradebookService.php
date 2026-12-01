<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\CursoActividad;
use App\Models\Nota;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EtaGradebookService
{
    public function __construct(private CourseGradeCalculator $calculator)
    {
    }

    public function notes(): array
    {
        $courseIds = $this->visibleEtaCourseIds();
        $activityRows = $this->etaActivities($courseIds);
        $activityIds = $activityRows->pluck('id_curso_actividad');
        $students = Alumno::whereIn('id_salon', DB::table('curso_salon as cs')
            ->join('cursos as c', 'c.id_curso', '=', 'cs.id_curso')
            ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->whereIn('cs.id_curso', $courseIds)
            ->select('cs.id_salon'))->get();
        $notes = Nota::whereIn('id_curso_actividad', $activityIds)
            ->whereIn('id_alumno', $students->pluck('id_alumno'))
            ->get()->map(function ($note) use ($activityRows) {
                $activity = $activityRows->firstWhere('id_curso_actividad', $note->id_curso_actividad);
                return [
                    'id_alumno' => $note->id_alumno,
                    'id_curso_actividad' => $note->id_curso_actividad,
                    'id_curso' => $activity?->id_curso,
                    'nota' => $note->nota,
                ];
            });

        $studentIds = $students->pluck('id_alumno')->all();
        $salonByStudent = $students->mapWithKeys(fn ($student) => [$student->id_alumno => (int) $student->id_salon]);
        $courseIdsBySalon = DB::table('curso_salon')->whereIn('id_curso', $courseIds)
            ->whereIn('id_salon', $salonByStudent->values()->unique())->get()
            ->groupBy('id_salon')->map(fn ($links) => $links->pluck('id_curso')->map(fn ($id) => (int) $id));
        $role = mb_strtolower(trim((string) (Auth::user()->rol ?? '')));
        $assignedCourseSalons = $role === 'administrador'
            ? collect()
            : DB::table('docente_salon')->where('id_usuario', Auth::user()->id_usuario)
                ->whereIn('id_curso', $courseIds)->get()
                ->mapWithKeys(fn ($link) => [$link->id_curso . ':' . $link->id_salon => true]);
        $allowedActivitiesByStudent = [];
        foreach ($students as $student) {
            $courses = $courseIdsBySalon->get($student->id_salon, collect());
            $allowedActivitiesByStudent[$student->id_alumno] = $activityRows
                ->filter(fn ($activity) => $courses->contains((int) $activity->id_curso)
                    && ($role === 'administrador' || $assignedCourseSalons->has($activity->id_curso . ':' . $student->id_salon)))
                ->pluck('id_curso_actividad')->map(fn ($id) => (int) $id)->values();
        }

        return [
            'notas' => $notes,
            'promedios' => $this->averages($studentIds),
            'actividadesPermitidas' => $allowedActivitiesByStudent,
        ];
    }

    public function averages(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $students = Alumno::whereIn('id_alumno', array_unique($studentIds))->get()->keyBy('id_alumno');
        $courseIds = $this->visibleEtaCourseIds();
        $courseLinks = DB::table('curso_salon as cs')
            ->join('cursos as c', 'c.id_curso', '=', 'cs.id_curso')
            ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->whereIn('cs.id_curso', $courseIds)
            ->whereIn('cs.id_salon', $students->pluck('id_salon')->unique())
            ->select('cs.id_salon', 'cs.id_curso')->get();
        $coursesBySalon = $courseLinks->groupBy('id_salon');
        $allActivities = $this->etaActivities($courseIds);
        $allNotes = Nota::whereIn('id_alumno', $students->keys())->get();
        $results = [];

        foreach ($students as $student) {
            foreach ($coursesBySalon->get($student->id_salon, collect()) as $link) {
                $activities = $allActivities->where('id_curso', $link->id_curso)
                    ->reject(fn ($activity) => $this->calculator->isCalculatedMarker($activity))->values();
                $notes = $allNotes->where('id_alumno', $student->id_alumno)
                    ->whereIn('id_curso_actividad', $activities->pluck('id_curso_actividad'));
                $results[$student->id_alumno . '-' . $link->id_curso] = $this->calculator->calculate($activities, $notes);
            }
        }

        return $results;
    }

    public function validateBatchEntries(array $entries): array
    {
        $normalized = [];
        $errors = [];
        $seen = [];

        foreach ($entries as $index => $entry) {
            $entry = is_array($entry) ? $entry : [];
            $rawStudentId = $entry['alumno_id'] ?? null;
            $rawActivityId = $entry['curso_actividad_id'] ?? null;
            $studentId = filter_var($rawStudentId, FILTER_VALIDATE_INT);
            $activityId = filter_var($rawActivityId, FILTER_VALIDATE_INT);
            $label = 'Alumno ' . ($rawStudentId ?? '?') . ', actividad ' . ($rawActivityId ?? '?');
            $rowErrors = [];

            if ($studentId === false || $studentId < 1) {
                $rowErrors[] = 'El identificador del alumno no es válido.';
            }
            if ($activityId === false || $activityId < 1) {
                $rowErrors[] = 'El identificador de actividad no es válido.';
            }

            $grade = $entry['nota'] ?? null;
            if ($grade !== null && $grade !== '') {
                if (!is_scalar($grade) || !preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $grade)) {
                    $rowErrors[] = 'La nota debe ser numérica y admitir hasta dos decimales.';
                } else {
                    [$whole, $fraction] = array_pad(explode('.', (string) $grade, 2), 2, '');
                    $gradeCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                    if ($gradeCents > 2000) {
                        $rowErrors[] = 'La nota debe estar entre 0 y 20.';
                    } else {
                        $grade = (string) $grade;
                    }
                }
            } else {
                $grade = null;
            }

            if ($studentId !== false && $studentId > 0 && $activityId !== false && $activityId > 0) {
                $key = $studentId . ':' . $activityId;
                if (isset($seen[$key])) {
                    $rowErrors[] = 'La combinación alumno/actividad está repetida en el lote.';
                }
                $seen[$key] = true;
            }

            if ($rowErrors !== []) {
                $errors["notas.$index"] = $label . ': ' . implode(' ', $rowErrors);
                continue;
            }

            $normalized[] = [
                'index' => $index,
                'alumno_id' => (int) $studentId,
                'curso_actividad_id' => (int) $activityId,
                'nota' => $grade,
            ];
        }

        if ($entries === []) {
            $errors['notas'] = 'El lote debe contener al menos una nota.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    public function save(int $studentId, int $activityId, mixed $grade): array
    {
        return $this->saveMany([[
            'alumno_id' => $studentId,
            'curso_actividad_id' => $activityId,
            'nota' => $grade,
        ]]);
    }

    public function saveMany(array $entries): array
    {
        $entries = $this->validateBatchEntries($entries);
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }
        $role = mb_strtolower(trim((string) $user->rol));
        abort_unless(in_array($role, ['administrador', 'docente', 'auxiliar'], true), 403);

        $activityIds = collect($entries)->pluck('curso_actividad_id')->unique()->values();
        $studentIds = collect($entries)->pluck('alumno_id')->unique()->values();
        $visibleCourseIds = $this->visibleEtaCourseIds();
        $activities = DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
            ->whereIn('ca.id_curso_actividad', $activityIds)
            ->whereIn('ca.id_curso', $visibleCourseIds)
            ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->select('ca.id_curso_actividad', 'ca.id_curso', 'a.actividad')
            ->get()->keyBy('id_curso_actividad');
        $students = Alumno::whereIn('id_alumno', $studentIds)->get()->keyBy('id_alumno');
        $expectedStudentSalons = $students->mapWithKeys(fn ($student) => [$student->id_alumno => (int) $student->id_salon])->all();
        $salonIds = $students->pluck('id_salon')->unique()->values();
        $courseIds = $activities->pluck('id_curso')->unique()->values();
        $courseLinks = DB::table('curso_salon')->whereIn('id_curso', $courseIds)->whereIn('id_salon', $salonIds)->get()
            ->mapWithKeys(fn ($link) => [$link->id_curso . ':' . $link->id_salon => true]);
        $assignments = $role === 'administrador'
            ? collect()
            : DB::table('docente_salon')->where('id_usuario', $user->id_usuario)->whereIn('id_curso', $courseIds)->whereIn('id_salon', $salonIds)->get()
                ->mapWithKeys(fn ($link) => [$link->id_curso . ':' . $link->id_salon => true]);

        $errors = $this->relationshipErrors($entries, $activities, $students, $courseLinks, $assignments, $role);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($entries, $user, $role, $expectedStudentSalons) {
            $activityIds = collect($entries)->pluck('curso_actividad_id')->unique();
            $studentIds = collect($entries)->pluck('alumno_id')->unique();
            $currentActivities = DB::table('curso_actividades as ca')
                ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
                ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
                ->whereIn('ca.id_curso_actividad', $activityIds)
                ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
                ->select('ca.id_curso_actividad', 'ca.id_curso', 'a.actividad')
                ->lockForUpdate()->get()->keyBy('id_curso_actividad');
            $currentStudents = Alumno::whereIn('id_alumno', $studentIds)->lockForUpdate()->get()->keyBy('id_alumno');

            $courseIds = $currentActivities->pluck('id_curso')->unique();
            $salonIds = $currentStudents->pluck('id_salon')->unique();
            $courseLinks = DB::table('curso_salon')->whereIn('id_curso', $courseIds)->whereIn('id_salon', $salonIds)
                ->lockForUpdate()->get()->mapWithKeys(fn ($link) => [$link->id_curso . ':' . $link->id_salon => true]);
            $assignments = $role === 'administrador'
                ? collect()
                : DB::table('docente_salon')->where('id_usuario', $user->id_usuario)->whereIn('id_curso', $courseIds)->whereIn('id_salon', $salonIds)
                    ->lockForUpdate()->get()->mapWithKeys(fn ($link) => [$link->id_curso . ':' . $link->id_salon => true]);

            $errors = $this->relationshipErrors($entries, $currentActivities, $currentStudents, $courseLinks, $assignments, $role, $expectedStudentSalons);
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($entries as $entry) {
                if ($entry['nota'] === null) {
                    Nota::where('id_alumno', $entry['alumno_id'])
                        ->where('id_curso_actividad', $entry['curso_actividad_id'])->delete();
                    continue;
                }
                Nota::updateOrCreate(
                    ['id_alumno' => $entry['alumno_id'], 'id_curso_actividad' => $entry['curso_actividad_id']],
                    ['nota' => $entry['nota']]
                );
            }
        });

        return $this->averages($studentIds->all());
    }

    private function relationshipErrors(iterable $entries, $activities, $students, $courseLinks, $assignments, string $role, array $expectedStudentSalons = []): array
    {
        $errors = [];
        foreach ($entries as $entry) {
            $index = $entry['index'];
            $student = $students->get($entry['alumno_id']);
            $activity = $activities->get($entry['curso_actividad_id']);
            $label = "Alumno {$entry['alumno_id']}, actividad {$entry['curso_actividad_id']}: ";

            if (!$student) {
                $errors["notas.$index"] = $label . 'el alumno no existe o cambió durante la operación.';
                continue;
            }
            if (isset($expectedStudentSalons[$entry['alumno_id']])
                && (int) $student->id_salon !== $expectedStudentSalons[$entry['alumno_id']]) {
                $errors["notas.$index"] = $label . 'el alumno cambió de salón durante la operación.';
                continue;
            }
            if (!$activity || $this->calculator->isCalculatedMarker(['actividad' => $activity->actividad])) {
                $errors["notas.$index"] = $label . 'la actividad no pertenece a un curso ETA autorizado o es un marcador calculado.';
                continue;
            }

            $pair = $activity->id_curso . ':' . $student->id_salon;
            if (!$courseLinks->has($pair)) {
                $errors["notas.$index"] = $label . 'el salón del alumno no está asociado al curso.';
                continue;
            }
            if ($role !== 'administrador' && !$assignments->has($pair)) {
                $errors["notas.$index"] = $label . 'el usuario no tiene asignado este curso y salón.';
            }
        }

        return $errors;
    }
    private function etaActivities(array $courseIds)
    {
        if ($courseIds === []) {
            return collect();
        }
        return DB::table('curso_actividades as ca')
            ->join('actividades as a', 'a.id_actividad', '=', 'ca.id_actividad')
            ->join('cursos as c', 'c.id_curso', '=', 'ca.id_curso')
            ->whereRaw('LOWER(TRIM(c.materia)) = ?', ['eta'])
            ->whereIn('ca.id_curso', $courseIds)
            ->select('ca.id_curso_actividad', 'ca.id_curso', 'ca.porcentaje', 'a.porcentaje as porcentaje_base', 'a.actividad')
            ->orderBy('ca.id_curso')->orderBy('ca.id_curso_actividad')->get();
    }

    private function visibleEtaCourseIds(): array
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }
        if (mb_strtolower(trim((string) $user->rol)) === 'administrador') {
            return DB::table('cursos')->whereRaw('LOWER(TRIM(materia)) = ?', ['eta'])->pluck('id_curso')->map(fn ($id) => (int) $id)->all();
        }

        abort_unless(in_array(mb_strtolower(trim((string) $user->rol)), ['docente', 'auxiliar'], true), 403);
        return DB::table('docente_salon')->where('id_usuario', $user->id_usuario)->whereNotNull('id_curso')
            ->pluck('id_curso')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
