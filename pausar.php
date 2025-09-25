<?php
// pausar.php — Crea flag de pausa
// Compatible PHP 5.4.31
$flag = __DIR__ . '/data/pausar.txt';
@file_put_contents($flag, '1');
header('Content-Type: application/json');
echo json_encode(array('ok'=>true,'pausa'=>true));
