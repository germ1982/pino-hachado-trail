<?php

/** @var app\models\Carrera $model */

use app\models\Carrera;
use yii\helpers\Html;
use yii\helpers\Json;

$this->title = 'Aspecto';
$paletas = [];

foreach (array_keys(Carrera::ESTILOS) as $estilo) {
    $paletas[$estilo] = Carrera::paletas($estilo);
}
?>
<h1 class="titulo-panel text-center">Aspecto</h1>

<?= Html::beginForm(['aspecto'], 'post', ['id' => 'aspecto']) ?>
    <h2 class="h5">1. Estilo</h2>
    <div class="row g-3 mb-4">
        <?php foreach (Carrera::ESTILOS as $clave => [$nombre]): ?>
            <div class="col-6 col-lg-3">
                <label class="tarjeta opcion">
                    <input type="radio" name="Carrera[estilo]" value="<?= $clave ?>" <?= $model->estilo === $clave ? 'checked' : '' ?>>
                    <b><?= Html::encode($nombre) ?></b>
                </label>
            </div>
        <?php endforeach ?>
    </div>

    <h2 class="h5">2. Colores</h2>
    <div class="row g-2 mb-3" id="paletas"></div>

    <details class="mb-3">
        <summary>Ajustar los colores a mano</summary>
        <div class="row mt-2">
            <?php foreach (['color_principal', 'color_acento', 'color_fondo'] as $color): ?>
                <div class="col-4">
                    <label class="form-label" for="<?= $color ?>"><?= Html::encode($model->getAttributeLabel($color)) ?></label>
                    <input type="color" class="form-control form-control-color" id="<?= $color ?>" name="Carrera[<?= $color ?>]" value="<?= Html::encode($model->$color) ?>">
                </div>
            <?php endforeach ?>
        </div>
    </details>

    <div class="form-check form-switch mb-3">
        <input type="hidden" name="Carrera[rayos]" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="rayos" name="Carrera[rayos]" value="1" <?= $model->rayos ? 'checked' : '' ?>>
        <label class="form-check-label" for="rayos">Rayos en la portada</label>
    </div>

    <?= Html::submitButton('Guardar aspecto', ['class' => 'btn btn-acento']) ?>
<?= Html::endForm() ?>

<h2 class="h5 mt-4">Así se ve ahora</h2>
<iframe class="vista" src="<?= Html::encode(Yii::$app->homeUrl) ?>" title="Vista de la página"></iframe>
<?php
$json = Json::htmlEncode($paletas);
$this->registerJs(<<<JS
(function () {
    var paletas = $json, campos = ['color_principal', 'color_acento', 'color_fondo'];
    var caja = document.getElementById('paletas');

    function pintar(aplicarPrimera) {
        var estilo = document.querySelector('[name="Carrera[estilo]"]:checked').value;
        caja.innerHTML = '';

        Object.keys(paletas[estilo]).forEach(function (nombre, i) {
            var colores = paletas[estilo][nombre];
            var col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-lg-2';
            var boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'tarjeta paleta';
            boton.innerHTML = '<span class="muestras"></span><small></small>';
            boton.querySelector('small').textContent = nombre;
            colores.forEach(function (c) {
                var m = document.createElement('i');
                m.style.background = c;
                boton.querySelector('.muestras').appendChild(m);
            });

            function elegir() {
                campos.forEach(function (n, j) { document.getElementById(n).value = colores[j]; });
                caja.querySelectorAll('.paleta').forEach(function (b) { b.classList.toggle('elegida', b === boton); });
            }

            boton.addEventListener('click', elegir);
            col.appendChild(boton);
            caja.appendChild(col);

            var actual = campos.every(function (n, j) { return document.getElementById(n).value === colores[j]; });
            if (actual) boton.classList.add('elegida');
            if (aplicarPrimera && i === 0) elegir();
        });
    }

    document.querySelectorAll('[name="Carrera[estilo]"]').forEach(function (r) {
        r.addEventListener('change', function () { pintar(true); });
    });
    pintar(false);
})();
JS);