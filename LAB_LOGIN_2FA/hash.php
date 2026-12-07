<?php
// hash.php - Interfaz para generar un hash y validarlo (zona protegida: solo con la sesión 2).
// Genera el hash con Argon2id y con bcrypt a la vez. Ambas clases cumplen HasheadorInterface,
// así que el código las trata igual (polimorfismo).
require __DIR__ . '/inicio.php';
exigirAcceso();

$textoEscrito = '';
$hashEscrito  = '';
$resultados   = [];     // hashes generados: ['nombre' => ..., 'id' => ..., 'hash' => ...]
$mensajes     = [];     // avisos para mostrar: ['tipo' => ok|error, 'texto' => ...]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verificarFormulario();
    $accion       = (string) ($_POST['accion'] ?? '');
    $textoEscrito = (string) ($_POST['texto'] ?? '');
    $hashEscrito  = trim((string) ($_POST['hash'] ?? ''));

    // Un solo punto de decisión por acción, igual que el controlador del otro laboratorio
    switch ($accion) {
        case 'generar':
            if ($textoEscrito === '') {
                $mensajes[] = ['tipo' => 'error', 'texto' => 'Escribe el texto que quieres convertir en hash.'];
                break;
            }
            if (strlen($textoEscrito) > 72) {
                $mensajes[] = ['tipo' => 'error', 'texto' => 'Máximo 72 caracteres (es el límite de bcrypt).'];
                break;
            }
            /** @var array<string, HasheadorInterface> $hasheadores */
            $hasheadores = ['bcrypt' => new HasheadorBcrypt()];
            if (defined('PASSWORD_ARGON2ID')) {
                $hasheadores = ['argon2id' => new HasheadorArgon2()] + $hasheadores;
            }
            foreach ($hasheadores as $id => $hasheador) {
                $hash = $hasheador->generar($textoEscrito);
                $resultados[] = ['id' => $id, 'nombre' => $id === 'argon2id' ? 'Argon2id' : 'bcrypt', 'hash' => $hash];
            }
            $hashEscrito = $resultados[0]['hash'];   // el validador queda listo para probarlo
            break;

        case 'validar':
            if ($textoEscrito === '' || $hashEscrito === '') {
                $mensajes[] = ['tipo' => 'error', 'texto' => 'Escribe el texto y el hash que quieres comparar.'];
            } elseif (password_get_info($hashEscrito)['algo'] === null) {
                $mensajes[] = ['tipo' => 'error', 'texto' => 'Eso no parece un hash válido (Argon2id o bcrypt).'];
            } else {
                $algo = password_get_info($hashEscrito)['algoName'];
                $mensajes[] = HasheadorBase::predeterminado()->validar($textoEscrito, $hashEscrito)
                    ? ['tipo' => 'ok',    'texto' => "El texto coincide con el hash ($algo)."]
                    : ['tipo' => 'error', 'texto' => "El texto NO coincide con el hash ($algo)."];
            }
            break;

        default:
            $mensajes[] = ['tipo' => 'error', 'texto' => 'Acción no válida.'];
    }
}

cabecera('Generador de hash', 'pantalla-panel', 'Genera el hash de un texto con Argon2id y bcrypt y comprueba si coincide.');
?>
<header class="barra">
    <div class="barra-in">
        <h1><?= e(APP_NOMBRE) ?></h1>
        <a class="boton boton-claro" href="dashboard.php">← Volver al panel</a>
    </div>
</header>
<main class="panel">
    <div class="panel-titulo">
        <p class="etiqueta-seccion">Seguridad</p>
        <h2>Generador de hash</h2>
    </div>

    <?php foreach ($mensajes as $m) mostrarAviso($m); ?>

    <div class="rejilla rejilla-dos">
        <!-- Generar -->
        <section class="bloque">
            <h2>1 · Generar hash</h2>
            <form method="post" action="hash.php" novalidate>
                <?= CSRFProtection::campoHidden() ?>
                <input type="hidden" name="accion" value="generar">
                <div class="campo">
                    <label for="texto-g">Texto o contraseña</label>
                    <input type="text" id="texto-g" name="texto" maxlength="72" autocomplete="off" required value="<?= e($textoEscrito) ?>">
                </div>
                <button type="submit" class="boton">Generar hash</button>
            </form>

            <?php foreach ($resultados as $r): ?>
                <div class="resultado-hash">
                    <p class="nota-hash"><strong><?= e($r['nombre']) ?></strong> · <?= strlen($r['hash']) ?> caracteres</p>
                    <pre class="sql" id="hash-<?= e($r['id']) ?>"><?= e($r['hash']) ?></pre>
                    <button type="button" class="boton boton-secundario" data-copiar="hash-<?= e($r['id']) ?>">Copiar</button>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Validar -->
        <section class="bloque">
            <h2>2 · Validar hash</h2>
            <form method="post" action="hash.php" novalidate>
                <?= CSRFProtection::campoHidden() ?>
                <input type="hidden" name="accion" value="validar">
                <div class="campo">
                    <label for="texto-v">Texto o contraseña</label>
                    <input type="text" id="texto-v" name="texto" maxlength="72" autocomplete="off" required value="<?= e($textoEscrito) ?>">
                </div>
                <div class="campo">
                    <label for="hash-v">Hash (Argon2id o bcrypt)</label>
                    <input type="text" id="hash-v" name="hash" maxlength="255" autocomplete="off" required value="<?= e($hashEscrito) ?>">
                </div>
                <button type="submit" class="boton">Validar</button>
            </form>
        </section>
    </div>
</main>
<footer>Desarrollo Web · UTP</footer>
<?php pie('js/copiar.js');
