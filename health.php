<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status'  => true,
    'service' => 'php-ip-inventory-api',
    'time'    => gmdate('c'),
]);
