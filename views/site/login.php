<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Ingresar';
?>
<div class="mx-auto" style="max-width: 360px">
    <h1 class="h3 mb-3">Ingresar</h1>
    <?php $form = ActiveForm::begin() ?>
    <?= $form->field($model, 'username')->textInput(['autofocus' => true]) ?>
    <?= $form->field($model, 'password')->passwordInput() ?>
    <?= Html::submitButton('Entrar', ['class' => 'btn btn-dark w-100']) ?>
    <?php ActiveForm::end() ?>
</div>
