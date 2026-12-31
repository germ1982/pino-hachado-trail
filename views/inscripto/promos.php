<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = 'Promociones';
?>
<h1 class="h3 mb-3">Promociones</h1>
<p class="text-secondary">Si a un inscripto le corresponden varias, se aplica la de mayor descuento.</p>

<ul class="list-group mb-4">
    <?php foreach ($promos as $p): ?>
        <li class="list-group-item d-flex gap-3 align-items-center">
            <span class="me-auto">
                <b><?= Html::encode($p->nombre) ?></b>: <?= (float) $p->porcentaje ?>%
                <?= match ($p->aplica_a) { 'grupo' => "para agrupaciones desde {$p->minimo} inscriptos", 'independiente' => 'para independientes', default => 'para todos' } ?>
                <?= $p->hasta ? 'hasta el ' . date('d/m/Y', strtotime($p->hasta)) : '' ?>
                <?php if (!$p->activa): ?><span class="badge bg-secondary">apagada</span><?php endif ?>
            </span>
            <?= Html::a('Editar', ['promos', 'id' => $p->id]) ?>
            <?= Html::a('Borrar', ['borrar-promo', 'id' => $p->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar la promoción?']]) ?>
        </li>
    <?php endforeach ?>
    <?php if (!$promos): ?><li class="list-group-item">Todavía no hay promociones.</li><?php endif ?>
</ul>

<h2 class="h5"><?= $model->isNewRecord ? 'Nueva promoción' : 'Editar promoción' ?></h2>
<?php $form = ActiveForm::begin() ?>
<div class="row">
    <div class="col-md-6"><?= $form->field($model, 'nombre') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'porcentaje')->input('number', ['min' => 1, 'max' => 100, 'step' => '0.01']) ?></div>
    <div class="col-md-6"><?= $form->field($model, 'aplica_a')->dropDownList(\app\models\Promocion::APLICA) ?></div>
    <div class="col-md-6" id="minimo"><?= $form->field($model, 'minimo')->input('number', ['min' => 1]) ?></div>
    <div class="col-md-6"><?= $form->field($model, 'hasta')->input('date') ?></div>
</div>
<?= $form->field($model, 'activa')->checkbox() ?>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-acento']) ?>
<?= Html::a('Volver a inscriptos', ['index'], ['class' => 'ms-3']) ?>
<?php ActiveForm::end() ?>
<?php
$this->registerJs(<<<'JS'
(function () {
    var quien = document.getElementById('promocion-aplica_a');
    function mostrar() { document.getElementById('minimo').hidden = quien.value !== 'grupo'; }
    quien.addEventListener('change', mostrar);
    mostrar();
})();
JS);