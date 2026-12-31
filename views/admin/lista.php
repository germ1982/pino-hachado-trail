<?php

use yii\helpers\Html;

\yii\web\YiiAsset::register($this);
$this->title = $tipo === 'distancia' ? 'Distancias' : 'Info para corredores';
?>
<h1 class="h3 mb-3"><?= $this->title ?></h1>
<p><?= Html::a('Agregar', ['editar', 'tipo' => $tipo], ['class' => 'btn btn-success']) ?></p>
<ul class="list-group">
    <?php foreach ($items as $item): ?>
        <li class="list-group-item d-flex gap-3 align-items-center">
            <span class="me-auto">
                <?= Html::encode($tipo === 'distancia' ? trim("{$item->nombre} {$item->titulo}") : $item->titulo) ?>
                <?php if ($tipo === 'seccion' && !$item->visible): ?><span class="badge bg-secondary">oculta</span><?php endif ?>
            </span>
            <?= Html::a('Editar', ['editar', 'tipo' => $tipo, 'id' => $item->id]) ?>
            <?= Html::a('Borrar', ['borrar', 'tipo' => $tipo, 'id' => $item->id], ['class' => 'text-danger', 'data' => ['method' => 'post', 'confirm' => '¿Borrar?']]) ?>
        </li>
    <?php endforeach ?>
</ul>
