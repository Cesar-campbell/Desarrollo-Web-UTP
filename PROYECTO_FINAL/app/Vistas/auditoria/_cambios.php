<?php
$antes = json_decode($h['old_values'] ?? 'null', true) ?? [];
$despues = json_decode($h['new_values'] ?? 'null', true) ?? [];
$texto = static function (mixed $v): string {
    if ($v === null || $v === '') return '—';
    return is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $v;
};
$campos = array_keys($antes + $despues);
if ($antes && $despues) {
    $campos = array_filter($campos, fn($c) => ($antes[$c] ?? null) !== ($despues[$c] ?? null));
}
if ($campos): ?>
<details>
    <summary>Ver datos <?= $antes && $despues ? '(antes y después)' : '' ?></summary>
    <div class="tabla"><table class="cambios">
        <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
        <tbody>
        <?php foreach ($campos as $c): ?>
            <tr><th><?= e(str_replace('_', ' ', (string) $c)) ?></th><td class="antes"><?= e($texto($antes[$c] ?? null)) ?></td><td class="despues"><?= e($texto($despues[$c] ?? null)) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</details>
<?php endif; ?>
