<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\CursoActividad;
use App\Models\Nota;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class GradebookImportService
{
    public function import(UploadedFile $file, int $courseId, int $salonId): array
    {
        if (!DB::table('curso_salon')->where('id_curso', $courseId)->where('id_salon', $salonId)->exists()) {
            return ['errors' => [['sheet' => '—', 'row' => '—', 'column' => '—', 'message' => 'El curso no está asociado al salón.']]];
        }

        $activities = CursoActividad::with('actividad')->where('id_curso', $courseId)->get();
        $students = Alumno::where('id_salon', $salonId)->get();
        if ($activities->isEmpty()) {
            return ['errors' => [['sheet' => '—', 'row' => '—', 'column' => '—', 'message' => 'El curso no tiene actividades asignadas.']]];
        }

        $activitiesByName = [];
        foreach ($activities as $activity) {
            $name = $this->normalize($activity->actividad?->actividad ?? '');
            if ($name !== '') {
                $activitiesByName[$name][] = $activity;
            }
        }

        $workbook = Excel::toArray([], $file);
        $operations = [];
        $errors = [];
        $seenStudents = [];
        $mappedColumns = 0;

        foreach ($workbook as $sheetIndex => $sheet) {
            if (!$this->hasContent($sheet)) {
                continue;
            }

            $sheetName = 'Hoja ' . ($sheetIndex + 1);
            [$headerIndex, $nameColumn] = $this->findHeader($sheet);
            if ($headerIndex === null) {
                $errors[] = $this->error($sheetName, '—', '—', 'No se encontró la columna de alumno/apellidos y nombres.');
                continue;
            }

            $headers = $sheet[$headerIndex] ?? [];
            $columns = [];
            $mappedActivityIds = [];
            foreach ($headers as $columnIndex => $heading) {
                if ($columnIndex <= $nameColumn) {
                    continue;
                }
                $normalized = $this->normalize($heading);
                if (in_array($normalized, ['', 'promedio', 'merito', 'estado', 'n'], true)) {
                    continue;
                }
                $matches = $activitiesByName[$normalized] ?? [];
                if (count($matches) !== 1) {
                    $errors[] = $this->error($sheetName, $headerIndex + 1, $this->columnName($columnIndex), count($matches) > 1
                        ? 'El encabezado coincide con más de una actividad del curso.'
                        : 'La actividad del encabezado no existe en el curso.');
                    continue;
                }
                if (isset($mappedActivityIds[$matches[0]->id_curso_actividad])) {
                    $errors[] = $this->error($sheetName, $headerIndex + 1, $this->columnName($columnIndex), 'La actividad aparece en más de una columna.');
                    continue;
                }
                $mappedActivityIds[$matches[0]->id_curso_actividad] = true;
                $columns[$columnIndex] = $matches[0];
            }
            if ($columns === []) {
                $errors[] = $this->error($sheetName, $headerIndex + 1, '—', 'La hoja no contiene columnas de actividades válidas.');
                continue;
            }
            $mappedColumns += count($columns);

            foreach (array_slice($sheet, $headerIndex + 1, null, true) as $rowIndex => $row) {
                if (!$this->hasContent($row)) {
                    continue;
                }
                $name = trim((string) ($row[$nameColumn] ?? ''));
                if ($name === '') {
                    $errors[] = $this->error($sheetName, $rowIndex + 1, $this->columnName($nameColumn), 'La fila contiene datos, pero no identifica al alumno.');
                    continue;
                }
                if (in_array($this->normalize($name), ['alumno', 'apellidos y nombres', 'apellido y nombre'], true)) {
                    continue;
                }

                $needle = $this->normalize($name);
                $matches = $students->filter(function ($student) use ($needle) {
                    return $needle === $this->normalize($student->apellido . ' ' . $student->nombre)
                        || $needle === $this->normalize($student->nombre . ' ' . $student->apellido);
                })->values();
                if ($matches->count() !== 1) {
                    $errors[] = $this->error($sheetName, $rowIndex + 1, $this->columnName($nameColumn), $matches->isEmpty()
                        ? "No se identificó al alumno: {$name}."
                        : "El nombre del alumno es ambiguo: {$name}.");
                    continue;
                }

                $studentId = (int) $matches[0]->id_alumno;
                if (isset($seenStudents[$studentId])) {
                    $errors[] = $this->error($sheetName, $rowIndex + 1, $this->columnName($nameColumn), 'El alumno aparece más de una vez en el libro.');
                    continue;
                }
                $seenStudents[$studentId] = true;

                foreach ($columns as $columnIndex => $activity) {
                    $raw = $row[$columnIndex] ?? null;
                    if ($raw === null || trim((string) $raw) === '') {
                        $operations[] = ['id_alumno' => $studentId, 'id_curso_actividad' => $activity->id_curso_actividad, 'nota' => null];
                        continue;
                    }

                    $value = trim((string) $raw);
                    if (str_contains($value, ',') && !str_contains($value, '.')) {
                        $value = str_replace(',', '.', $value);
                    }
                    if (!is_numeric($value) || !preg_match('/^\d+(?:\.\d{1,2})?$/', $value) || (float) $value < 0 || (float) $value > 20) {
                        $errors[] = $this->error($sheetName, $rowIndex + 1, $this->columnName($columnIndex), 'La nota debe ser numérica entre 0 y 20, con hasta dos decimales.');
                        continue;
                    }
                    $operations[] = ['id_alumno' => $studentId, 'id_curso_actividad' => $activity->id_curso_actividad, 'nota' => $value];
                }
            }
        }

        if ($mappedColumns === 0 && $errors === []) {
            $errors[] = $this->error('—', '—', '—', 'El libro no contiene hojas con columnas de actividades reconocibles.');
        }
        if ($operations === [] && $errors === []) {
            $errors[] = $this->error('—', '—', '—', 'El libro no contiene filas de alumnos para importar.');
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        DB::transaction(function () use ($operations, $courseId, $salonId) {
            if (!DB::table('curso_salon')->where('id_curso', $courseId)->where('id_salon', $salonId)->lockForUpdate()->first()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['id_curso' => 'La relación curso-salón cambió durante la importación.']);
            }
            $activityIds = collect($operations)->pluck('id_curso_actividad')->unique();
            $studentIds = collect($operations)->pluck('id_alumno')->unique();
            if (DB::table('curso_actividades')->where('id_curso', $courseId)->whereIn('id_curso_actividad', $activityIds)->lockForUpdate()->count() !== $activityIds->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['excel' => 'Una actividad dejó de pertenecer al curso durante la importación.']);
            }
            if (Alumno::where('id_salon', $salonId)->whereIn('id_alumno', $studentIds)->lockForUpdate()->count() !== $studentIds->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['excel' => 'Un alumno dejó de pertenecer al salón durante la importación.']);
            }
            foreach ($operations as $operation) {
                if ($operation['nota'] === null) {
                    Nota::where('id_alumno', $operation['id_alumno'])
                        ->where('id_curso_actividad', $operation['id_curso_actividad'])->delete();
                    continue;
                }
                Nota::updateOrCreate(
                    ['id_alumno' => $operation['id_alumno'], 'id_curso_actividad' => $operation['id_curso_actividad']],
                    ['nota' => $operation['nota']]
                );
            }
        });

        return ['errors' => [], 'written' => count($operations)];
    }

    private function findHeader(array $sheet): array
    {
        foreach ($sheet as $rowIndex => $row) {
            foreach ($row as $columnIndex => $cell) {
                if (in_array($this->normalize($cell), ['apellidos y nombres', 'alumno', 'apellido y nombre'], true)) {
                    return [$rowIndex, $columnIndex];
                }
            }
        }
        return [null, null];
    }

    private function normalize(mixed $value): string
    {
        $value = Str::ascii(trim((string) $value));
        return preg_replace('/\s+/', ' ', mb_strtolower($value));
    }

    private function hasContent(mixed $row): bool
    {
        if (!is_array($row)) {
            return trim((string) $row) !== '';
        }
        foreach ($row as $value) {
            if (is_array($value)) {
                if ($this->hasContent($value)) {
                    return true;
                }
                continue;
            }
            if ($value !== null && trim(is_scalar($value) ? (string) $value : '') !== '') {
                return true;
            }
        }
        return false;
    }

    private function error(string $sheet, int|string $row, int|string $column, string $message): array
    {
        return compact('sheet', 'row', 'column', 'message');
    }

    private function columnName(int $zeroBased): string
    {
        $column = '';
        for ($number = $zeroBased + 1; $number > 0; $number = intdiv($number - 1, 26)) {
            $column = chr(65 + (($number - 1) % 26)) . $column;
        }
        return $column;
    }
}
