<?php use App\Core\Vista; ?>
<div class="balance">
    <div class="tabla"><table class="informe">
        <?= Vista::generar('informes/_seccion', ['nombre' => 'Activo', 's' => $d['activo']], null) ?>
    </table></div>
    <div class="tabla"><table class="informe">
        <?= Vista::generar('informes/_seccion', ['nombre' => 'Pasivo', 's' => $d['pasivo']], null) ?>
        <?= Vista::generar('informes/_seccion', ['nombre' => 'Patrimonio', 's' => $d['patrimonio'],
            'extra' => ['Resultado del ejercicio (acumulado)', $d['resultado_acumulado']], 'total' => $d['total_patrimonio']], null) ?>
    </table></div>
</div>
<p class="ecuacion <?= $d['cuadra'] ? 'bien' : 'mal' ?>">
    <span>Activo <b><?= e(dinero($d['activo']['total'], true)) ?></b></span> <i><?= $d['cuadra'] ? '=' : '≠' ?></i>
    <span>Pasivo + Patrimonio <b><?= e(dinero($d['total_pasivo_patrimonio'], true)) ?></b></span>
</p>
