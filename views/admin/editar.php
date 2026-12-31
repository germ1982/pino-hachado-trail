<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = $model->isNewRecord ? 'Agregar' : 'Editar';
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>
<?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]) ?>
<?php if ($tipo === 'distancia'): ?>
    <?= $form->field($model, 'nombre') ?>
    <?= $form->field($model, 'titulo') ?>
    <?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?>
    <?= $form->field($model, 'desnivel')->input('number') ?>
    <?= $form->field($model, 'hora_largada')->input('time') ?>
    <?= $form->field($model, 'precio')->input('number', ['min' => 0, 'step' => '0.01']) ?>
    <?php foreach (\app\models\Distancia::ARCHIVOS as $campo => $ancho): ?>
        <div class="mb-3">
            <label class="form-label" for="<?= $campo ?>"><?= Html::encode($model->getAttributeLabel($campo)) ?></label>
            <input class="form-control" type="file" id="<?= $campo ?>" name="<?= $campo ?>" accept="image/jpeg,image/png,image/webp">
            <?php if ($model->$campo): ?>
                <?= Html::img(\app\helpers\ArchivoHelper::url($model->$campo), ['style' => 'height:80px', 'class' => 'mt-2', 'alt' => '']) ?>
            <?php endif ?>
        </div>
    <?php endforeach ?>

    <div class="mb-3">
        <label class="form-label" for="recorrido">Más fotos del circuito (podés elegir varias)</label>
        <input class="form-control" type="file" id="recorrido" name="recorrido[]" multiple accept="image/jpeg,image/png,image/webp">
        <div class="d-flex flex-wrap gap-3 mt-2">
            <?php foreach ($model->isNewRecord ? [] : $model->fotos as $foto): ?>
                <div class="text-center">
                    <?= Html::img(\app\helpers\ArchivoHelper::url($foto->archivo), ['style' => 'height:80px', 'alt' => '']) ?><br>
                    <?= Html::a('Borrar', ['borrar-foto', 'id' => $foto->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar la foto?']]) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="gpx"><?= Html::encode($model->getAttributeLabel('gpx')) ?></label>
        <input class="form-control" type="file" id="gpx" name="gpx" accept=".gpx">
        <?php if ($model->gpx): ?><div class="form-text"><?= Html::a('Bajar el actual', \app\helpers\ArchivoHelper::url($model->gpx), ['download' => true]) ?></div><?php endif ?>
    </div>
    <h2 class="h5 mt-4">Datos opcionales</h2>
    <p class="text-secondary">Lo que quede vacío no aparece en la página.</p>
    <?= \app\helpers\Campos::formulario($form, $model, \app\models\Distancia::OPCIONALES) ?>
<?php else: ?>
    <?= $form->field($model, 'titulo') ?>
    <?= $form->field($model, 'texto')->textarea(['rows' => 8]) ?>
    <?= $form->field($model, 'visible')->checkbox() ?>
<?php endif ?>
<?= $form->field($model, 'orden')->input('number') ?>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
<?= Html::a('Cancelar', ['lista', 'tipo' => $tipo], ['class' => 'btn btn-link']) ?>
<?php ActiveForm::end() ?>
