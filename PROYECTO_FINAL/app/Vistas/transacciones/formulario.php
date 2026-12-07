<?php
$filas = $lineas ?: [[], []];
if (count($filas) < 2) $filas[] = [];
// DRY: $fila dibuja una línea del asiento; sirve para las filas iniciales y para la plantilla del botón "+ Línea".
$fila = function (array $l, int|string $i) use ($cuentas) { ?>
    <tr>
        <td><select name="cuenta[<?= $i ?>]" aria-label="Cuenta"><option value="">Elige una cuenta…</option>
            <?php foreach ($cuentas as $c): ?><option value="<?= (int) $c['id'] ?>"<?= ($l['cuenta_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['codigo'] . ' · ' . $c['nombre']) ?></option><?php endforeach; ?>
        </select></td>
        <td><input name="glosa[<?= $i ?>]" value="<?= e($l['glosa'] ?? '') ?>" maxlength="120" aria-label="Detalle"></td>
        <td><input name="debe[<?= $i ?>]" value="<?= e($l['debe'] ?? '') ?>" inputmode="decimal" class="num" data-debe aria-label="Debe (enviar a)"></td>
        <td><input name="haber[<?= $i ?>]" value="<?= e($l['haber'] ?? '') ?>" inputmode="decimal" class="num" data-haber aria-label="Haber (retirar de)"></td>
        <td><button type="button" class="quitar" data-quitar aria-label="Quitar línea">×</button></td>
    </tr>
<?php }; ?>
<header class="titulo"><div><p class="rotulo">Diario general</p><h1><?= $actual ? 'Corregir ' . e(numeroAsiento((int) $actual['id'])) : 'Nuevo asiento' ?></h1></div></header>
<?php if (isset($errores['general'])): ?><div class="aviso aviso-error"><?= e($errores['general']) ?></div><?php endif; ?>
<form method="post" action="<?= e(url($actual ? 'diario.editar' : 'diario.nuevo', $actual ? ['id' => $actual['id']] : [])) ?>" class="bloque formulario" id="asiento">
    <?= csrf() ?>
    <div class="rejilla-form">
        <label>Fecha<input type="date" name="fecha" value="<?= e($datos['fecha']) ?>" max="<?= date('Y-m-d') ?>" required><?= errorCampo($errores, 'fecha') ?></label>
        <label>Referencia<input name="referencia" value="<?= e($datos['referencia']) ?>" maxlength="40" placeholder="Factura, cheque…"></label>
        <label class="ancho">Descripción<input name="descripcion" value="<?= e($datos['descripcion']) ?>" maxlength="200" required><?= errorCampo($errores, 'descripcion') ?></label>
    </div>
    <div class="tabla"><table class="editor">
        <thead><tr><th>Cuenta</th><th>Detalle</th><th class="num">Debe<small>Enviar a</small></th><th class="num">Haber<small>Retirar de</small></th><th></th></tr></thead>
        <tbody id="lineas"><?php foreach (array_values($filas) as $i => $l) $fila($l, $i); ?></tbody>
        <tfoot><tr><th colspan="2"><button type="button" class="boton boton-claro" id="agregar">+ Línea</button> <span id="cuadre" class="chip"></span></th>
            <th class="num" id="totalDebe">0.00</th><th class="num" id="totalHaber">0.00</th><th></th></tr></tfoot>
    </table></div>
    <template id="plantillaLinea"><?php $fila([], '__i__'); ?></template>
    <?= errorCampo($errores, 'lineas') ?>
    <?php if ($firmado): ?><label class="opcion alerta"><input type="checkbox" name="confirmo" value="1" required><span>Entiendo que los informes firmados que incluyen este asiento dejarán de ser confiables.</span></label><?php endif; ?>
    <p class="acciones"><button class="boton">Guardar asiento</button> <a class="boton boton-claro" href="<?= e(url('diario')) ?>">Cancelar</a></p>
</form>
<script src="assets/js/asiento.js" defer></script>
