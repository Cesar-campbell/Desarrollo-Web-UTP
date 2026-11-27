<?php
// activar.php - Muestra el código QR para vincular Google Authenticator (u otra app de códigos)
// y pide el primer código para confirmar. Requiere la fase 1 (usuario ya identificado).
require __DIR__ . '/inicio.php';

$fase = fase1Vigente() ?? abortarFase1('Tu sesión venció. Inicia sesión de nuevo.');
$repo = new RepositorioUsuarios(DB::instancia('app'));
$usuario = $repo->buscarPorId($fase['id']) ?? abortarFase1('No se encontró la cuenta.');

// Si ya vinculó su teléfono, solo falta pedir el código
if ($usuario['Confirmado2fa']) redirigir('codigo.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $error = procesarCodigo($repo, $usuario);
    } catch (PDOException $e) {
        error_log('LAB_LOGIN_2FA activar: ' . $e->getMessage());
        $error = 'No se pudo comprobar el código. Intenta de nuevo.';
    }
}

$uri = (new Autenticador2FA())->uriOtpauth($usuario['Correo'], $usuario['secret_2fa'], APP_NOMBRE);
$aviso = tomarAviso();
cabecera('Activar segundo paso', 'pantalla-acceso');
?>
<main class="escena">
    <?php panelMarca('Un escaneo y tu teléfono se vuelve la llave.') ?>

    <section class="formulario-lado">
        <div class="tarjeta">
            <div class="tarjeta-cab">
                <p class="etiqueta-seccion">Paso 2 de 2</p>
                <h2>Vincula tu teléfono</h2>
            </div>

            <?php mostrarAviso($aviso); ?>
            <?php if ($error) mostrarAviso(['tipo' => 'error', 'texto' => $error]); ?>

            <div class="activar-grid">
                <div>
                    <div class="qr-caja">
                        <div id="qr" data-uri="<?= e($uri) ?>" role="img" aria-label="Código QR para Google Authenticator"></div>
                        <span class="qr-linea" aria-hidden="true"></span>
                    </div>
                    <p class="clave-manual-titulo">¿No puedes escanear? Escribe esta clave:</p>
                    <code class="clave-manual"><?= e(trim(chunk_split($usuario['secret_2fa'], 4, ' '))) ?></code>
                </div>

                <div>
                    <ol class="pasos">
                        <li>Abre <strong>Google Authenticator</strong> en tu teléfono.</li>
                        <li>Toca <strong>+</strong> y elige <strong>Escanear código QR</strong>.</li>
                        <li>Escribe aquí los 6 dígitos que aparecen.</li>
                    </ol>
                    <form method="post" action="activar.php" novalidate>
                        <?= CSRFProtection::campoHidden() ?>
                        <div class="campo">
                            <label for="codigo">Código de 6 dígitos</label>
                            <input class="codigo-input" type="text" id="codigo" name="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                        </div>
                        <button type="submit" class="boton boton-principal">Confirmar y entrar <span aria-hidden="true">→</span></button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</main>
<?php pie('js/qrcode.js', 'js/qr.js', 'js/codigo.js');
