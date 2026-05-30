<?php
return [
    'db' => [
        'host'     => 'sql306.infinityfree.com',
        'port'     => 3306,
        'name'     => 'if0_41350245_taptapos',
        'user'     => 'if0_41350245',
        'pass'     => 'upstqlIEshu',
        'charset'  => 'utf8mb4',
    ],
    'app' => [
        'store_id'    => 1,
        'base_path'   => '',
        'uploads_dir' => __DIR__ . '/../uploads',
        'uploads_url' => '/uploads',
        'session_ttl' => 7 * 24 * 60 * 60,
        'cors_origins'=> [],
        'debug'       => true,
    ],
    'vapid' => [
        'subject'    => 'mailto:admin@taptapos.gt.tc',
        'public_key' => 'BK6b5jQovAkXMtLbEmZh5lbCAmg3J2t7SGcN1Vm4IXNPjlPx78Ea4waVH0NfcXT7STU5TYIyvbesRWUODdYb-Jc',
        'private_key'=> 'rJqPZ339U-mgCgQjYSsmRjhOrjeL_TY_UvYS3C1wdOk',
    ],
];