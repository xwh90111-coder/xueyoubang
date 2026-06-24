<?php

/**
 * 数据库配置文件
 */
return [
    'driver'   => getenv('DB_DRIVER', 'mysql'),
    'host'     => getenv('DB_HOST', '127.0.0.1'),
    'port'     => getenv('DB_PORT', '3306'),
    'database' => getenv('DB_DATABASE', 'xueyou_bang'),
    'username' => getenv('DB_USERNAME', 'root'),
    'password' => getenv('DB_PASSWORD', ''),
    'charset'  => getenv('DB_CHARSET', 'utf8mb4'),
    'collation'=> 'utf8mb4_unicode_ci',
];
