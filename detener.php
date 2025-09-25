<?php
// detener.php — Crea flag de detener
// Compatible PHP 5.4.31
$flag = __DIR__ . '/data/detener.txt';
@file_put_contents($flag, '1');
header('Content-Type: application/json');
echo json_encode(array('ok'=>true,'detener'=>true));
