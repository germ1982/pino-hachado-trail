<?php

/** @var app\models\Carrera $carrera */

use app\models\Carrera;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Panel de control';
$dias = $carrera->fecha ? (int) ceil((strtotime($carrera->fecha) - time()) / 86400) : null;

$accesos = [
    ['🏔️', 'Carrera', 'Nombre, fecha, textos, logo y PDF', ['admin/carrera']],
    ['🎨', 'Aspecto', 'Estilo, colores y rayos', ['admin/aspecto']],
    ['🏃', 'Distancias', "$distancias cargadas, con fotos y mapas", ['admin/lista', 'tipo' => 'distancia']],
    ['📋', 'Info para corredores', "$secciones secciones", ['admin/lista', 'tipo' => 'seccion']],
    ['📷', 'Fotos y agrupaciones', "$fotos imágenes", ['admin/fotos']],
    ['👤', 'Usuarios', "$usuarios con acceso y cambio de clave", ['admin/usuarios']],
];
?>
<div class="text-center mb-4">
    <h1 class="titulo-panel"><?= Html::encode($carrera->nombre) ?></h1>
    <p class="mb-0">
        Estilo <b><?= Html::encode(Carrera::ESTILOS[$carrera->estilo][0] ?? $carrera->estilo) ?></b>
        <?= $dias !== null && $dias > 0 ? " · faltan <b>$dias</b> días" : '' ?>
    </p>
</div>
<div class="row g-3">
    <?php foreach ($accesos as [$icono, $nombre, $detalle, $ruta]): ?>
        <div class="col-12 col-sm-6 col-lg-4">
            <a class="tarjeta" href="<?= Url::to($ruta) ?>">
                <span class="icono"><?= $icono ?></span>
                <b><?= Html::encode($nombre) ?></b>
                <small><?= Html::encode($detalle) ?></small>
            </a>
        </div>
    <?php endforeach ?>
</div>