<?php
// control.php — Compat: acciones por querystring
// Compatible PHP 5.4.31
$DATA_DIR     = __DIR__ . '/data';
$ESTADO_JSON  = $DATA_DIR . '/estado.json';
$PAUSAR_FLAG  = $DATA_DIR . '/pausar.txt';
$DETENER_FLAG = $DATA_DIR . '/detener.txt';

if (!is_dir($DATA_DIR)) { @mkdir($DATA_DIR, 0777, true); }

$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

switch ($accion) {
  case 'pausar':
    @file_put_contents($PAUSAR_FLAG, '1');
    header('Content-Type: text/plain; charset=UTF-8');
    echo '⏸ Pausado';
    break;

  case 'reanudar':
    @unlink($PAUSAR_FLAG);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '▶ Reanudado';
    break;

  case 'detener':
    @file_put_contents($DETENER_FLAG, '1');
    header('Content-Type: text/plain; charset=UTF-8');
    echo '⏹ Detener solicitado';
    break;

  case 'limpiar':
    @unlink($PAUSAR_FLAG);
    @unlink($DETENER_FLAG);
    @unlink($ESTADO_JSON);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '🧹 Estados limpiados';
    break;

  case 'estado':
    // Devuelve 'detenido' si existe el flag detener
    header('Content-Type: text/plain; charset=UTF-8');
    if (file_exists($DETENER_FLAG)) echo 'detenido';
    else echo 'activo';
    break;

  default:
    header('Content-Type: application/json');
    echo json_encode(array('ok'=>false,'error'=>'Acción no válida'));
}
