<table cellpadding="3">
<thead><tr bgcolor="#5B2D90" color="#FFFFFF"><th width="15%"><b>Fecha</b></th><th width="53%"><b>Asiento / cuenta</b></th><th width="16%" align="right"><b>Debe</b></th><th width="16%" align="right"><b>Haber</b></th></tr></thead>
<?php foreach ($d['asientos'] as $a): $anulada = $a['estado'] === 'anulada'; ?>
<tr bgcolor="#F1F1F1" nobr="true"><td width="15%"><?= e(fecha($a['fecha'])) ?></td><td width="85%"><b><?= e(numeroAsiento($a['id'])) ?></b> · <?= e($a['descripcion']) ?> <font size="7">(<?= e($a['referencia']) ?> · registró <?= e($a['usuario']) ?>)</font><?= $anulada ? ' <font color="#B41414"><b>ANULADO</b></font>' : '' ?></td></tr>
<?php foreach ($a['lineas'] as $l): ?>
<tr nobr="true"><td width="15%"></td><td width="53%"><?= $l['haber'] ? '&nbsp;&nbsp;&nbsp;&nbsp;' : '' ?><?= e($l['codigo'] . ' ' . $l['cuenta']) ?></td><td width="16%" align="right"><?= $l['debe'] ? e(dinero($l['debe'])) : '' ?></td><td width="16%" align="right"><?= $l['haber'] ? e(dinero($l['haber'])) : '' ?></td></tr>
<?php endforeach; endforeach; ?>
<tr bgcolor="#212529" color="#FFFFFF"><td width="68%"><b>Totales (sin anulados)</b></td><td width="16%" align="right"><b><?= e(dinero($d['total_debe'])) ?></b></td><td width="16%" align="right"><b><?= e(dinero($d['total_haber'])) ?></b></td></tr>
</table>
