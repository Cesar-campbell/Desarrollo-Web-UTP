<?php $anulada = $t['estado'] === 'anulada'; ?>
<header class="titulo">
    <div><p class="rotulo">Diario general · <?= e(fecha($t['fecha'])) ?></p><h1><?= e(numeroAsiento((int) $t['id'])) ?></h1></div>
    <div class="acciones">
        <a class="boton boton-claro" href="<?= e(url('diario')) ?>">← Diario</a>
        <?php if (!$anulada && !$enRevision && puede('transacciones.editar')): ?><a class="boton" href="<?= e(url('diario.editar', ['id' => $t['id']])) ?>">Corregir</a><?php endif; ?>
    </div>
</header>
<?php if ($enRevision): ?><div class="aviso aviso-info">El período está en revisión para cierre: el asiento no admite cambios por ahora.</div><?php endif; ?>
<?php if ($firmado): ?><div class="aviso aviso-info">Este asiento forma parte de un período firmado.</div><?php endif; ?>
<section class="bloque <?= $anulada ? 'bloque-anulado' : '' ?>">
    <h2><?= e($t['descripcion']) ?> <span class="chip <?= $anulada ? 'chip-mal' : 'chip-bien' ?>"><?= e(ucfirst($t['estado'])) ?></span></h2>
    <dl class="datos">
        <dt>Referencia</dt><dd><?= e($t['referencia'] ?: '—') ?></dd>
        <dt>Registró</dt><dd><?= e($t['registrado_por']) ?> · <?= e(fechaHora($t['creado_en'])) ?></dd>
        <?php if ($t['editado_por']): ?><dt>Última corrección</dt><dd><?= e($t['editado_por']) ?> · <?= e(fechaHora($t['actualizado_en'])) ?></dd><?php endif; ?>
        <?php if ($anulada): ?><dt>Anuló</dt><dd><?= e($t['anulado_por']) ?> · <?= e(fechaHora($t['anulada_en'])) ?> — <?= e($t['motivo_anulacion']) ?></dd><?php endif; ?>
    </dl>
    <div class="tabla"><table>
        <thead><tr><th>Cuenta</th><th>Detalle</th><th class="num">Debe</th><th class="num">Haber</th></tr></thead>
        <tbody>
        <?php $d = $h = 0; foreach ($t['lineas'] as $l): $d += centavos($l['debe']); $h += centavos($l['haber']); ?>
            <tr><td><?= e($l['codigo'] . ' · ' . $l['nombre']) ?></td><td><?= e($l['glosa'] ?: '—') ?></td>
                <td class="num"><?= centavos($l['debe']) ? e(dinero(centavos($l['debe']))) : '' ?></td>
                <td class="num"><?= centavos($l['haber']) ? e(dinero(centavos($l['haber']))) : '' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="2">Totales</th><th class="num"><?= e(dinero($d)) ?></th><th class="num"><?= e(dinero($h)) ?></th></tr></tfoot>
    </table></div>
</section>
<?php if (!$anulada && !$enRevision && puede('transacciones.anular')): ?>
<section class="bloque">
    <h2>Anular asiento</h2>
    <p class="nota">Los asientos no se eliminan. Al anular, permanece en el diario con su motivo y deja de sumar.</p>
    <form method="post" action="<?= e(url('diario.anular')) ?>" class="formulario" data-confirmar="¿Anular este asiento? No se puede revertir.">
        <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
        <label>Motivo<input name="motivo" minlength="5" maxlength="200" required></label>
        <?php if ($firmado): ?><label class="opcion alerta"><input type="checkbox" name="confirmo" value="1" required><span>Entiendo que los informes firmados que lo incluyen dejarán de ser confiables.</span></label><?php endif; ?>
        <button class="boton boton-peligro">Anular asiento</button>
    </form>
</section>
<?php endif; ?>
<?= App\Core\Vista::generar('auditoria/_historial', ['historial' => $historial], null) ?>
