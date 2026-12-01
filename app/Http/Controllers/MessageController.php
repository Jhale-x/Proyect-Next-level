<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use App\Models\Message;
use App\Models\Course;
use App\Models\User;
use App\Models\CursoSalon;
use App\Models\Alumno;
use App\Services\MessageAccessService;

class MessageController extends Controller
{

    // =====================================================
    // 🔴 ADMIN SECTION
    // =====================================================

    // =====================================================
    // 🔴 ADMIN - PANTALLA PRINCIPAL (INBOX POR CURSO)
    // =====================================================
    public function adminIndex()
    {
        // Trae cursos para el panel principal
        $cursos = Course::all();

        if (!request()->boolean('legacy')) {
            $pageData = \App\Support\VisualMigrationPayload::build('admin', 'admin-messages');
            $pageData['courses'] = $cursos->map(fn ($course) => ['id' => $course->id_curso, 'name' => $course->materia])->values();
            $pageData['messagesEndpoints'] = [
                'base' => url('/admin/messages'),
                'reply' => route('admin.messages.responder'),
            ];
            return view('react.utility-module', ['moduleData' => $pageData]);
        }

        return view('Admin.messages', compact('cursos'));
    }

    // =====================================================
    // 🔴 ADMIN - LISTA DE CONVERSACIONES POR CURSO
    // =====================================================
    public function adminInboxCurso(int $id_curso)
    {
        // Trae últimos mensajes agrupados por usuario
        return Message::with(['emisorUsuario', 'emisorAlumno'])
            ->where('id_curso', $id_curso)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($msg) {
                // agrupa por usuario que participa
                return $msg->id_emisor_usuario ?? $msg->id_emisor_alumno;
            })
            ->map(function ($mensajes, $userId) {

                $last = $mensajes->first();

                return [
                    'user_id' => $userId,
                    'curso' => $last->id_curso,
                    'nombre_usuario' => optional($last->emisorUsuario)->nombre
                        ?? optional($last->emisorAlumno)->nombre,
                    'ultimo_mensaje' => $last->contenido,
                    'fecha' => $last->created_at->format('d/m H:i'),
                ];
            })
            ->values();
    }

    // =====================================================
    // 🔴 ADMIN - CHAT COMPLETO (CONVERSACIÓN)
    // =====================================================
    public function adminChat(int $id_usuario, int $id_curso)
    {
        return Message::where('id_curso', $id_curso)
            ->where(function ($q) use ($id_usuario) {
                $q->where('id_emisor_usuario', $id_usuario)
                    ->orWhere('id_receptor_usuario', $id_usuario);
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($m) {

                return [
                    'id' => $m->id,
                    'contenido' => $m->contenido,
                    'fecha' => $m->created_at->format('H:i'),
                    'emisor' => $m->id_emisor_usuario ? 'user' : 'alumno'
                ];
            });
    }

    // =====================================================
    // 🔴 ADMIN - ENVIAR MENSAJE
    // =====================================================
    public function adminSendMessage(Request $request)
    {
        Message::create([
            'id_curso' => $request->id_curso,
            'id_emisor_usuario' => Auth::user()?->id_usuario,
            'id_receptor_usuario' => $request->id_receptor,
            'contenido' => $request->contenido,
        ]);

        return response()->json(['ok' => true]);
    }

    // =====================================================
    // 🔴 ADMIN - BUSCAR USUARIOS (NUEVO MENSAJE MODAL)
    // =====================================================
    public function adminBuscarUsuarios(Request $request)
    {
        $q = $request->q;

        return User::where('nombre', 'like', "%$q%")
            ->orWhere('apellido', 'like', "%$q%")
            ->limit(10)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id_usuario,
                    'nombre' => $u->nombre . ' ' . $u->apellido,
                ];
            });
    }

    public function adminCursosSalon(int $id_curso)
    {
        return $this->salonesCurso($id_curso);
    }

    public function adminConversaciones(int $idSalon)
    {
        return $this->conversaciones($idSalon);
    }


    public function adminStoreAjax(Request $request)
    {
        return $this->storeAjax($request);
    }

    public function cursosAdmin()
    {
        return Course::select('id_curso', 'materia')->get();
    }

    // =====================================================
    // 🟣 DOCENTE SECTION
    // =====================================================
    public function docenteIndex()
    {
        $user = Auth::user();

        $cursos = DB::table('cursos')
            ->join('docente_salon', 'cursos.id_curso', '=', 'docente_salon.id_curso')
            ->where('docente_salon.id_usuario', $user->id_usuario)
            ->select('cursos.*')
            ->distinct()
            ->get();

        return view('Docentes.messages', compact('cursos'));
    }

    public function docenteChat(int $id_curso)
    {
        return Message::where('id_curso', $id_curso)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function docenteInboxCurso(int $id_curso)
    {
        // Trae últimos mensajes agrupados por usuario
        return Message::with(['emisorUsuario', 'emisorAlumno'])
            ->where('id_curso', $id_curso)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($msg) {
                // agrupa por usuario que participa
                return $msg->id_emisor_usuario ?? $msg->id_emisor_alumno;
            })
            ->map(function ($mensajes, $userId) {

                $last = $mensajes->first();

                return [
                    'user_id' => $userId,
                    'curso' => $last->id_curso,
                    'nombre_usuario' => optional($last->emisorUsuario)->nombre
                        ?? optional($last->emisorAlumno)->nombre,
                    'ultimo_mensaje' => $last->contenido,
                    'fecha' => $last->created_at->format('d/m H:i'),
                ];
            })
            ->values();
    }

    public function docenteSendMessage(Request $request)
    {
        Message::create([
            'id_curso' => $request->id_curso,
            'id_emisor_usuario' => Auth::user()?->id_usuario,
            'id_receptor_usuario' => $request->id_receptor,
            'contenido' => $request->contenido,
        ]);

        return response()->json(['ok' => true]);
    }

    public function docenteBuscarUsuarios(Request $request)
    {
        $q = $request->q;

        return User::where('nombre', 'like', "%$q%")
            ->orWhere('apellido', 'like', "%$q%")
            ->limit(10)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id_usuario,
                    'nombre' => $u->nombre . ' ' . $u->apellido,
                ];
            });
    }

    public function docenteCursosSalon(int $id_curso)
    {
        return $this->salonesCurso($id_curso);
    }

    public function docenteConversaciones(int $idSalon)
    {
        return $this->conversaciones($idSalon);
    }


    public function docenteStoreAjax(Request $request)
    {
        return $this->storeAjax($request);
    }

    public function cursosDocente()
    {
        $user = Auth::guard('web')->user();

        return Course::query()->whereIn('id_curso', function ($query) use ($user) {
            $query->select('id_curso')->from('docente_salon')->where('id_usuario', $user->id_usuario);
        })->select('id_curso', 'materia')->orderBy('materia')->get();
    }

    // =====================================================
    // 🟠 AUXILIAR SECTION
    // =====================================================

    public function auxiliarIndex()
    {
        $user = Auth::user();

        $cursos = DB::table('cursos')
            ->join('docente_salon', 'cursos.id_curso', '=', 'docente_salon.id_curso')
            ->where('docente_salon.id_usuario', $user->id_usuario)
            ->select('cursos.*')
            ->distinct()
            ->get();

        return view('Auxiliar.messages', compact('cursos'));
    }

    public function auxiliarChat(int $id_curso)
    {
        return Message::where('id_curso', $id_curso)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function auxiliarInboxCurso(int $id_curso)
    {
        // Trae últimos mensajes agrupados por usuario
        return Message::with(['emisorUsuario', 'emisorAlumno'])
            ->where('id_curso', $id_curso)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($msg) {
                // agrupa por usuario que participa
                return $msg->id_emisor_usuario ?? $msg->id_emisor_alumno;
            })
            ->map(function ($mensajes, $userId) {

                $last = $mensajes->first();

                return [
                    'user_id' => $userId,
                    'curso' => $last->id_curso,
                    'nombre_usuario' => optional($last->emisorUsuario)->nombre
                        ?? optional($last->emisorAlumno)->nombre,
                    'ultimo_mensaje' => $last->contenido,
                    'fecha' => $last->created_at->format('d/m H:i'),
                ];
            })
            ->values();
    }

    public function auxiliarSendMessage(Request $request)
    {
        Message::create([
            'id_curso' => $request->id_curso,
            'id_emisor_usuario' => Auth::user()?->id_usuario,
            'id_receptor_usuario' => $request->id_receptor,
            'contenido' => $request->contenido,
        ]);

        return response()->json(['ok' => true]);
    }

    public function auxiliarBuscarUsuarios(Request $request)
    {
        $q = $request->q;

        return User::where('nombre', 'like', "%$q%")
            ->orWhere('apellido', 'like', "%$q%")
            ->limit(10)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id_usuario,
                    'nombre' => $u->nombre . ' ' . $u->apellido,
                ];
            });
    }

    public function auxiliarCursosSalon(int $id_curso)
    {
        return $this->salonesCurso($id_curso);
    }

    public function auxiliarConversaciones(int $idSalon)
    {
        return $this->conversaciones($idSalon);
    }


    public function auxiliarStoreAjax(Request $request)
    {
        return $this->storeAjax($request);
    }

    public function cursosAuxiliar()
    {
        $user = Auth::guard('web')->user();

        return Course::query()->whereIn('id_curso', function ($query) use ($user) {
            $query->select('id_curso')->from('docente_salon')->where('id_usuario', $user->id_usuario);
        })->select('id_curso', 'materia')->orderBy('materia')->get();
    }

    // =====================================================
    // 🟢 ALUMNO SECTION
    // =====================================================

    public function alumnoIndex()
    {
        $alumno = Auth::guard('alumno')->user();

        $cursos = DB::table('curso_salon')
            ->join('cursos', 'curso_salon.id_curso', '=', 'cursos.id_curso')
            ->where('curso_salon.id_salon', $alumno->id_salon)
            ->select('cursos.*')
            ->distinct()
            ->get();

        return view('Alumno.messages', compact('cursos'));
    }

    public function alumnoChat(int $id_curso)
    {
        return Message::where('id_curso', $id_curso)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function alumnoInboxCurso(int $id_curso)
    {
        // Trae últimos mensajes agrupados por usuario
        return Message::with(['emisorUsuario', 'emisorAlumno'])
            ->where('id_curso', $id_curso)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($msg) {
                // agrupa por usuario que participa
                return $msg->id_emisor_usuario ?? $msg->id_emisor_alumno;
            })
            ->map(function ($mensajes, $userId) {

                $last = $mensajes->first();

                return [
                    'user_id' => $userId,
                    'curso' => $last->id_curso,
                    'nombre_usuario' => optional($last->emisorUsuario)->nombre
                        ?? optional($last->emisorAlumno)->nombre,
                    'ultimo_mensaje' => $last->contenido,
                    'fecha' => $last->created_at->format('d/m H:i'),
                ];
            })
            ->values();
    }

    public function alumnoSendMessage(Request $request)
    {
        Message::create([
            'id_curso' => $request->id_curso,
            'id_emisor_usuario' => Auth::user()?->id_usuario,
            'id_receptor_usuario' => $request->id_receptor,
            'contenido' => $request->contenido,
        ]);

        return response()->json(['ok' => true]);
    }

    public function alumnoBuscarUsuarios(Request $request)
    {
        $q = $request->q;

        return User::where('nombre', 'like', "%$q%")
            ->orWhere('apellido', 'like', "%$q%")
            ->limit(10)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id_usuario,
                    'nombre' => $u->nombre . ' ' . $u->apellido,
                ];
            });
    }

    public function alumnoCursosSalon(int $id_curso)
    {
        return $this->salonesCurso($id_curso);
    }

    public function alumnoConversaciones(int $idSalon)
    {
        return $this->conversaciones($idSalon);
    }


    public function alumnoStoreAjax(Request $request)
    {
        return $this->storeAjax($request);
    }

    public function cursosAlumno()
    {
        $alumno = Auth::guard('alumno')->user();

        return DB::table('curso_salon')
            ->join('cursos', 'curso_salon.id_curso', '=', 'cursos.id_curso')
            ->where('curso_salon.id_salon', $alumno->id_salon)
            ->select('cursos.id_curso', 'cursos.materia')
            ->distinct()
            ->get();
    }

    // =====================================================
    // 📚 CURSOS DEL ALUMNO (SIDEBAR / GRID)
    // =====================================================

    public function usuariosSalon(int $idCursoSalon, Request $request, MessageAccessService $access)
    {
        $actor = $access->actor($request);
        $context = $access->context($idCursoSalon);

        return response()->json($access->recipients($actor, $context, $request->query('q')));
    }

    // public function cursosAlumno()
    // {
    //     $alumno = Auth::guard('alumno')->user();

    //     return DB::table('cursos as c')
    //         ->join('curso_salon as cs', 'cs.id_curso', '=', 'c.id_curso')
    //         ->where('cs.id_salon', $alumno->id_salon)
    //         ->select('c.id_curso', 'c.materia')
    //         ->distinct()
    //         ->get();
    // }
    // public function alumnoChat(int $id_curso)
    // {
    //     $alumno = auth()->guard('alumno')->user();

    //     return Message::where('id_curso', $id_curso)
    //         ->where(function ($q) use ($alumno) {
    //             $q->where('id_emisor_alumno', $alumno->id_alumno)
    //                 ->orWhere('id_receptor_alumno', $alumno->id_alumno);
    //         })
    //         ->orderBy('created_at', 'asc')
    //         ->get();
    // }

    // =====================================================
    // 💬 INBOX (CONVERSACIONES REALES)
    // =====================================================

    public function inboxAlumno()
    {
        $alumno = Auth::guard('alumno')->user();

        $mensajes = Message::where(function ($q) use ($alumno) {
            $q->where('id_emisor_alumno', $alumno->id_alumno)
                ->orWhere('id_receptor_alumno', $alumno->id_alumno);
        })
            ->whereNotNull('id_emisor_usuario')
            ->orWhereNotNull('id_receptor_usuario')
            ->orderBy('created_at', 'desc')
            ->get();

        $grouped = $mensajes->groupBy(function ($m) use ($alumno) {

            return $m->id_emisor_usuario == null
                ? $m->id_receptor_usuario
                : $m->id_emisor_usuario;
        });

        return $grouped->map(function ($msgs, $userId) {

            $last = $msgs->first();
            $user = User::find($userId);

            return [
                'id_usuario' => $userId,
                'nombre' => $user?->nombre . ' ' . $user?->apellido,
                'ultimo_mensaje' => $last->contenido,
                'fecha' => $last->created_at->format('H:i')
            ];
        })->values();
    }

    // =====================================================
    // 💬 CHAT PRIVADO (2 PERSONAS)
    // =====================================================

    public function chatPrivateAlumno(int $id_usuario)
    {
        $alumno = Auth::guard('alumno')->user();

        $mensajes = Message::where(function ($q) use ($alumno, $id_usuario) {

            $q->where('id_emisor_alumno', $alumno->id_alumno)
                ->where('id_receptor_usuario', $id_usuario);
        })
            ->orWhere(function ($q) use ($alumno, $id_usuario) {

                $q->where('id_emisor_usuario', $id_usuario)
                    ->where('id_receptor_alumno', $alumno->id_alumno);
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($m) use ($alumno) {

                return [
                    'contenido' => $m->contenido,
                    'fecha' => $m->created_at->format('H:i'),
                    'es_mio' => $m->id_emisor_alumno == $alumno->id_alumno,
                    'nombre' => $m->emisor_tipo === 'alumno'
                        ? 'Yo'
                        : optional($m->emisorUsuario)->nombre
                ];
            });

        return response()->json($mensajes);
    }

    // =====================================================
    // 📤 ENVIAR MENSAJE (ALUMNO)
    // =====================================================

    public function storeAlumno(Request $request)
    {
        $alumno = Auth::guard('alumno')->user();

        $request->validate([
            'contenido' => 'required|string',
            'id_receptor_usuario' => 'required|integer',
            'id_curso' => 'nullable|integer',
        ]);

        Message::create([
            'id_emisor_alumno' => $alumno->id_alumno,
            'emisor_tipo' => 'alumno',
            'id_receptor_usuario' => $request->id_receptor_usuario,
            'id_emisor_usuario' => null,
            'contenido' => $request->contenido,
            'id_curso' => $request->id_curso,
        ]);

        return response()->json(['status' => 'success']);
    }

    // =====================================================
    // 🔥 SHARED CORE (USADO POR TODOS)
    // =====================================================

    private function buildChatQuery(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query
            ->with(['emisorUsuario', 'emisorAlumno'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($m) {

                $emisorId = $m->emisor_tipo === 'alumno'
                    ? $m->id_emisor_alumno
                    : $m->id_emisor_usuario;

                $nombre = $m->emisor_tipo === 'alumno'
                    ? trim(optional($m->emisorAlumno)->nombre . ' ' . optional($m->emisorAlumno)->apellido)
                    : trim(optional($m->emisorUsuario)->nombre . ' ' . optional($m->emisorUsuario)->apellido);

                return [
                    'id' => $m->id,
                    'contenido' => $m->contenido,
                    'fecha' => $m->created_at->format('H:i'),
                    'emisor' => [
                        'id' => $emisorId,
                        'name' => $nombre ?: 'Desconocido',
                        'tipo' => $m->emisor_tipo,
                    ]
                ];
            });
    }

    public function salonesCurso(int $id_curso, Request $request, MessageAccessService $access)
    {
        $actor = $access->actor($request);
        $query = CursoSalon::with(['salon.grado', 'salon.seccion'])->where('id_curso', $id_curso);

        if ($actor['role'] === 'alumno') {
            $salonId = Alumno::query()->whereKey($actor['id'])->value('id_salon');
            $query->where('id_salon', $salonId);
        } elseif ($actor['role'] !== 'administrador') {
            $query->whereExists(function ($assignment) use ($actor) {
                $assignment->selectRaw('1')->from('docente_salon as ds')
                    ->whereColumn('ds.id_curso', 'curso_salon.id_curso')
                    ->whereColumn('ds.id_salon', 'curso_salon.id_salon')
                    ->where('ds.id_usuario', $actor['id']);
            });
        }

        return response()->json($query->get()->map(fn ($item) => [
            'id_curso_salon' => $item->id_curso_salon,
            'salon' => [
                'grado' => optional($item->salon->grado)->grado ?? 'N/A',
                'seccion' => optional($item->salon->seccion)->seccion ?? 'N/A',
            ],
        ]));
    }

    public function conversaciones(int $idCursoSalon, Request $request, MessageAccessService $access)
    {
        $actor = $access->actor($request);
        $context = $access->context($idCursoSalon);
        $access->authorizeContext($actor, $context);

        $query = Message::query()
            ->where('id_curso_salon', $context->id_curso_salon)
            ->where('id_curso', $context->id_curso);

        if ($actor['type'] === 'alumno') {
            $query->where(function ($messages) use ($actor) {
                $messages->where('id_emisor_alumno', $actor['id'])
                    ->orWhere('id_receptor_alumno', $actor['id']);
            });
        } else {
            $query->where(function ($messages) use ($actor) {
                $messages->where('id_emisor_usuario', $actor['id'])
                    ->orWhere('id_receptor_usuario', $actor['id']);
            });
        }

        $messages = $query->orderByDesc('created_at')->get();
        $userIds = $messages->flatMap(fn ($message) => [$message->id_emisor_usuario, $message->id_receptor_usuario])
            ->filter()->unique()->values();
        $studentIds = $messages->flatMap(fn ($message) => [$message->id_emisor_alumno, $message->id_receptor_alumno])
            ->filter()->unique()->values();
        $users = User::query()->whereIn('id_usuario', $userIds)->get(['id_usuario', 'nombre', 'apellido', 'rol'])->keyBy('id_usuario');
        $students = Alumno::query()->whereIn('id_alumno', $studentIds)->get(['id_alumno', 'nombre', 'apellido'])->keyBy('id_alumno');

        $threads = [];
        foreach ($messages as $message) {
            $actorIsSender = $actor['type'] === 'alumno'
                ? (int) $message->id_emisor_alumno === $actor['id']
                : (int) $message->id_emisor_usuario === $actor['id'];

            if ($actorIsSender) {
                $recipientType = $message->id_receptor_alumno ? 'alumno' : ($message->id_receptor_usuario ? 'user' : null);
                $recipientId = $message->id_receptor_alumno ?: $message->id_receptor_usuario;
            } else {
                $recipientType = $message->id_emisor_alumno ? 'alumno' : ($message->id_emisor_usuario ? 'user' : null);
                $recipientId = $message->id_emisor_alumno ?: $message->id_emisor_usuario;
            }

            if (!$recipientType || !$recipientId
                || !$access->canContact($actor, $context, $recipientType, (int) $recipientId)) {
                continue;
            }

            $participant = $recipientType === 'alumno' ? $students->get($recipientId) : $users->get($recipientId);
            if (!$participant) {
                continue;
            }

            $threads[$recipientType . ':' . $recipientId] ??= [
                'id' => (int) $recipientId,
                'tipo' => $recipientType,
                'nombre' => trim($participant->nombre . ' ' . $participant->apellido),
                'contenido' => $message->contenido,
                'fecha' => $message->created_at?->format('d/m H:i') ?? '',
            ];
        }

        return response()->json(array_values($threads));
    }

    public function chat(Request $request, int $idCursoSalon, MessageAccessService $access)
    {
        $validated = $request->validate([
            'tipo' => 'required|in:user,alumno',
            'usuario' => 'required|integer|min:1',
        ]);
        $actor = $access->actor($request);
        $context = $access->context($idCursoSalon);
        $access->authorizeContext($actor, $context);
        $recipientType = $validated['tipo'];
        $recipientId = (int) $validated['usuario'];
        $access->assertCanContact($actor, $context, $recipientType, $recipientId);

        $query = Message::query()
            ->where('id_curso_salon', $context->id_curso_salon)
            ->where('id_curso', $context->id_curso)
            ->where(function ($messages) use ($actor, $recipientType, $recipientId) {
                if ($actor['type'] === 'alumno') {
                    $messages->where(function ($pair) use ($actor, $recipientId) {
                        $pair->where('id_emisor_alumno', $actor['id'])
                            ->where('id_receptor_usuario', $recipientId);
                    })->orWhere(function ($pair) use ($actor, $recipientId) {
                        $pair->where('id_emisor_usuario', $recipientId)
                            ->where('id_receptor_alumno', $actor['id']);
                    });
                    return;
                }

                if ($recipientType === 'alumno') {
                    $messages->where(function ($pair) use ($actor, $recipientId) {
                        $pair->where('id_emisor_usuario', $actor['id'])
                            ->where('id_receptor_alumno', $recipientId);
                    })->orWhere(function ($pair) use ($actor, $recipientId) {
                        $pair->where('id_emisor_alumno', $recipientId)
                            ->where('id_receptor_usuario', $actor['id']);
                    });
                    return;
                }

                $messages->where(function ($pair) use ($actor, $recipientId) {
                    $pair->where('id_emisor_usuario', $actor['id'])
                        ->where('id_receptor_usuario', $recipientId);
                })->orWhere(function ($pair) use ($actor, $recipientId) {
                    $pair->where('id_emisor_usuario', $recipientId)
                        ->where('id_receptor_usuario', $actor['id']);
                });
            });

        return response()->json($this->buildChatQuery($query));
    }
    public function buscarUsuarios(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
            'q' => 'nullable|string|max:100',
        ]);
        $actor = $access->actor($request);
        $context = $access->context((int) $validated['id_curso_salon']);

        return response()->json($access->recipients($actor, $context, $validated['q'] ?? null));
    }

    public function buscarAlumnos(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
            'q' => 'nullable|string|max:100',
        ]);
        $actor = $access->actor($request);
        $context = $access->context((int) $validated['id_curso_salon']);

        return response()->json($access->recipients($actor, $context, $validated['q'] ?? null)
            ->where('tipo', 'alumno')->values());
    }

    public function storeAjax(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_curso' => 'required|integer|exists:cursos,id_curso',
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
            'contenido' => 'required|string|max:2000',
            'tipo' => 'required|in:individual,grupo',
            'destinatario_id' => 'required_if:tipo,individual|nullable|integer|min:1',
            'destinatario_tipo' => 'sometimes|in:user,alumno',
        ]);
        $actor = $access->actor($request);
        $context = $access->context((int) $validated['id_curso_salon']);
        $access->authorizeContext($actor, $context);
        abort_unless((int) $context->id_curso === (int) $validated['id_curso'], 422, 'El curso no corresponde al salón seleccionado.');

        $recipientType = $validated['destinatario_tipo'] ?? 'user';
        if ($validated['tipo'] === 'individual') {
            $access->assertCanContact($actor, $context, $recipientType, (int) $validated['destinatario_id']);
        }

        $message = Message::create([
            'id_emisor' => $actor['id'],
            'emisor_tipo' => $actor['type'],
            'id_emisor_usuario' => $actor['type'] === 'user' ? $actor['id'] : null,
            'id_emisor_alumno' => $actor['type'] === 'alumno' ? $actor['id'] : null,
            'id_receptor' => $validated['tipo'] === 'individual' ? (int) $validated['destinatario_id'] : null,
            'receptor_tipo' => $validated['tipo'] === 'individual' ? $recipientType : null,
            'id_receptor_usuario' => $validated['tipo'] === 'individual' && $recipientType === 'user'
                ? (int) $validated['destinatario_id'] : null,
            'id_receptor_alumno' => $validated['tipo'] === 'individual' && $recipientType === 'alumno'
                ? (int) $validated['destinatario_id'] : null,
            'id_curso' => $context->id_curso,
            'id_curso_salon' => $context->id_curso_salon,
            'contenido' => $validated['contenido'],
        ]);

        return response()->json(['status' => 'success', 'message_id' => $message->id]);
    }

    public function iniciarConversacion(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_usuario' => 'required|integer|min:1',
            'tipo' => 'required|in:user,alumno',
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
        ]);
        $actor = $access->actor($request);
        $context = $access->context((int) $validated['id_curso_salon']);
        $access->authorizeContext($actor, $context);
        $access->assertCanContact($actor, $context, $validated['tipo'], (int) $validated['id_usuario']);

        return response()->json([
            'success' => true,
            'id_usuario' => (int) $validated['id_usuario'],
            'tipo' => $validated['tipo'],
        ]);
    }

    public function responder(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_usuario' => 'required|integer|min:1',
            'tipo' => 'required|in:user,alumno',
            'id_curso' => 'required|integer|exists:cursos,id_curso',
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
            'contenido' => 'required|string|max:2000',
        ]);
        $actor = $access->actor($request);
        abort_unless($actor['type'] === 'user', 403);
        $context = $access->context((int) $validated['id_curso_salon']);
        $access->authorizeContext($actor, $context);
        abort_unless((int) $context->id_curso === (int) $validated['id_curso'], 422, 'El curso no corresponde al salón seleccionado.');
        $access->assertCanContact($actor, $context, $validated['tipo'], (int) $validated['id_usuario']);

        $message = Message::create([
            'id_emisor' => $actor['id'],
            'emisor_tipo' => 'user',
            'id_emisor_usuario' => $actor['id'],
            'id_emisor_alumno' => null,
            'id_receptor' => (int) $validated['id_usuario'],
            'receptor_tipo' => $validated['tipo'],
            'id_receptor_usuario' => $validated['tipo'] === 'user' ? (int) $validated['id_usuario'] : null,
            'id_receptor_alumno' => $validated['tipo'] === 'alumno' ? (int) $validated['id_usuario'] : null,
            'id_curso' => $context->id_curso,
            'id_curso_salon' => $context->id_curso_salon,
            'contenido' => $validated['contenido'],
        ]);

        return response()->json(['success' => true, 'message_id' => $message->id]);
    }
    public function responderAlumno(Request $request, MessageAccessService $access)
    {
        $validated = $request->validate([
            'id_usuario' => 'required|integer|min:1',
            'tipo' => 'required|in:user',
            'id_curso' => 'required|integer|exists:cursos,id_curso',
            'id_curso_salon' => 'required|integer|exists:curso_salon,id_curso_salon',
            'contenido' => 'required|string|max:2000',
        ]);
        $actor = $access->actor($request);
        abort_unless($actor['type'] === 'alumno', 403);
        $context = $access->context((int) $validated['id_curso_salon']);
        $access->authorizeContext($actor, $context);
        abort_unless((int) $context->id_curso === (int) $validated['id_curso'], 422, 'El curso no corresponde al salón seleccionado.');
        $access->assertCanContact($actor, $context, 'user', (int) $validated['id_usuario']);

        $message = Message::create([
            'id_emisor' => $actor['id'],
            'emisor_tipo' => 'alumno',
            'id_emisor_usuario' => null,
            'id_emisor_alumno' => $actor['id'],
            'id_receptor' => (int) $validated['id_usuario'],
            'receptor_tipo' => 'user',
            'id_receptor_usuario' => (int) $validated['id_usuario'],
            'id_receptor_alumno' => null,
            'id_curso' => $context->id_curso,
            'id_curso_salon' => $context->id_curso_salon,
            'contenido' => $validated['contenido'],
        ]);

        return response()->json(['success' => true, 'message_id' => $message->id]);
    }}
