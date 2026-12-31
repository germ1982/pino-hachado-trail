<?php

/** @var app\models\Usuario[] $usuarios */

use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = 'Usuarios';

$campo = static fn (string $nombre, string $texto, string $tipo = 'password') => Html::tag(
    'label',
    Html::encode($texto) . Html::input($tipo, $nombre, '', [
        'class' => 'form-control', 'required' => true,
        'autocomplete' => $nombre === 'actual' ? 'current-password' : ($tipo === 'password' ? 'new-password' : 'off'),
    ]),
    ['class' => 'form-label d-block mb-3']
);
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>

<div class="row g-4">
    <div class="col-md-6">
        <h2 class="h5">Cambiar mi clave</h2>
        <?= Html::beginForm(['usuarios']) ?>
            <?= Html::hiddenInput('accion', 'clave') ?>
            <?= $campo('actual', 'Clave actual') ?>
            <?= $campo('clave', 'Clave nueva') ?>
            <?= $campo('repetir', 'Repetir clave nueva') ?>
            <?= Html::submitButton('Cambiar clave', ['class' => 'btn btn-dark']) ?>
        <?= Html::endForm() ?>
    </div>
    <div class="col-md-6">
        <h2 class="h5">Agregar usuario</h2>
        <?= Html::beginForm(['usuarios']) ?>
            <?= Html::hiddenInput('accion', 'nuevo') ?>
            <?= $campo('username', 'Usuario', 'text') ?>
            <?= $campo('clave', 'Clave') ?>
            <?= $campo('repetir', 'Repetir clave') ?>
            <?= Html::submitButton('Crear usuario', ['class' => 'btn btn-success']) ?>
        <?= Html::endForm() ?>
    </div>
</div>

<h2 class="h5 mt-4">Quiénes pueden entrar</h2>
<ul class="list-group">
    <?php foreach ($usuarios as $u): ?>
        <li class="list-group-item d-flex justify-content-between">
            <span><?= Html::encode($u->username) ?></span>
            <?= $u->id === (int) Yii::$app->user->id
                ? '<span class="text-secondary">sos vos</span>'
                : Html::a('Borrar', ['borrar-usuario', 'id' => $u->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar este usuario?']]) ?>
        </li>
    <?php endforeach ?>
</ul>