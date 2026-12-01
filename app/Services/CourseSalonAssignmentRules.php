<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class CourseSalonAssignmentRules
{
    public function assertAssignableRole(string $role): void
    {
        if (!in_array(mb_strtolower(trim($role)), ['docente', 'auxiliar'], true)) {
            throw ValidationException::withMessages([
                'docente_id' => 'Solo se pueden asignar docentes o auxiliares.',
            ]);
        }
    }

    public function assertSalonsBelongToCourse(array $selectedSalonIds, iterable $courseSalonIds): void
    {
        $selected = array_values(array_unique(array_map('intval', $selectedSalonIds)));
        $available = collect($courseSalonIds)->map(fn ($id) => (int) $id)->unique()->all();
        $notLinked = array_values(array_diff($selected, $available));

        if ($notLinked !== []) {
            throw ValidationException::withMessages([
                'salones' => 'Todos los salones seleccionados deben estar asociados previamente al curso.',
            ]);
        }
    }
}
