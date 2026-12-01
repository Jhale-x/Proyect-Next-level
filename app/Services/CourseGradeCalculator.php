<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Single source of truth for course grade status and averages.
 * Notes are handled as integer hundredths and weights as integer percentages.
 */
class CourseGradeCalculator
{
    public const INVALID_PERCENTAGES = 'PORCENTAJES_INVALIDOS';
    public const NO_GRADES = 'SIN_CALIFICACIONES';
    public const PROVISIONAL = 'PROVISIONAL';
    public const DEFINITIVE = 'DEFINITIVO';

    /** @param iterable<array|object> $activities @param iterable<array|object> $notes */
    public function calculate(iterable $activities, iterable $notes): array
    {
        $activities = collect($activities)
            ->filter(fn ($activity) => !$this->isCalculatedMarker($activity))
            ->values();

        $totalWeight = 0;
        $weightsValid = $activities->isNotEmpty();
        foreach ($activities as $activity) {
            $weight = $this->effectivePercentage($activity);
            if (!is_numeric($weight) || (float) (int) $weight !== (float) $weight || (int) $weight < 0 || (int) $weight > 100) {
                $weightsValid = false;
                continue;
            }
            $totalWeight += (int) $weight;
        }

        if (!$weightsValid || $totalWeight !== 100) {
            return $this->result(self::INVALID_PERCENTAGES, null, $totalWeight, $activities->count(), 0);
        }

        $notesByActivity = [];
        foreach ($notes as $note) {
            $activityId = data_get($note, 'id_curso_actividad');
            if ($activityId === null) {
                continue;
            }
            $notesByActivity[(string) $activityId] = data_get($note, 'nota');
        }

        $weightedCents = 0;
        $gradedWeight = 0;
        $gradedCount = 0;
        foreach ($activities as $activity) {
            $activityId = data_get($activity, 'id_curso_actividad');
            $key = (string) $activityId;
            if (!array_key_exists($key, $notesByActivity) || $notesByActivity[$key] === null || $notesByActivity[$key] === '') {
                continue;
            }

            $gradeCents = $this->toCents($notesByActivity[$key]);
            if ($gradeCents < 0 || $gradeCents > 2000) {
                throw new InvalidArgumentException('La nota debe estar entre 0 y 20.');
            }

            $weight = (int) $this->effectivePercentage($activity);
            $weightedCents += $gradeCents * $weight;
            $gradedWeight += $weight;
            $gradedCount++;
        }

        if ($gradedCount === 0) {
            return $this->result(self::NO_GRADES, null, $totalWeight, $activities->count(), 0);
        }

        $status = $gradedCount === $activities->count() ? self::DEFINITIVE : self::PROVISIONAL;
        if ($gradedWeight === 0) {
            return $this->result($status, null, $totalWeight, $activities->count(), $gradedCount);
        }
        $denominator = $status === self::DEFINITIVE ? 100 : $gradedWeight;
        $averageCents = $this->roundHalfUp($weightedCents, $denominator);

        return $this->result($status, $averageCents, $totalWeight, $activities->count(), $gradedCount);
    }

    /**
     * Course-level weights take precedence. The base activity weight is the
     * schema-defined fallback for legacy rows whose course weight is NULL.
     */
    public function effectivePercentage(array|object $activity): mixed
    {
        $coursePercentage = data_get($activity, 'porcentaje');
        if ($coursePercentage !== null) {
            return $coursePercentage;
        }

        return data_get($activity, 'actividad.porcentaje')
            ?? data_get($activity, 'porcentaje_base');
    }

    public function isCalculatedMarker(array|object $activity): bool
    {
        $name = data_get($activity, 'actividad.actividad')
            ?? data_get($activity, 'actividad')
            ?? data_get($activity, 'nombre')
            ?? data_get($activity, 'titulo')
            ?? '';

        return mb_strtolower(trim((string) $name)) === 'promedio';
    }

    public function aggregateStudents(iterable $results): array
    {
        $results = collect($results)->values();
        if ($results->contains(fn ($result) => ($result['estado_promedio'] ?? null) === self::INVALID_PERCENTAGES)) {
            return $this->result(self::INVALID_PERCENTAGES, null, 0, 0, 0);
        }

        $graded = $results->filter(fn ($result) => isset($result['promedio']));
        if ($graded->isEmpty()) {
            return $this->result(self::NO_GRADES, null, 100, 0, 0);
        }

        $sumCents = $graded->sum(fn ($result) => $this->toCents((string) $result['promedio']));
        $averageCents = $this->roundHalfUp($sumCents, $graded->count());
        $status = $results->contains(fn ($result) => in_array($result['estado_promedio'] ?? null, [self::PROVISIONAL, self::NO_GRADES], true))
            ? self::PROVISIONAL
            : self::DEFINITIVE;

        return $this->result($status, $averageCents, 100, $results->count(), $graded->count());
    }

    private function result(string $status, ?int $averageCents, int $totalWeight, int $activityCount, int $gradedCount): array
    {
        return [
            'estado_promedio' => $status,
            'promedio' => $averageCents === null ? null : $this->formatCents($averageCents),
            'porcentaje_total' => $totalWeight,
            'actividades_calificables' => $activityCount,
            'actividades_calificadas' => $gradedCount,
            'actividades_pendientes' => max(0, $activityCount - $gradedCount),
        ];
    }

    private function toCents(mixed $value): int
    {
        $value = trim((string) $value);
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('La nota debe ser numérica y admitir hasta dos decimales.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatCents(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function roundHalfUp(int $numerator, int $denominator): int
    {
        $whole = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;
        return $whole + (($remainder * 2) >= $denominator ? 1 : 0);
    }
}
