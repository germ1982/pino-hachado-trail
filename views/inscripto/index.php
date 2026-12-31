<?php

use yii\helpers\Html;
use yii\helpers\Url;

\yii\web\YiiAsset::register($this);
$this->title = 'Inscriptos';
$plata = static fn ($n) => '$ ' . number_format((float) $n, 0, ',', '.');
$estados = ['debe' => 'Deben', 'pagado' => 'Pagado completo', 'favor' => 'Saldo a favor', 'sin_precio' => 'Sin precio'];
$resumen = [
    'Inscriptos' => count($todas),
    'Pagado completo' => count(array_filter($todas, static fn ($c) => in_array($c['estado'], ['pagado', 'favor'], true))),
    'Recaudado' => $plata(array_sum(array_column($todas, 'pagado'))),
    'Falta cobrar' => $plata(array_sum(array_map(static fn ($c) => max(0, (float) $c['saldo']), $todas))),
];

foreach ($distancias as $d) {
    $cantidad = count(array_filter($todas, static fn ($c) => (int) $c['inscripcion']->distancia_id === (int) $d->id));
    $resumen[$d->nombre] = $d->cupo ? "$cantidad / {$d->cupo}" : $cantidad;
}
?>
<h1 class="titulo-panel h2 text-center mb-3">Inscriptos</h1>

<div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
    <?php foreach ($resumen as $nombre => $valor): ?>
        <div class="resumen"><b><?= Html::encode($valor) ?></b><small><?= Html::encode($nombre) ?></small></div>
    <?php endforeach ?>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Agregar inscripto', ['editar'], ['class' => 'btn btn-acento']) ?>
    <?= Html::a('Importar listado', ['importar'], ['class' => 'btn btn-outline-light rounded-pill']) ?>
    <?= Html::a('Promociones', ['promos'], ['class' => 'btn btn-outline-light rounded-pill me-auto']) ?>
    <?= Html::a('Bajar para Excel', ['exportar'] + array_filter($filtro, 'strlen'), ['class' => 'btn btn-outline-light rounded-pill']) ?>
</div>

<?= Html::beginForm(Url::to(['index']), 'get', ['class' => 'row g-2 mb-3']) ?>
    <?php if (!Yii::$app->urlManager->enablePrettyUrl): ?><?= Html::hiddenInput('r', 'inscripto/index') ?><?php endif ?>
    <div class="col-12 col-md-4"><?= Html::textInput('q', $filtro['q'], ['class' => 'form-control', 'placeholder' => 'Apellido, nombre o DNI']) ?></div>
    <div class="col-4 col-md-2"><?= Html::dropDownList('distancia', $filtro['distancia'], array_column($distancias, 'nombre', 'id'), ['class' => 'form-select', 'prompt' => 'Distancia']) ?></div>
    <div class="col-4 col-md-2"><?= Html::dropDownList('grupo', $filtro['grupo'], [0 => 'Independiente'] + array_column($grupos, 'nombre', 'id'), ['class' => 'form-select', 'prompt' => 'Agrupación']) ?></div>
    <div class="col-4 col-md-2"><?= Html::dropDownList('estado', $filtro['estado'], $estados, ['class' => 'form-select', 'prompt' => 'Estado']) ?></div>
    <div class="col-12 col-md-2"><?= Html::submitButton('Filtrar', ['class' => 'btn btn-acento w-100']) ?></div>
<?= Html::endForm() ?>

<?php if (!$cuentas): ?>
    <p class="text-center text-secondary mt-4"><?= $todas ? 'Ningún inscripto coincide con el filtro.' : 'Todavía no cargaste inscriptos.' ?></p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Apellido y nombre</th><th>Distancia</th><th>Agrupación</th><th class="text-end">A pagar</th><th class="text-end">Pagado</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($cuentas as $id => $c): ?>
                    <?php $i = $c['inscripcion']; $nombre = "{$i->persona->apellido}, {$i->persona->nombre}"; ?>
                    <tr>
                        <td><?= Html::encode($nombre) ?><br><small class="text-secondary"><?= Html::encode($i->persona->dni) ?></small></td>
                        <td><?= Html::encode($i->distancia->nombre ?? '—') ?></td>
                        <td><?= Html::encode($i->agrupacion->nombre ?? 'Independiente') ?></td>
                        <td class="text-end text-nowrap">
                            <?= $c['a_pagar'] === null ? '—' : $plata($c['a_pagar']) ?>
                            <?php if ($c['descuento'] > 0): ?><br><small class="text-secondary">−<?= (float) $c['descuento'] ?>%</small><?php endif ?>
                        </td>
                        <td class="text-end text-nowrap"><?= $plata($c['pagado']) ?></td>
                        <td><?= $this->render('_estado', ['c' => $c]) ?></td>
                        <td class="text-end text-nowrap">
                            <?= Html::a('Ver / cobrar', ['editar', 'id' => $id]) ?>
                            <?= Html::a('Borrar', ['borrar', 'id' => $id], ['class' => 'text-danger ms-2', 'data' => ['method' => 'post', 'confirm' => "¿Borrar la inscripción de $nombre y sus pagos?"]]) ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
