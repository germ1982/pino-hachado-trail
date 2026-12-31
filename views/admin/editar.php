<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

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
<?php else: ?>
    <?= $form->field($model, 'titulo') ?>
    <?= $form->field($model, 'texto')->textarea(['rows' => 8]) ?>
    <?= $form->field($model, 'visible')->checkbox() ?>
<?php endif ?>
<?= $form->field($model, 'orden')->input('number') ?>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
<?= Html::a('Cancelar', ['lista', 'tipo' => $tipo], ['class' => 'btn btn-link']) ?>
<?php ActiveForm::end() ?>
