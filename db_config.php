<?php
$DB_CONFIG = [
    'host' => 'localhost',
    'dbname' => 'car_rental',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]
];
return $DB_CONFIG; // إرجاع التكوين