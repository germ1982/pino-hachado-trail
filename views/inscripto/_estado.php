<?php

$plata = static fn ($n) => '$ ' . number_format((float) $n, 0, ',', '.');
[$clase, $texto] = match ($c['estado']) {
    'debe' => ['bg-warning text-dark', 'Debe ' . $plata($c['saldo'])],
    'pagado' => ['bg-success', 'Pagado'],
    'favor' => ['bg-info text-dark', 'A favor ' . $plata(-$c['saldo'])],
    default => ['bg-secondary', 'Sin precio'],
};
?>
<span class="badge <?= $clase ?>"><?= $texto ?></span>
