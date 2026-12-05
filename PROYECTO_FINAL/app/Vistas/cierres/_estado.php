<?php if ($c['estado'] === 'solicitado'): ?>
    <span class="chip chip-espera">En revisión</span>
<?php elseif ($c['estado'] === 'rechazado'): ?>
    <span class="chip">Rechazado</span>
<?php elseif ($c['confiable']): ?>
    <span class="chip chip-bien">✔ Confiable</span>
<?php else: ?>
    <span class="chip chip-mal">✖ No confiable</span>
<?php endif; ?>
