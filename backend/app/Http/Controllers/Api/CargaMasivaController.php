<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\CargaMasivaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CargaMasivaController extends Controller
{
    public function __construct(
        private readonly CargaMasivaService $carga,
        private readonly AuditoriaService $auditoria,
    ) {}

    /** Importacion masiva de usuarios (solo admin). Devuelve un reporte por fila. */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class); // misma politica que el alta individual

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'], // 5 MB
        ], [
            'archivo.required' => 'Selecciona un archivo.',
            'archivo.mimes'    => 'El archivo debe ser CSV o XLSX.',
            'archivo.max'      => 'El archivo no debe superar 5 MB.',
        ]);

        $reporte = $this->carga->procesar($request->file('archivo'));

        $this->auditoria->registrar(
            $request->user()->id,
            'carga_masiva_usuarios',
            'usuarios',
            null,
            [
                'total'    => $reporte['total'],
                'creados'  => $reporte['creados'],
                'fallidos' => $reporte['fallidos'],
            ],
        );

        return response()->json($reporte);
    }
}
