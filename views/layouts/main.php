<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\helpers\IconoHelper;
use app\models\Carrera;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\helpers\Html;

BootstrapPluginAsset::register($this);
$carrera = Carrera::actual();
$css = Yii::getAlias('@web/css/panel.css') . '?v=' . filemtime(Yii::getAlias('@webroot/css/panel.css'));
$menu = [
    'index' => ['Panel', ['admin/index']],
    'inscripto' => ['Inscriptos', ['inscripto/index']],
    'carrera' => ['Carrera', ['admin/carrera']],
    'aspecto' => ['Aspecto', ['admin/aspecto']],
    'distancia' => ['Distancias', ['admin/lista', 'tipo' => 'distancia']],
    'seccion' => ['Info', ['admin/lista', 'tipo' => 'seccion']],
    'fotos' => ['Fotos', ['admin/fotos']],
    'usuarios' => ['Usuarios', ['admin/usuarios']],
];
$activo = Yii::$app->controller->id === 'inscripto' ? 'inscripto' : Yii::$app->request->get('tipo', Yii::$app->controller->action->id);
$this->beginPage();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <link rel="icon" href="<?= Html::encode(IconoHelper::url($carrera->logo)) ?>">
    <title><?= Html::encode($this->title . ' · ' . $carrera->nombre) ?></title>
    <?php $this->head() ?>
    <link rel="stylesheet" href="<?= Html::encode($css) ?>">
    <style>:root { --principal: <?= Html::encode($carrera->color_principal) ?>; --acento: <?= Html::encode($carrera->color_acento) ?>; --fondo: <?= Html::encode($carrera->color_fondo) ?>; }</style>
</head>
<body>
<?php $this->beginBody() ?>
<nav class="menu">
    <?php if (!Yii::$app->user->isGuest): ?>
        <?php foreach ($menu as $clave => [$texto, $ruta]): ?>
            <?= Html::a($texto, $ruta, ['class' => $activo === $clave ? 'activo' : '']) ?>
        <?php endforeach ?>
    <?php endif ?>
    <?= Html::a('Ver la página', Yii::$app->homeUrl, ['class' => 'ms-auto']) ?>
    <?php if (!Yii::$app->user->isGuest): ?>
        <?= Html::beginForm(['site/logout']) . Html::submitButton('Salir') . Html::endForm() ?>
    <?php endif ?>
</nav>
<main class="container pb-5">
    <?php foreach (Yii::$app->session->getAllFlashes() as $tipo => $mensaje): ?>
        <div class="alert alert-<?= Html::encode($tipo) ?>"><?= Html::encode($mensaje) ?></div>
    <?php endforeach ?>
    <?= $content ?>
</main>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>