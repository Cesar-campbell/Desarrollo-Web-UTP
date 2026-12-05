<?php use App\Modelos\Auditoria; if (!empty($historial)): ?>
<section class="bloque">
    <h2>Historial de este registro</h2>
    <ol class="linea-tiempo">
        <?php foreach ($historial as $h): ?>
            <li>
                <p><b><?= e(Auditoria::ACCIONES[$h['action']] ?? $h['action']) ?></b> por <b><?= e($h['user_name']) ?></b>
                    <span class="tenue">· <?= e(fechaHora($h['created_at'])) ?> · IP <?= e($h['ip_address']) ?></span></p>
                <?= App\Core\Vista::generar('auditoria/_cambios', ['h' => $h], null) ?>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>
