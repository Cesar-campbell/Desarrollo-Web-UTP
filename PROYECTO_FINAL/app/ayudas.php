<?php
// app/ayudas.php - Funciones cortas que usan las vistas.

use App\Core\Sesion;
use App\Seguridad\ProteccionCSRF;

// Escapa texto para mostrarlo en HTML (evita XSS)
// DRY: funciones cortas que usan todas las vistas (e, url, csrf, puede, dinero, fecha, errorCampo).
function e(string|int|float|null $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Dirección interna de la aplicación: url('cuentas.editar', ['id' => 3])
function url(string $ruta = 'inicio', array $params = []): string
{
    return 'index.php?' . http_build_query(['r' => $ruta] + $params);
}

function csrf(): string
{
    return ProteccionCSRF::campo();
}

function puede(string $permiso): bool
{
    return Sesion::puede($permiso);
}

// Importes: dentro del sistema se manejan en centavos (enteros) para no perder precisión
function dinero(int $centavos, bool $conMoneda = false): string
{
    $texto = number_format(abs($centavos) / 100, 2, '.', ',');
    if ($centavos < 0) {
        $texto = '(' . $texto . ')';
    }
    return $conMoneda ? APP_MONEDA . ' ' . $texto : $texto;
}

function centavos(string|float|int|null $importe): int
{
    return (int) round(((float) $importe) * 100);
}

function fecha(?string $valor): string
{
    return $valor ? date('d/m/Y', strtotime($valor)) : '—';
}

function fechaHora(?string $valor): string
{
    return $valor ? date('d/m/Y H:i', strtotime($valor)) : '—';
}

function numeroAsiento(int $id): string
{
    return 'AS-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

function ahora(): string
{
    return date('Y-m-d H:i:s');
}

function ipCliente(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 0, 45);
}

// Mensaje de error de un campo de formulario
function errorCampo(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<small class="campo-error">' . e($errores[$campo]) . '</small>' : '';
}
