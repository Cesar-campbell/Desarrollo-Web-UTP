<?php
// codigo.php - Fase 2 del login: pide el código de Google Authenticator antes de dar acceso.
require __DIR__ . '/inicio.php';

$fase = fase1Vigente() ?? abortarFase1('Tu sesión venció. Inicia sesión de nuevo.');
$repo = new RepositorioUsuarios(DB::instancia('app'));
$usuario = $repo->buscarPorId($fase['id']) ?? abortarFase1('No se encontró la cuenta.');

// Si aún no escaneó el QR, primero se vincula el teléfono
if (!$usuario['Confirmado2fa']) redirigir('activar.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $error = procesarCodigo($repo, $usuario);
    } catch (PDOException $e) {
        error_log('LAB_LOGIN_2FA codigo: ' . $e->getMessage());
        $error = 'No se pudo comprobar el código. Intenta de nuevo.';
    }
}

$aviso = tomarAviso();
$restantes = max(0, MAX_INTENTOS_CODIGO - ($_SESSION["fase1"]["intentos"] ?? 0));
cabecera('Verificación', 'pantalla-acceso');
?>
<main class="escena">
    <?php panelMarca('Falta un paso: el código que muestra tu teléfono.') ?>

    <section class="formulario-lado">
        <form class="tarjeta tarjeta-angosta" method="post" action="codigo.php" novalidate>
            <header class="tarjeta-cab">
                <p class="etiqueta-seccion">Paso 2 de 2</p>
                <h2>Tu código</h2>
            </header>

            <?php mostrarAviso($aviso); ?>
            <?php if ($error) mostrarAviso(['tipo' => 'error', 'texto' => $error . " Intentos restantes: $restantes."]); ?>
            <?= CSRFProtection::campoHidden() ?>

            <p class="texto-ayuda">Hola, <strong><?= e($usuario['Nombre']) ?></strong>. Abre Google Authenticator y escribe el código de <strong><?= e(APP_NOMBRE) ?></strong>.</p>

            <div class="campo">
                <label for="codigo">Código de 6 dígitos</label>
                <input class="codigo-input" type="text" id="codigo" name="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
            </div>

            <button type="submit" class="boton boton-principal">Verificar <span aria-hidden="true">→</span></button>
            <p class="pie-tarjeta"><a href="login.php">Cancelar y volver</a></p>
        </form>
    </section>
</main>
<?php pie('js/codigo.js');
