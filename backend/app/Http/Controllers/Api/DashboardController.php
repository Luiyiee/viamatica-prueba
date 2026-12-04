<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Indicadores del dashboard, calculados en el servidor mediante el
     * procedimiento almacenado sp_dashboard_indicadores.
     */
    public function indicadores(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Solo administradores.');

        $dias = (int) $request->query('dias', 7);

        // Llama al procedimiento almacenado (consulta parametrizada).
        $fila = DB::select('CALL sp_dashboard_indicadores(?)', [$dias]);

        return response()->json(['indicadores' => $fila[0] ?? null]);
    }
}
