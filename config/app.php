<?php

return [
    'name'     => 'Wiki INEO',
    'url'      => getenv('APP_URL') ?: 'https://wiki.ineo.local',
    'env'      => getenv('APP_ENV') ?: 'production',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'Europe/Paris',
    'locale'   => 'fr_FR',

    'session' => [
        'name'            => 'WIKISESS',
        'lifetime'        => 7200,
        'secure'          => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly'        => true,
        'samesite'        => 'Strict',
        'regenerate_freq' => 300,
    ],

    'storage' => [
        'base'       => dirname(__DIR__) . '/storage',
        'documents'  => dirname(__DIR__) . '/storage/documents',
        'temp'       => dirname(__DIR__) . '/storage/temp',
        'thumbnails' => dirname(__DIR__) . '/storage/thumbnails',
        'exports'    => dirname(__DIR__) . '/storage/exports',
        'logs'       => dirname(__DIR__) . '/storage/logs',
        'max_size'   => 524288000, // 500 MB
    ],

    'allowed_types' => [
        'application/pdf'                                                              => 'pdf',
        'application/msword'                                                           => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'     => 'docx',
        'application/vnd.ms-excel'                                                     => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'           => 'xlsx',
        'application/vnd.ms-powerpoint'                                                => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation'   => 'pptx',
        'image/png'                                                                    => 'png',
        'image/jpeg'                                                                   => 'jpg',
        'image/gif'                                                                    => 'gif',
        'image/svg+xml'                                                                => 'svg',
        'video/mp4'                                                                    => 'mp4',
        'video/webm'                                                                   => 'webm',
        'application/zip'                                                              => 'zip',
        'application/x-zip-compressed'                                                 => 'zip',
        'application/xml'                                                              => 'xml',
        'text/xml'                                                                     => 'xml',
        'text/plain'                                                                   => 'txt',
        'text/markdown'                                                                => 'md',
    ],

    'totp' => [
        'issuer' => 'Wiki INEO',
        'digits' => 6,
        'period' => 30,
        'algo'   => 'sha1',
    ],

    'fulltext_min_word' => 3,
    'docs_obsolete_days' => 365,
    'pagination_limit'   => 20,
];
