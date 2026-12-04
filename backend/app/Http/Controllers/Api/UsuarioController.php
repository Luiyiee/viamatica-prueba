<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarios,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * Listado con paginacion, filtros y ordenamiento DESDE EL SERVIDOR.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        // Eager loading -> evita el problema N+1 (una sola consulta por relacion).
        $query = User::query()->with(['persona', 'roles']);

        // --- Filtros ---
        if ($buscar = $request->query('buscar')) {
            $query->where(function ($q) use ($buscar) {
                $q->where('username', 'like', "%{$buscar}%")
                    ->orWhere('email', 'like', "%{$buscar}%")
                    ->orWhereHas('persona', function ($p) use ($buscar) {
                        $p->where('nombres', 'like', "%{$buscar}%")
                            ->orWhere('apellidos', 'like', "%{$buscar}%")
                            ->orWhere('identificacion', 'like', "%{$buscar}%");
                    });
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status); // usa el indice de la columna status
        } else {
            // Por defecto NO mostramos las cuentas eliminadas (baja logica); solo
            // aparecen si se filtra explicitamente ?status=eliminado (historial).
            $query->where('status', '!=', 'eliminado');
        }

        // --- Ordenamiento (whitelist para evitar inyeccion por el parametro) ---
        $permitidos = ['id', 'username', 'email', 'status', 'created_at'];
        $sortBy = in_array($request->query('sort_by'), $permitidos, true)
            ? $request->query('sort_by')
            : 'id';
        $sortDir = $request->query('sort_dir') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortBy, $sortDir);

        // --- Paginacion ---
        $porPagina = (int) $request->query('per_page', 10);
        $porPagina = max(1, min($porPagina, 100));

        return UserResource::collection($query->paginate($porPagina));
    }

    /** Crear (solo admin). Usa el servicio con control de concurrencia. */
    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $usuario = $this->usuarios->crear($request->validated());

        $this->auditoria->registrar(
            $request->user()->id,
            'creacion_usuario',
            'usuarios',
            $usuario->id,
            ['username' => $usuario->username],
        );

        return (new UserResource($usuario->load('persona', 'roles')))
            ->response()
            ->setStatusCode(201);
    }

    /** Ver un usuario (admin o uno mismo). */
    public function show(User $usuario): JsonResponse
    {
        $this->authorize('view', $usuario);

        return (new UserResource($usuario->load('persona', 'roles')))->response();
    }

    /** Editar. El admin edita todo de no-admins; el usuario comun solo lo suyo. */
    public function update(UpdateUsuarioRequest $request, User $usuario): JsonResponse
    {
        $this->authorize('update', $usuario);

        $datos = $request->validated();
        $esAdmin = $request->user()->isAdmin();

        DB::transaction(function () use ($usuario, $datos, $esAdmin, $request) {
            // Datos de la persona.
            $usuario->persona->fill(array_filter(
                [
                    'nombres'          => $datos['nombres'] ?? null,
                    'apellidos'        => $datos['apellidos'] ?? null,
                    'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                ],
                fn ($v) => ! is_null($v),
            ))->save();

            // Datos del usuario.
            $cambios = [];
            if (isset($datos['username'])) {
                $cambios['username'] = $datos['username'];
            }
            if (! empty($datos['password'])) {
                $cambios['password'] = $datos['password']; // el cast lo hashea
            }
            // Solo el admin puede tocar estado y roles.
            if ($esAdmin && isset($datos['status'])) {
                $cambios['status'] = $datos['status'];
            }
            if ($cambios) {
                $usuario->update($cambios);
            }
            if ($esAdmin && isset($datos['roles'])) {
                $usuario->roles()->sync($datos['roles']);
            }

            $this->auditoria->registrar(
                $request->user()->id,
                'actualizacion_usuario',
                'usuarios',
                $usuario->id,
                ['por' => $esAdmin ? 'admin' : 'propietario'],
            );
        });

        return (new UserResource($usuario->fresh()->load('persona', 'roles')))->response();
    }

    /** Eliminar (baja logica por ESTADO, solo admin, no a si mismo ni a otro admin). */
    public function destroy(User $usuario, Request $request): JsonResponse
    {
        $this->authorize('delete', $usuario);

        // Baja logica: se marca 'eliminado' y se conserva la fila (auditoria). Si luego
        // se vuelve a registrar esa cedula, se REACTIVA esta misma fila (ver UsuarioService).
        $usuario->forceFill(['status' => 'eliminado'])->save();

        // Una cuenta eliminada no debe mantener sesion activa.
        DB::table('sessions')->where('user_id', $usuario->id)->delete();

        $this->auditoria->registrar(
            $request->user()->id,
            'eliminacion_usuario',
            'usuarios',
            $usuario->id,
            ['username' => $usuario->username],
        );

        return response()->json(['message' => 'Usuario eliminado.']);
    }

    // --- Acciones administrativas ---

    public function desbloquear(User $usuario, Request $request): JsonResponse
    {
        $this->authorize('manage', $usuario);

        $usuario->forceFill([
            'status'          => 'activo',
            'failed_attempts' => 0,
            'locked_at'       => null,
        ])->save();

        $this->auditoria->registrar(
            $request->user()->id,
            'desbloqueo_usuario',
            'usuarios',
            $usuario->id,
            ['username' => $usuario->username],
        );

        return response()->json(['message' => 'Usuario desbloqueado.']);
    }

    public function cambiarEstado(User $usuario, Request $request): JsonResponse
    {
        $this->authorize('manage', $usuario);

        $data = $request->validate([
            'status' => ['required', 'in:activo,inactivo,bloqueado'],
        ]);

        $anterior = $usuario->status;
        $usuario->forceFill(['status' => $data['status']])->save();

        $this->auditoria->registrar(
            $request->user()->id,
            'cambio_estado',
            'usuarios',
            $usuario->id,
            ['de' => $anterior, 'a' => $data['status']],
        );

        return response()->json(['message' => 'Estado actualizado.']);
    }
}
