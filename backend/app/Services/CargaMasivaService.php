<?php

namespace App\Services;

use App\Http\Requests\StoreUsuarioRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Importacion masiva de usuarios desde un archivo CSV/XLSX.
 *
 * - Valida CADA fila con las MISMAS reglas que el alta individual (StoreUsuarioRequest).
 * - Crea cada usuario con UsuarioService (correo unico + concurrencia + reactivacion).
 * - No aborta todo si una fila falla: reporta por fila (idempotente al reprocesar,
 *   porque una cedula con cuenta activa es rechazada por la validacion).
 */
class CargaMasivaService
{
    /** Columnas esperadas, EN ORDEN, en la primera fila (encabezado). */
    private const COLUMNAS = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username', 'password'];

    public function __construct(
        private readonly UsuarioService $usuarios,
    ) {}

    /**
     * @return array{total:int, creados:int, fallidos:int, errores:array<int, array{fila:int, errores:array<int,string>}>}
     */
    public function procesar(UploadedFile $archivo): array
    {
        $filas = $this->leerFilas($archivo);

        $total = 0;
        $creados = 0;
        $errores = [];

        foreach ($filas as $i => $fila) {
            // +2: una por el encabezado quitado y otra porque $i arranca en 0.
            $numeroFila = $i + 2;

            if ($this->filaVacia($fila)) {
                continue; // filas en blanco se ignoran
            }
            $total++;

            $datos = $this->mapear($fila);

            $v = Validator::make(
                $datos,
                StoreUsuarioRequest::reglas($datos['identificacion'] ?? null),
                StoreUsuarioRequest::mensajes(),
            );

            if ($v->fails()) {
                $errores[] = ['fila' => $numeroFila, 'errores' => $v->errors()->all()];
                continue;
            }

            try {
                $this->usuarios->crear($v->validated());
                $creados++;
            } catch (\Throwable $e) {
                $errores[] = ['fila' => $numeroFila, 'errores' => ['No se pudo crear la cuenta.']];
            }
        }

        return [
            'total'    => $total,
            'creados'  => $creados,
            'fallidos' => count($errores),
            'errores'  => $errores,
        ];
    }

    /**
     * Devuelve las filas de datos (sin el encabezado) como arrays indexados por columna.
     *
     * @return array<int, array<int, mixed>>
     */
    private function leerFilas(UploadedFile $archivo): array
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $reader = $ext === 'csv'
            ? new CsvReader()
            : IOFactory::createReaderForFile($archivo->getRealPath());
        $reader->setReadDataOnly(true);

        $hoja = $reader->load($archivo->getRealPath())->getActiveSheet();
        $filas = $hoja->toArray(null, true, false, false);

        array_shift($filas); // quitar la fila de encabezado

        return $filas;
    }

    /**
     * Convierte una fila indexada por posicion a un arreglo asociativo por columna,
     * normalizando fecha (serial de Excel -> Y-m-d) e identificacion (recupera ceros).
     *
     * @param  array<int, mixed>  $fila
     * @return array<string, mixed>
     */
    private function mapear(array $fila): array
    {
        $datos = [];

        foreach (self::COLUMNAS as $idx => $col) {
            $valor = $fila[$idx] ?? null;

            if ($col === 'fecha_nacimiento' && is_numeric($valor)) {
                // Celda de fecha de Excel (numero serial) -> texto Y-m-d.
                $valor = ExcelDate::excelToDateTimeObject((float) $valor)->format('Y-m-d');
            }

            if ($col === 'identificacion' && is_numeric($valor)) {
                // Excel suele perder el cero inicial de la cedula: lo recuperamos a 10 digitos.
                $valor = str_pad((string) (int) $valor, 10, '0', STR_PAD_LEFT);
            }

            $datos[$col] = is_string($valor) ? trim($valor) : $valor;
        }

        return $datos;
    }

    /** @param array<int, mixed> $fila */
    private function filaVacia(array $fila): bool
    {
        foreach ($fila as $celda) {
            if ($celda !== null && trim((string) $celda) !== '') {
                return false;
            }
        }

        return true;
    }
}
