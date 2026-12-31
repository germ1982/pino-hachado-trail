<?php

use app\helpers\ArchivoHelper;
use app\models\Foto;
use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = 'Fotos y sponsors';
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>
<?= Html::beginForm(['fotos'], 'post', ['enctype' => 'multipart/form-data', 'class' => 'row g-2 mb-4']) ?>
    <div class="col-md-3"><?= Html::dropDownList('tipo', 'galeria', Foto::TIPOS, ['class' => 'form-select']) ?></div>
    <div class="col-md-3"><?= Html::textInput('titulo', '', ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => 'Nombre (agrupación o sponsor)']) ?></div>
    <div class="col-md-4"><input class="form-control" type="file" name="fotos[]" multiple required accept="image/jpeg,image/png,image/webp"></div>
    <div class="col-md-2"><?= Html::submitButton('Subir', ['class' => 'btn btn-success w-100']) ?></div>
<?= Html::endForm() ?>
<div class="row g-3">
    <?php foreach ($fotos as $foto): ?>
        <div class="col-6 col-md-3">
            <div class="card">
                <?= Html::img(ArchivoHelper::url($foto->archivo), ['class' => 'card-img-top', 'style' => 'height:140px;object-fit:contain', 'alt' => '']) ?>
                <div class="card-body p-2 d-flex justify-content-between">
                    <span><?= Html::encode(Foto::TIPOS[$foto->tipo] . ($foto->titulo ? ": {$foto->titulo}" : '')) ?></span>
                    <?= Html::a('Borrar', ['borrar-foto', 'id' => $foto->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar la foto?']]) ?>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
