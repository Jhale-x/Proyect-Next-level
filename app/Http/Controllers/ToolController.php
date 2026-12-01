<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\VisualMigrationPayload;

class ToolController extends Controller
{
    public function index()
    {
        if (Auth::guard('apoderado')->check()) {
            return request()->boolean('legacy')
                ? view('Apoderado.tools')
                : $this->reactView('apoderado');
        }

        if (Auth::guard('alumno')->check()) {
            return request()->boolean('legacy')
                ? view('Alumno.tools')
                : $this->reactView('alumno');
        }
        
        $user = Auth::user();
        if ($user && $user->rol === 'administrador') {
            return request()->boolean('legacy')
                ? view('Admin.tools')
                : $this->reactView('admin');
        }

        if ($user && $user->rol === 'docente') {
            return request()->boolean('legacy')
                ? view('Docentes.tools')
                : $this->reactView('docente');
        }

        return request()->boolean('legacy')
            ? view('Auxiliar.tools')
            : $this->reactView('auxiliar');
    }

    private function reactView(string $role)
    {
        return view('react.utility-module', [
            'moduleData' => VisualMigrationPayload::build($role, 'tools'),
        ]);
    }
}
