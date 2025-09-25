<?php
// estado.php — Devuelve JSON con progreso
// Compatible PHP 5.4.31

header('Content-Type: application/json; charset=UTF-8');
$estadoFile = __DIR__ . '/data/estado.json';

if (!file_exists($estadoFile)) {
    echo json_encode(array('en_progreso'=>false,'total'=>0,'procesados'=>0));
    exit;
}

$raw = @file_get_contents($estadoFile);
if ($raw === false) {
    echo json_encode(array('en_progreso'=>false,'total'=>0,'procesados'=>0));
    exit;
}

echo $raw;
