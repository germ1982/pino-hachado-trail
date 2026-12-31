<?php

/** @var app\models\Carrera $carrera */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Panel de Control';
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

// Mismo diseño que el panel de Altura Running: botones píldora con ícono animado.
$secciones = [
    ['Inscriptos', ['inscripto/index'], 'fa-users fa-bounce'],
    ['Carrera', ['admin/carrera'], 'fa-mountain fa-bounce'],
    ['Aspecto', ['admin/aspecto'], 'fa-palette fa-beat'],
    ['Distancias', ['admin/lista', 'tipo' => 'distancia'], 'fa-person-running fa-shake'],
    ['Info', ['admin/lista', 'tipo' => 'seccion'], 'fa-clipboard-list fa-fade'],
    ['Fotos', ['admin/fotos'], 'fa-camera fa-beat'],
    ['Usuarios', ['admin/usuarios'], 'fa-user-gear fa-beat'],
    ['Ver la página', Yii::$app->homeUrl, 'fa-eye fa-fade'],
];
?>
<div class="d-flex justify-content-center">
    <div class="neon-container text-center">
        <h1 class="titulo-panel h3 pb-3">Panel de Control</h1>
        <?php foreach ($secciones as [$texto, $ruta, $icono]): ?>
            <a class="btn-neon-pill" href="<?= Url::to($ruta) ?>">
                <span class="btn-neon-icon"><i class="fa-solid <?= $icono ?>"></i></span>
                <span class="btn-neon-text"><?= Html::encode($texto) ?></span>
            </a>
        <?php endforeach ?>
    </div>
</div>
