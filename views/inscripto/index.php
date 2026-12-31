<?php

use yii\helpers\Html;
use yii\helpers\Url;

\yii\web\YiiAsset::register($this);
$this->title = 'Inscriptos';
$plata = static fn ($n) => '$ ' . number_format((float) $n, 0, ',', '.');
$pagaron = count(array_filter($todos, static fn ($i) => $i->monto > 0));
$resumen = [
    'Inscriptos' => count($todos),
    'Pagaron' => $pagaron,
    'Sin pago' => count($todos) - $pagaron,
    'Recaudado' => $plata(array_sum(array_map(static fn ($i) => (float) $i->monto, $todos))),
];

foreach ($distancias as $d) {
    $resumen[$d->nombre] = count(array_filter($todos, static fn ($i) => (int) $i->distancia_id === (int) $d->id));
}

$filtro = array_filter(['q' => $q, 'distancia' => $distancia, 'pago' => $pago], 'strlen');
?>
<h1 class="titulo-panel h2 text-center mb-3">Inscriptos</h1>

<div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
    <?php foreach ($resumen as $nombre => $valor): ?>
        <div class="resumen"><b><?= Html::encode($valor) ?></b><small><?= Html::encode($nombre) ?></small></div>
    <?php endforeach ?>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Agregar inscripto', ['editar'], ['class' => 'btn btn-acento me-auto']) ?>
    <?= Html::a('Bajar para Excel', ['exportar'] + $filtro, ['class' => 'btn btn-outline-light rounded-pill']) ?>
</div>

<?= Html::beginForm(Url::to(['index']), 'get', ['class' => 'row g-2 mb-3']) ?>
    <?php if (!Yii::$app->urlManager->enablePrettyUrl): ?><?= Html::hiddenInput('r', 'inscripto/index') ?><?php endif ?>
    <div class="col-12 col-md-5"><?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Buscar por apellido, nombre o DNI']) ?></div>
    <div class="col-6 col-md-3"><?= Html::dropDownList('distancia', $distancia, array_column($distancias, 'nombre', 'id'), ['class' => 'form-select', 'prompt' => 'Todas las distancias']) ?></div>
    <div class="col-6 col-md-2"><?= Html::dropDownList('pago', $pago, ['si' => 'Pagaron', 'no' => 'Sin pago'], ['class' => 'form-select', 'prompt' => 'Todos']) ?></div>
    <div class="col-12 col-md-2"><?= Html::submitButton('Filtrar', ['class' => 'btn btn-acento w-100']) ?></div>
<?= Html::endForm() ?>

<?php if (!$items): ?>
    <p class="text-center text-secondary mt-4"><?= $todos ? 'Ningún inscripto coincide con el filtro.' : 'Todavía no cargaste inscriptos.' ?></p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Apellido y nombre</th><th>DNI</th><th>Teléfono</th><th>Distancia</th><th>Pago</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($items as $i): ?>
                    <tr>
                        <td><?= Html::encode("$i->apellido, $i->nombre") ?></td>
                        <td><?= Html::encode($i->dni) ?></td>
                        <td><?= Html::encode($i->telefono) ?></td>
                        <td><?= Html::encode($i->distancia->nombre ?? 'Sin distancia') ?></td>
                        <td>
                            <?php if ($i->monto > 0): ?>
                                <span class="badge bg-success"><?= $plata($i->monto) ?></span> <small><?= Html::encode($i->medio_pago) ?></small>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Sin pago</span>
                            <?php endif ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?= Html::a('Editar', ['editar', 'id' => $i->id]) ?>
                            <?= Html::a('Borrar', ['borrar', 'id' => $i->id], ['class' => 'text-danger ms-2', 'data' => ['method' => 'post', 'confirm' => "¿Borrar a $i->apellido, $i->nombre?"]]) ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
