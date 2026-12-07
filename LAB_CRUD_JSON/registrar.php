<?php
// registrar.php - Controlador único del CRUD. Recibe $_POST (FormData) y responde SOLO JSON.
// Respuesta: { success, message, accion, errors, data }

// Ningún error de PHP debe ensuciar la salida JSON
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/Modelo/Productos.php';

// Envía la respuesta JSON y termina
function responder(bool $ok, string $mensaje, string $accion, array $errores = [], $data = null): void
{
    echo json_encode([
        'success' => $ok,
        'message' => $mensaje,
        'accion'  => $accion,
        'errors'  => (object) $errores,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$accion = $_POST['Accion'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responder(false, 'Método no permitido.', $accion);
}

try {
    $producto = new Producto($_POST);

    switch ($accion) {  //Guardar, Modificar, Buscar, Eliminar
        case 'Guardar':
            if (!$producto->validar(true)) {
                responder(false, 'Revisa los campos del formulario.', $accion, $producto->errores());
            }
            $id = $producto->guardar();
            if ($id === 0) {
                responder(false, 'Producto no creado.', $accion, $producto->errores());
            }
            responder(true, 'Producto guardado correctamente.', $accion, [], Producto::obtener($id));
            break;

        case 'Modificar':
            if ($producto->id <= 0) {
                responder(false, 'Falta el producto a modificar.', $accion, ['idp' => 'Id inválido.']);
            }
            if (!$producto->validar(false)) {
                responder(false, 'Revisa los campos del formulario.', $accion, $producto->errores());
            }
            if (!$producto->editar()) {
                $msg = $producto->errores() ? 'Producto no modificado.' : 'El producto ya no existe.';
                responder(false, $msg, $accion, $producto->errores());
            }
            responder(true, 'Producto actualizado correctamente.', $accion, [], Producto::obtener($producto->id));
            break;

        case 'Buscar':
            $lista = Producto::buscar($_POST['Texto'] ?? '');
            $msg   = count($lista) ? count($lista) . ' producto(s) encontrado(s).' : 'No se encontraron productos.';
            responder(true, $msg, $accion, [], $lista);
            break;

        case 'Eliminar':
            if (!Producto::eliminar((int) ($_POST['idp'] ?? 0))) {
                responder(false, 'El producto no existe.', $accion);
            }
            responder(true, 'Producto eliminado correctamente.', $accion);
            break;

        default:
            http_response_code(400);
            responder(false, 'Acción no válida.', (string) $accion);
    }
} catch (Throwable $e) {
    // El detalle técnico va al log del servidor, no al cliente
    error_log('LAB_CRUD_JSON: ' . $e->getMessage());
    http_response_code(500);
    responder(false, 'No se pudo completar la operación. Intenta de nuevo.', (string) $accion);
}
