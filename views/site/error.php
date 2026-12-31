<?php

use yii\helpers\Html;

$this->title = $name;
?>
<h1 class="h3"><?= Html::encode($name) ?></h1>
<p><?= nl2br(Html::encode($message)) ?></p>
