<?php

return [
    'host'       => getenv('SMTP_HOST')     ?: 'smtp.ineo.local',
    'port'       => (int)(getenv('SMTP_PORT') ?: 587),
    'encryption' => getenv('SMTP_ENC')      ?: 'tls',
    'username'   => getenv('SMTP_USER')     ?: '',
    'password'   => getenv('SMTP_PASS')     ?: '',
    'from_email' => getenv('SMTP_FROM')     ?: 'wiki@ineo.local',
    'from_name'  => getenv('SMTP_NAME')     ?: 'Wiki INEO',
    'timeout'    => 10,
];
