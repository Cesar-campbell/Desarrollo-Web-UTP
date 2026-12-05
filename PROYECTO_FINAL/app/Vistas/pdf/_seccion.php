<tr bgcolor="#F1F1F1" nobr="true"><td width="100%"><b><?= e($nombre) ?></b></td></tr>
<?php foreach ($s['cuentas'] as $c): ?>
<tr nobr="true"><td width="14%"><?= e($c['codigo']) ?></td><td width="64%"><?= e($c['nombre']) ?></td><td width="22%" align="right"><?= e(dinero($c['monto'])) ?></td></tr>
<?php endforeach; if (isset($extra)): ?>
<tr nobr="true"><td width="14%">—</td><td width="64%"><?= e($extra[0]) ?></td><td width="22%" align="right"><?= e(dinero($extra[1])) ?></td></tr>
<?php endif; ?>
<tr nobr="true"><td width="14%"></td><td width="64%"><i>Total <?= e(mb_strtolower($nombre)) ?></i></td><td width="22%" align="right"><b><?= e(dinero($total ?? $s['total'])) ?></b></td></tr>
