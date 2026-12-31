<?php

use app\models\Inscripto;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = $model->isNewRecord ? 'Nuevo inscripto' : 'Editar inscripto';
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>
<?php $form = ActiveForm::begin() ?>
<div class="row">
    <div class="col-md-6"><?= $form->field($model, 'apellido') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'nombre') ?></div>
    <div class="col-md-4"><?= $form->field($model, 'dni') ?></div>
    <div class="col-md-4"><?= $form->field($model, 'telefono') ?></div>
    <div class="col-md-4"><?= $form->field($model, 'email') ?></div>
    <div class="col-md-6"><?= $form->field($model, 'distancia_id')->dropDownList(array_column($distancias, 'nombre', 'id'), ['prompt' => 'Elegir…']) ?></div>
    <div class="col-md-6"><?= $form->field($model, 'fecha_inscripcion')->input('date') ?></div>
    <div class="col-md-4"><?= $form->field($model, 'monto')->input('number', ['min' => 0, 'step' => '0.01']) ?></div>
    <div class="col-md-4"><?= $form->field($model, 'fecha_pago')->input('date') ?></div>
    <div class="col-md-4"><?= $form->field($model, 'medio_pago')->dropDownList(array_combine(Inscripto::MEDIOS, Inscripto::MEDIOS), ['prompt' => '—']) ?></div>
    <div class="col-12"><?= $form->field($model, 'nota')->textInput(['placeholder' => 'Talle de remera, seña, lo que haga falta']) ?></div>
</div>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-acento']) ?>
<?= Html::a('Cancelar', ['index'], ['class' => 'ms-3']) ?>
<?php ActiveForm::end() ?>
