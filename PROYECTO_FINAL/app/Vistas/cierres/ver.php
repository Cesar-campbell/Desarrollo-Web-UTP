<?php
use App\Core\Vista;
$autorizado = $c['estado'] === 'autorizado';
$confiable = $autorizado && count($informes) === 3 && !in_array(false, array_map(fn($i) => $i['verificacion']['confiable'], $informes), true);
$sello = match (true) { $c['estado'] === 'solicitado' => 'pendiente', $c['estado'] === 'rechazado' => 'rechazado', $confiable => 'confiable', default => 'no-confiable' };
$alt = ['pendiente' => 'Pendiente de autorización', 'rechazado' => 'Solicitud rechazada', 'confiable' => 'Informes confiables', 'no-confiable' => 'Informes no confiables'][$sello];
$nombres = ['diario' => 'Diario General', 'resultados' => 'Estado de Resultados', 'balance' => 'Balance General'];
$pruebas = ['datos' => 'La contabilidad coincide con lo firmado', 'firma' => 'La firma digital es válida',
            'archivo' => 'El archivo PDF está intacto', 'registro' => 'El registro del informe no fue tocado'];
?>
<header class="titulo">
    <div><p class="rotulo">Cierre N.º <?= (int) $c['id'] ?></p><h1><?= e(fecha($c['periodo_inicio'])) ?> – <?= e(fecha($c['periodo_fin'])) ?></h1></div>
    <div class="acciones"><a class="boton boton-claro" href="<?= e(url('cierres')) ?>">← Cierres</a></div>
</header>

<section class="estado-cierre estado-<?= e($sello) ?>">
    <img src="assets/img/sello-<?= e($sello) ?>.svg" alt="<?= e($alt) ?>" width="260" height="130" class="sello-grande">
    <dl class="datos">
        <dt>Solicitó</dt><dd><?= e($c['solicitante']) ?> · <?= e(fechaHora($c['solicitado_en'])) ?></dd>
        <?php if ($c['resolutor']): ?><dt><?= $autorizado ? 'Autorizó y firmó' : 'Rechazó' ?></dt><dd><?= e($c['resolutor_nombre']) ?> · <?= e(fechaHora($c['resuelto_en'])) ?></dd><?php endif; ?>
        <?php if ($c['observacion']): ?><dt>Observación</dt><dd><?= e($c['observacion']) ?></dd><?php endif; ?>
        <?php if ($autorizado && !$confiable): ?><dt>Atención</dt><dd class="negativo"><b>Algo cambió después de la firma. Estos informes ya no son confiables.</b></dd><?php endif; ?>
    </dl>
</section>

<?php if ($autorizado): ?>
<section class="informes-firmados">
    <?php foreach ($informes as $i): $v = $i['verificacion']; ?>
        <article class="bloque <?= $v['confiable'] ? 'ok' : 'alterado' ?>">
            <img src="assets/img/sello-<?= $v['confiable'] ? 'confiable' : 'no-confiable' ?>.svg" alt="<?= $v['confiable'] ? 'Confiable' : 'No confiable' ?>" width="150" height="75">
            <h2><?= e($nombres[$i['tipo']]) ?></h2>
            <ul class="pruebas">
                <?php foreach ($pruebas as $k => $texto): ?><li class="<?= $v['pruebas'][$k] ? 'si' : 'no' ?>"><?= e($texto) ?></li><?php endforeach; ?>
            </ul>
            <?php if ($v['cambios']): ?>
                <details open><summary>Qué cambió (<?= count($v['cambios']) ?>)</summary>
                    <ul class="diferencias"><?php foreach (array_slice($v['cambios'], 0, 15) as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></details>
            <?php endif; ?>
            <p class="acciones">
                <a class="boton" href="<?= e(url('cierres.pdf', ['id' => $i['id']])) ?>"><?= $v['confiable'] ? 'Descargar PDF firmado' : 'Descargar copia marcada' ?></a>
                <?php if (!$v['confiable'] && puede('auditoria.ver')): ?><a href="<?= e(url('cierres.pdf', ['id' => $i['id'], 'original' => 1])) ?>">Archivo original (evidencia)</a><?php endif; ?>
                <a href="<?= e(url('verificar', ['codigo' => $i['codigo_verificacion']])) ?>">Verificación pública</a>
            </p>
        </article>
    <?php endforeach; ?>
</section>
<p><a href="<?= e(url('cierres.certificado', ['id' => $c['id']])) ?>">Descargar el certificado público del firmante</a></p>
<?php endif; ?>

<?php if ($c['estado'] === 'solicitado'): ?>
    <?php if (!$vigente): ?><div class="aviso aviso-error">Los datos cambiaron desde que se pidió el cierre. Corresponde rechazarlo y solicitarlo de nuevo.</div><?php endif; ?>
    <section class="bloque">
        <h2>Resumen presentado para revisión</h2>
        <?php foreach (['resultados', 'balance', 'diario'] as $tipo): ?>
            <details<?= $tipo !== 'diario' ? ' open' : '' ?>><summary><?= e($nombres[$tipo]) ?></summary>
                <?php // DRY: el informe firmado se dibuja con las mismas vistas del informe en vivo. ?>
                <?= Vista::generar('informes/_' . $tipo, ['d' => $resumen[$tipo]['datos']], null) ?></details>
        <?php endforeach; ?>
    </section>
    <?php if ($esGerente): ?>
    <div class="dos-columnas">
        <section class="bloque bloque-acento">
            <h2>Autorizar y firmar</h2>
            <?php if (!$certificado): ?>
                <p>Antes necesitas tu certificado de firma.</p><a class="boton" href="<?= e(url('perfil')) ?>">Crear certificado</a>
            <?php elseif ($vigente): ?>
                <form method="post" action="<?= e(url('cierres.autorizar')) ?>" class="formulario" data-confirmar="Vas a firmar los tres informes como veraces. Esta aprobación no se puede negar después. ¿Continuar?">
                    <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <label>Observación (opcional)<input name="observacion" maxlength="200"></label>
                    <label>Tu clave de firma<span class="con-boton"><input type="password" name="clave_firma" id="clave_firma" maxlength="72" required autocomplete="off"><button type="button" data-ver="clave_firma">Ver</button></span></label>
                    <label class="opcion"><input type="checkbox" name="confirmo" value="1" required><span>Revisé los informes y los autorizo como veraces.</span></label>
                    <button class="boton boton-grande">Autorizar cierre</button>
                </form>
            <?php else: ?><p>No se puede firmar un resumen desactualizado.</p><?php endif; ?>
        </section>
        <section class="bloque">
            <h2>Rechazar</h2>
            <form method="post" action="<?= e(url('cierres.rechazar')) ?>" class="formulario">
                <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <label>Motivo<input name="observacion" minlength="5" maxlength="200" required></label>
                <button class="boton boton-oscuro">Rechazar solicitud</button>
            </form>
        </section>
    </div>
    <?php else: ?><p class="nota">Esperando la revisión del Gerente Financiero.</p><?php endif; ?>
<?php endif; ?>
<?= Vista::generar('auditoria/_historial', ['historial' => $historial], null) ?>
