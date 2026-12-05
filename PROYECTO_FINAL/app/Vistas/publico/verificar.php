<section class="p-verificar">
    <div>
        <p class="rotulo">Para bancos, socios y auditores</p>
        <h1>¿Este informe sigue siendo confiable?</h1>
        <p>Escanea el código impreso en el documento o sube el archivo PDF que recibiste.</p>
        <form method="post" enctype="multipart/form-data" action="<?= e(url('verificar')) ?>" class="bloque">
            <?= csrf() ?>
            <label for="documento">Archivo PDF (máximo 2 MB)</label>
            <input type="file" id="documento" name="documento" accept="application/pdf" required>
            <?php if ($error): ?><small class="campo-error"><?= e($error) ?></small><?php endif; ?>
            <button class="boton">Verificar archivo</button>
        </form>
    </div>
    <div class="veredicto">
        <?php if ($resultado): ?>
            <img src="assets/img/sello-<?= $resultado['confiable'] ? 'confiable' : 'no-confiable' ?>.svg"
                 alt="<?= $resultado['confiable'] ? 'Informe confiable' : 'Informe no confiable' ?>" width="320" height="160" class="sello-grande">
            <h2><?= e($resultado['titulo']) ?></h2>
            <p><?= e($resultado['periodo']) ?></p>
            <p>Firmado por <b><?= e($resultado['firmante']) ?></b> el <?= e(fechaHora($resultado['fecha'])) ?>.</p>
            <p><?= $resultado['confiable'] ? 'La información coincide con la que se autorizó.' : 'La información cambió o el registro fue alterado después de la firma. No lo uses para decidir.' ?></p>
        <?php elseif ($buscado): ?>
            <img src="assets/img/sello-no-confiable.svg" alt="No reconocido" width="320" height="160" class="sello-grande">
            <h2>Documento no reconocido</h2>
            <p>No corresponde a ningún informe firmado, o el archivo fue modificado.</p>
        <?php else: ?>
            <img src="assets/img/sello-pendiente.svg" alt="" width="320" height="160" class="sello-grande">
            <p class="tenue">Aquí aparecerá el resultado.</p>
        <?php endif; ?>
    </div>
</section>
