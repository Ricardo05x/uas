<?php

return [
    'host' => getenv('UAS_DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('UAS_DB_PORT') ?: 3306),
    'name' => getenv('UAS_DB_NAME') ?: 'multimedia_db',
    'user' => getenv('UAS_DB_USER') ?: 'root',
    'password' => getenv('UAS_DB_PASSWORD') ?: '',
];
