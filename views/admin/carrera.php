<?php

/** @var app\models\Carrera $model */

use app\helpers\ArchivoHelper;
use app\models\Carrera;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Datos de la carrera';
$quitar = [];
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>
<?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]) ?>
<?= $form->field($model, 'nombre') ?>
<?= $form->field($model, 'lema') ?>
<?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?>
<div class="row">
    <div class="col-md-4"><?= $form->field($model, 'fecha')->input('date') ?></div>
    <div class="col-md-3"><?= $form->field($model, 'hora')->input('time') ?></div>
    <div class="col-md-5"><?= $form->field($model, 'lugar') ?></div>
</div>
<?= $form->field($model, 'link_inscripcion') ?>
<?= $form->field($model, 'territorio_titulo') ?>
<?= $form->field($model, 'territorio_texto')->textarea(['rows' => 4]) ?>
<div class="row">
    <div class="col-md-6"><?= $form->field($model, 'instagram') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'facebook') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'whatsapp') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'email') ?></div>
</div>
<?php foreach (Carrera::ARCHIVOS as $campo => $ancho): ?>
    <div class="mb-3">
        <label class="form-label" for="<?= $campo ?>"><?= Html::encode($model->getAttributeLabel($campo)) ?></label>
        <input class="form-control" type="file" id="<?= $campo ?>" name="<?= $campo ?>" accept="<?= $ancho === null ? '.pdf' : 'image/jpeg,image/png,image/webp' ?>">
        <?php if ($model->$campo): ?>
            <div class="form-text d-flex gap-3 align-items-center mt-1">
                <?= $ancho === null
                    ? Html::a('Ver el actual', ArchivoHelper::url($model->$campo), ['target' => '_blank'])
                    : Html::img(ArchivoHelper::url($model->$campo), ['style' => 'height:60px', 'alt' => '']) ?>
                <?= Html::a('Quitar', ['quitar-archivo', 'campo' => $campo], ['data' => ['method' => 'post', 'confirm' => '¿Quitar este archivo?']]) ?>
            </div>
        <?php endif ?>
    </div>
<?php endforeach ?>
<h2 class="h5 mt-4">Datos opcionales</h2>
<p class="text-secondary">Lo que quede vacío no aparece en la página.</p>
<?= \app\helpers\Campos::formulario($form, $model, Carrera::OPCIONALES) ?>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
<?php ActiveForm::end() ?>
<?php \yii\web\YiiAsset::register($this) ?>
