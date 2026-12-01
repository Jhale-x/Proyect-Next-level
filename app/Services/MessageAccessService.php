<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\CursoSalon;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MessageAccessService
{
    public function actor(Request $request): array
    {
        if ($request->routeIs('alumno.*')) {
            $alumno = Auth::guard('alumno')->user();
            abort_unless($alumno, 403);

            return ['type' => 'alumno', 'role' => 'alumno', 'id' => (int) $alumno->id_alumno];
        }

        $user = Auth::guard('web')->user();
        abort_unless($user, 403);
        $role = mb_strtolower(trim((string) $user->rol));
        abort_unless(in_array($role, ['administrador', 'docente', 'auxiliar'], true), 403);

        return ['type' => 'user', 'role' => $role, 'id' => (int) $user->id_usuario];
    }

    public function context(int $courseSalonId): CursoSalon
    {
        return CursoSalon::query()->findOrFail($courseSalonId);
    }

    public function authorizeContext(array $actor, CursoSalon $context): void
    {
        if ($actor['role'] === 'administrador') {
            return;
        }

        if ($actor['type'] === 'alumno') {
            $allowed = Alumno::query()->whereKey($actor['id'])
                ->where('id_salon', $context->id_salon)->exists();
            abort_unless($allowed, 403);
            return;
        }

        $allowed = DB::table('docente_salon')
            ->where('id_usuario', $actor['id'])
            ->where('id_curso', $context->id_curso)
            ->where('id_salon', $context->id_salon)
            ->exists();

        abort_unless($allowed, 403);
    }

    public function canContact(array $actor, CursoSalon $context, string $recipientType, int $recipientId): bool
    {
        if ($recipientType === 'alumno') {
            if (!Alumno::query()->whereKey($recipientId)->exists()) {
                return false;
            }
            if ($actor['role'] === 'administrador') {
                return true;
            }
            return $actor['type'] === 'user'
                && in_array($actor['role'], ['docente', 'auxiliar'], true)
                && (int) Alumno::query()->whereKey($recipientId)->value('id_salon') === (int) $context->id_salon;
        }

        if ($recipientType !== 'user') {
            return false;
        }

        $recipient = User::query()->whereKey($recipientId)->first(['id_usuario', 'rol']);
        if (!$recipient) {
            return false;
        }

        $role = mb_strtolower(trim((string) $recipient->rol));
        if ($actor['role'] === 'administrador') {
            return in_array($role, ['administrador', 'docente', 'auxiliar'], true);
        }

        if ($role === 'administrador') {
            return in_array($actor['role'], ['docente', 'auxiliar'], true);
        }

        $allowedRole = match ($actor['role']) {
            'docente' => 'auxiliar',
            'auxiliar' => 'docente',
            'alumno' => in_array($role, ['docente', 'auxiliar'], true) ? $role : null,
            default => null,
        };

        if ($allowedRole === null || $role !== $allowedRole) {
            return false;
        }

        return DB::table('docente_salon')
            ->where('id_usuario', $recipientId)
            ->where('id_curso', $context->id_curso)
            ->where('id_salon', $context->id_salon)
            ->exists();
    }

    public function assertCanContact(array $actor, CursoSalon $context, string $recipientType, int $recipientId): void
    {
        abort_unless($this->canContact($actor, $context, $recipientType, $recipientId), 403);
    }

    public function recipients(array $actor, CursoSalon $context, ?string $search = null)
    {
        $this->authorizeContext($actor, $context);
        $staffRoles = match ($actor['role']) {
            'administrador' => ['administrador', 'docente', 'auxiliar'],
            'docente' => ['administrador', 'auxiliar'],
            'auxiliar' => ['administrador', 'docente'],
            'alumno' => ['docente', 'auxiliar'],
            default => [],
        };

        $staffQuery = User::query()->select('users.id_usuario as id', 'users.nombre', 'users.apellido', 'users.rol')
            ->whereIn(DB::raw('LOWER(TRIM(users.rol))'), $staffRoles);

        if ($actor['role'] === 'administrador') {
            // The administrator can choose any staff recipient institution-wide.
        } else {
            $staffQuery->where(function (Builder $query) use ($actor, $context) {
                if (in_array($actor['role'], ['docente', 'auxiliar'], true)) {
                    $query->whereRaw('LOWER(TRIM(users.rol)) = ?', ['administrador'])
                        ->orWhereExists(function ($assignment) use ($context) {
                            $assignment->selectRaw('1')->from('docente_salon as ds')
                                ->whereColumn('ds.id_usuario', 'users.id_usuario')
                                ->where('ds.id_curso', $context->id_curso)
                                ->where('ds.id_salon', $context->id_salon);
                        });
                } else {
                    $query->whereExists(function ($assignment) use ($context) {
                        $assignment->selectRaw('1')->from('docente_salon as ds')
                            ->whereColumn('ds.id_usuario', 'users.id_usuario')
                            ->where('ds.id_curso', $context->id_curso)
                            ->where('ds.id_salon', $context->id_salon);
                    });
                }
            });
        }

        $this->applySearch($staffQuery, $search, 'users');
        $staff = $staffQuery->get()->map(fn ($user) => [
            'id' => (int) $user->id,
            'nombre' => trim($user->nombre . ' ' . $user->apellido),
            'rol' => mb_strtolower(trim((string) $user->rol)),
            'tipo' => 'user',
        ]);

        $students = collect();
        if ($actor['role'] !== 'alumno') {
            $studentQuery = Alumno::query()->select('id_alumno as id', 'nombre', 'apellido')
                ->where('id_salon', $context->id_salon);
            $this->applySearch($studentQuery, $search, 'alumnos');
            $students = $studentQuery->get()->map(fn ($student) => [
                'id' => (int) $student->id,
                'nombre' => trim($student->nombre . ' ' . $student->apellido),
                'rol' => 'alumno',
                'tipo' => 'alumno',
            ]);
        }

        return $staff->concat($students)->unique(fn ($recipient) => $recipient['tipo'] . ':' . $recipient['id'])
            ->sortBy(fn ($recipient) => mb_strtolower($recipient['nombre']))->values();
    }

    public function applySearch(Builder $query, ?string $search, string $table): void
    {
        $search = trim((string) $search);
        if ($search === '') {
            return;
        }

        $query->where(function (Builder $nameQuery) use ($search, $table) {
            $nameQuery->where($table . '.nombre', 'like', '%' . $search . '%')
                ->orWhere($table . '.apellido', 'like', '%' . $search . '%');
        });
    }
}
