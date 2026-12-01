<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Suport;
use Illuminate\Support\Facades\Auth;
use App\Support\VisualMigrationPayload;

class SuportController extends Controller
{
    public function index()
    {
        if (Auth::guard('apoderado')->check()) {
            return request()->boolean('legacy')
                ? view('Apoderado.suport')
                : $this->reactView('apoderado');
        }
        if (Auth::guard('alumno')->check()) {
            return request()->boolean('legacy')
                ? view('Alumno.suport')
                : $this->reactView('alumno');
        }

        $user = Auth::user();

        if ($user && $user->rol === 'administrador') {
            return request()->boolean('legacy')
                ? view('Admin.suport')
                : $this->reactView('admin');
        }

        if ($user && $user->rol === 'docente') {
            return request()->boolean('legacy')
                ? view('Docentes.suport')
                : $this->reactView('docente');
        }

        if ($user && $user->rol === 'auxiliar') {
            return request()->boolean('legacy')
                ? view('Auxiliar.suport')
                : $this->reactView('auxiliar');
        }

        return view('suport');
    }

    private function reactView(string $role)
    {
        return view('react.utility-module', [
            'moduleData' => VisualMigrationPayload::build($role, 'support'),
        ]);
    }
}
