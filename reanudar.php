<?php
// reanudar.php — Quita flag de pausa
// Compatible PHP 5.4.31
$flag = __DIR__ . '/data/pausar.txt';
@unlink($flag);
header('Content-Type: application/json');
echo json_encode(array('ok'=>true,'pausa'=>false));
