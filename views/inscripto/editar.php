<?php

use app\models\Pago;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = $inscripcion->isNewRecord ? 'Nuevo inscripto' : 'Ficha del inscripto';
$plata = static fn ($n) => '$ ' . number_format((float) $n, 0, ',', '.');
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>

<?php if ($cuenta): ?>
    <div class="card card-body mb-4">
        <h2 class="h5">Pagos <?= $this->render('_estado', ['c' => $cuenta]) ?></h2>
        <p class="mb-2">
            <?php if ($cuenta['a_pagar'] !== null): ?>
                Precio <?= $plata($cuenta['precio']) ?><?= $cuenta['descuento'] > 0 ? ' − ' . (float) $cuenta['descuento'] . '% de descuento' : '' ?>
                = <b>a pagar <?= $plata($cuenta['a_pagar']) ?></b> ·
            <?php else: ?>
                Falta el precio: cargalo en la distancia o acá abajo. ·
            <?php endif ?>
            pagado <?= $plata($cuenta['pagado']) ?>
        </p>
        <?php foreach ($inscripcion->pagos as $pago): ?>
            <div class="d-flex gap-3 border-top py-1">
                <span><?= date('d/m/Y', strtotime($pago->fecha)) ?></span>
                <b><?= $plata($pago->monto) ?></b>
                <span class="me-auto"><?= Html::encode(implode(' · ', array_filter([$pago->medio, $pago->nota]))) ?></span>
                <?= Html::a('Borrar', ['borrar-pago', 'id' => $pago->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar este pago?']]) ?>
            </div>
        <?php endforeach ?>
        <?= Html::beginForm(['pagar', 'id' => $inscripcion->id], 'post', ['class' => 'row g-2 mt-2']) ?>
            <div class="col-6 col-md-3"><input type="number" name="Pago[monto]" class="form-control" placeholder="Monto" min="0.01" step="0.01" value="<?= $cuenta['saldo'] > 0 ? $cuenta['saldo'] : '' ?>" required></div>
            <div class="col-6 col-md-3"><input type="date" name="Pago[fecha]" class="form-control" value="<?= date('Y-m-d') ?>"></div>
            <div class="col-6 col-md-2"><?= Html::dropDownList('Pago[medio]', null, array_combine(Pago::MEDIOS, Pago::MEDIOS), ['class' => 'form-select', 'prompt' => 'Medio']) ?></div>
            <div class="col-6 col-md-2"><input name="Pago[nota]" class="form-control" placeholder="Nota" maxlength="255"></div>
            <div class="col-12 col-md-2"><?= Html::submitButton('Cobrar', ['class' => 'btn btn-acento w-100']) ?></div>
        <?= Html::endForm() ?>
    </div>
<?php endif ?>

<?php $form = ActiveForm::begin() ?>
<div class="row">
    <div class="col-md-6"><?= $form->field($persona, 'apellido') ?></div>
    <div class="col-md-6"><?= $form->field($persona, 'nombre') ?></div>
    <div class="col-md-4"><?= $form->field($persona, 'dni') ?></div>
    <div class="col-md-4"><?= $form->field($persona, 'telefono') ?></div>
    <div class="col-md-4"><?= $form->field($persona, 'email') ?></div>
    <div class="col-md-6"><?= $form->field($inscripcion, 'distancia_id')->dropDownList(array_column($distancias, 'nombre', 'id'), ['prompt' => 'Elegir…']) ?></div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="grupo">Agrupación o escuela</label>
        <?= Html::textInput('grupo', $grupo, ['id' => 'grupo', 'class' => 'form-control', 'list' => 'grupos', 'maxlength' => 80, 'autocomplete' => 'off', 'placeholder' => 'Vacío = Independiente']) ?>
        <datalist id="grupos">
            <?php foreach ($grupos as $g): ?><option value="<?= Html::encode($g->nombre) ?>"></option><?php endforeach ?>
        </datalist>
    </div>
    <div class="col-md-6"><?= $form->field($inscripcion, 'fecha')->input('date') ?></div>
    <div class="col-md-6"><?= $form->field($inscripcion, 'precio')->input('number', ['min' => 0, 'step' => '0.01'])->hint('Vacío = el precio de la distancia.') ?></div>
    <div class="col-12"><?= $form->field($inscripcion, 'nota')->textInput(['placeholder' => 'Talle de remera, lo que haga falta']) ?></div>
</div>
<details class="mb-3">
    <summary>Datos opcionales del corredor (emergencia, salud, dorsal, remera, kit)</summary>
    <div class="mt-3">
        <?= \app\helpers\Campos::formulario($form, $persona, \app\models\Persona::OPCIONALES) ?>
        <?= \app\helpers\Campos::formulario($form, $inscripcion, \app\models\Inscripcion::OPCIONALES) ?>
    </div>
</details>
<?= Html::submitButton('Guardar', ['class' => 'btn btn-acento']) ?>
<?= Html::a('Volver a la lista', ['index'], ['class' => 'ms-3']) ?>
<?php ActiveForm::end() ?>
