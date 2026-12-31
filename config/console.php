<?php

return [
    'id' => 'trail-consola',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'app\commands',
    'timeZone' => 'America/Argentina/Buenos_Aires',
    'aliases' => ['@bower' => '@vendor/bower-asset', '@npm' => '@vendor/npm-asset'],
    'components' => ['db' => require __DIR__ . '/db.php'],
];
