<?php

/** @var yii\web\View $this */
/** @var string $content */

use yii\bootstrap5\BootstrapPluginAsset;
use yii\helpers\Html;

BootstrapPluginAsset::register($this);
$this->beginPage();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <link rel="icon" href="<?= Html::encode(\app\helpers\IconoHelper::url(\app\models\Carrera::actual()->logo)) ?>">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body class="bg-light">
<?php $this->beginBody() ?>
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container gap-2 justify-content-start">
        <?= Html::a('Ver la página', Yii::$app->homeUrl, ['class' => 'navbar-brand']) ?>
        <?php if (!Yii::$app->user->isGuest): ?>
            <?= Html::a('Carrera', ['admin/carrera'], ['class' => 'btn btn-outline-light btn-sm']) ?>
            <?= Html::a('Distancias', ['admin/lista', 'tipo' => 'distancia'], ['class' => 'btn btn-outline-light btn-sm']) ?>
            <?= Html::a('Info', ['admin/lista', 'tipo' => 'seccion'], ['class' => 'btn btn-outline-light btn-sm']) ?>
            <?= Html::a('Fotos', ['admin/fotos'], ['class' => 'btn btn-outline-light btn-sm']) ?>
            <?= Html::a('Usuarios', ['admin/usuarios'], ['class' => 'btn btn-outline-light btn-sm']) ?>
            <?= Html::beginForm(['site/logout'], 'post', ['class' => 'ms-auto']) . Html::submitButton('Salir', ['class' => 'btn btn-link text-light']) . Html::endForm() ?>
        <?php endif ?>
    </div>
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
