<?php

$env = parse_ini_file(__DIR__ . '/../.env');

return [
    'class' => \yii\db\Connection::class,
    'dsn' => "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']}",
    'username' => $env['DB_USERNAME'],
    'password' => $env['DB_PASSWORD'],
    'charset' => $env['DB_CHARSET'],
];
