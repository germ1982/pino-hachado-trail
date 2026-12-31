<?php

use yii\helpers\Html;

$this->title = 'Importar listado';
?>
<h1 class="h3 mb-3">Importar listado</h1>

<?php if ($resultado === null): ?>
    <p>Subí un Excel (.xlsx), CSV o JSON. La primera fila tiene que tener los títulos:
        <b>Apellido, Nombre, DNI, Teléfono, Email, Distancia, Agrupación, Pagado</b>.
        Solo es obligatorio el apellido (o "Apellido y nombre"). Antes de cargar te muestro qué va a entrar.</p>
    <p><?= Html::a('Bajar planilla de ejemplo', ['plantilla']) ?></p>
    <?= Html::beginForm(['importar'], 'post', ['enctype' => 'multipart/form-data']) ?>
        <input type="file" class="form-control mb-3" name="listado" accept=".xlsx,.csv,.txt,.json" required>
        <?= Html::submitButton('Revisar', ['class' => 'btn btn-acento']) ?>
        <?= Html::a('Volver', ['index'], ['class' => 'ms-3']) ?>
    <?= Html::endForm() ?>
<?php else: ?>
    <?php foreach ([
        'nuevos' => 'Van a entrar',
        'avisos' => 'Para revisar',
        'salteados' => 'No entran',
    ] as $clave => $titulo): ?>
        <?php if ($resultado[$clave]): ?>
            <h2 class="h5"><?= $titulo ?> (<?= count($resultado[$clave]) ?>)</h2>
            <ul class="list-group mb-3" style="max-height: 320px; overflow: auto">
                <?php foreach ($resultado[$clave] as $linea): ?><li class="list-group-item py-1"><?= Html::encode($linea) ?></li><?php endforeach ?>
            </ul>
        <?php endif ?>
    <?php endforeach ?>

    <?php if ($resultado['nuevos']): ?>
        <?= Html::beginForm(['importar']) ?>
            <?= Html::submitButton('Confirmar e importar ' . count($resultado['nuevos']), ['class' => 'btn btn-acento', 'name' => 'confirmar', 'value' => '1']) ?>
            <?= Html::a('Cancelar', ['importar'], ['class' => 'ms-3']) ?>
        <?= Html::endForm() ?>
    <?php else: ?>
        <p>No hay nadie nuevo para cargar.</p>
        <?= Html::a('Probar con otro archivo', ['importar']) ?>
    <?php endif ?>
<?php endif ?>
