<?php use App\Core\Vista; ?>
<table cellpadding="3">
<?= Vista::generar('pdf/_seccion', ['nombre' => 'Activo', 's' => $d['activo']], null) ?>
<?= Vista::generar('pdf/_seccion', ['nombre' => 'Pasivo', 's' => $d['pasivo']], null) ?>
<?= Vista::generar('pdf/_seccion', ['nombre' => 'Patrimonio', 's' => $d['patrimonio'], 'extra' => ['Resultado del ejercicio (acumulado)', $d['resultado_acumulado']], 'total' => $d['total_patrimonio']], null) ?>
<tr bgcolor="#212529" color="#FFFFFF" nobr="true"><td width="78%"><b>Total activo</b></td><td width="22%" align="right"><b><?= e(dinero($d['activo']['total'], true)) ?></b></td></tr>
<tr bgcolor="#5B2D90" color="#FFFFFF" nobr="true"><td width="78%"><b>Total pasivo + patrimonio</b></td><td width="22%" align="right"><b><?= e(dinero($d['total_pasivo_patrimonio'], true)) ?></b></td></tr>
</table>
<p><b><?= $d['cuadra'] ? 'Ecuación contable verificada: Activo = Pasivo + Patrimonio.' : 'ATENCIÓN: el balance no cuadra.' ?></b></p>
