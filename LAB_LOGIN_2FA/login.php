<?php
// login.php - Fase 1: usuario y contraseña. Si son correctos, abre la sesión 1 y pide el código.
require __DIR__ . '/inicio.php';

if (usuarioAutenticado()) redirigir('dashboard.php');

$error = '';
$usuarioEscrito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verificarFormulario();
    $usuarioEscrito = substr(SanitizarEntrada::usuario((string) ($_POST['usuario'] ?? '')), 0, 20);
    $clave = (string) ($_POST['clave'] ?? '');

    try {
        $repo = new RepositorioUsuarios(DB::instancia('app'));
        $hasheador = HasheadorBase::predeterminado();

        if ($usuarioEscrito !== '' && $repo->fallosRecientes($usuarioEscrito) >= MAX_FALLOS_BLOQUEO) {
            $repo->registrarIntento($usuarioEscrito, ipCliente(), 'bloqueado');
            $error = 'Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.';
        } else {
            $usuario = $usuarioEscrito !== '' ? $repo->buscarPorUsuario($usuarioEscrito) : null;
            // Si el usuario no existe se compara contra un hash de relleno: mismo tiempo, mismo mensaje
            $correcto = $hasheador->validar($clave, $usuario['HashMagic'] ?? $hasheador->hashFalso());

            if ($usuario && $correcto) {
                $repo->registrarIntento($usuarioEscrito, ipCliente(), 'clave_ok');
                CSRFProtection::regenerarToken();
                iniciarFase1($usuario);
                redirigir($usuario['Confirmado2fa'] ? 'codigo.php' : 'activar.php');
            }
            if ($usuarioEscrito !== '') {
                $repo->registrarIntento($usuarioEscrito, ipCliente(), 'clave_fallo');
            }
            $error = 'Usuario o contraseña incorrectos.';
        }
    } catch (PDOException $e) {
        error_log('LAB_LOGIN_2FA login: ' . $e->getMessage());
        $error = 'No se pudo iniciar sesión. Intenta de nuevo.';
    }
}

$aviso = tomarAviso();
cabecera('Entrar', 'pantalla-acceso');
?>
<main class="escena">
    <?php panelMarca('Entra con tu contraseña y confirma con tu teléfono.') ?>

    <section class="formulario-lado">
        <form class="tarjeta tarjeta-angosta" method="post" action="login.php" novalidate>
            <div class="tarjeta-cab">
                <p class="etiqueta-seccion">Paso 1 de 2</p>
                <h2>Entrar</h2>
            </div>

            <?php mostrarAviso($aviso); ?>
            <?php if ($error) mostrarAviso(['tipo' => 'error', 'texto' => $error]); ?>
            <?= CSRFProtection::campoHidden() ?>

            <div class="campo">
                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" maxlength="20" autocomplete="username" required autofocus value="<?= e($usuarioEscrito) ?>">
            </div>
            <div class="campo">
                <label for="clave">Contraseña</label>
                <div class="con-boton">
                    <input type="password" id="clave" name="clave" maxlength="72" autocomplete="current-password" required>
                    <button type="button" class="ojo" data-ver="clave" aria-label="Mostrar contraseña">Ver</button>
                </div>
            </div>

            <button type="submit" class="boton boton-principal">Continuar <span aria-hidden="true">→</span></button>
            <p class="pie-tarjeta">¿No tienes cuenta? <a href="registro.php">Crear una</a></p>
        </form>
    </section>
</main>
<?php pie('js/ver-clave.js');
