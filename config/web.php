<?php

$env = parse_ini_file(__DIR__ . '/../.env');

return [
    'id' => 'trail',
    'name' => 'Carrera Trail',
    'basePath' => dirname(__DIR__),
    'language' => 'es',
    'timeZone' => 'America/Argentina/Buenos_Aires',
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => ['cookieValidationKey' => $env['COOKIE_KEY']],
        'cache' => ['class' => \yii\caching\FileCache::class],
        'assetManager' => ['appendTimestamp' => true],
        'user' => [
            'identityClass' => \app\models\Usuario::class,
            'loginUrl' => ['site/login'],
        ],
        'errorHandler' => ['errorAction' => 'site/error'],
        'log' => [
            'targets' => [['class' => \yii\log\FileTarget::class, 'levels' => ['error', 'warning']]],
        ],
        'db' => require __DIR__ . '/db.php',
    ],
];
