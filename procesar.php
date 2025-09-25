<?php
// procesar.php — Lee archivo, envía XML por cada registro, inserta Usecase seleccionado y usa endpoint del select.
// Compatible PHP 5.4.31

date_default_timezone_set('America/Guatemala');

$DATA_DIR     = __DIR__ . '/data';
$ESTADO_JSON  = $DATA_DIR . '/estado.json';
$PAUSAR_FLAG  = $DATA_DIR . '/pausar.txt';
$DETENER_FLAG = $DATA_DIR . '/detener.txt';

if (!is_dir($DATA_DIR)) { @mkdir($DATA_DIR, 0777, true); }

// Limpia flags al iniciar
@unlink($PAUSAR_FLAG);
@unlink($DETENER_FLAG);

// Helpers
function write_estado($ruta, $arr){
    $tmp = $ruta . '.tmp';
    file_put_contents($tmp, json_encode($arr));
    @rename($tmp, $ruta);
}
function ts(){ return '['.date('Y-m-d H:i:s').'] '; }
function print_log($msg){
    echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "<br/>\n";
    @ob_flush(); @flush();
}

// ====== Lee parámetros ======
header('Content-Type: text/html; charset=UTF-8');
echo "<!doctype html><html><head><meta charset='utf-8'><style>body{background:#0f1216;color:#a9f5a9;font-family:Consolas,monospace;font-size:14px} .err{color:#ff6b6b}</style></head><body>";
echo ts()."Iniciando procesamiento…<br/>";

// endpoint: soporta select 'endpoint' o (si usaron "otro") el hidden ya llega igual como 'endpoint'
$endpoint  = isset($_POST['endpoint']) ? trim($_POST['endpoint']) : '';
// usuario/password: soporta 'password' o 'contrasena'
$usuario   = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
$password  = '';
if (isset($_POST['password'])) {
    $password = trim($_POST['password']);
} elseif (isset($_POST['contrasena'])) {
    $password = trim($_POST['contrasena']);
}
$delay     = isset($_POST['delay']) ? intval($_POST['delay']) : 0;
$context   = isset($_POST['context']) ? trim($_POST['context']) : '32';

// Usecase validado (WIFIACTIVATE/WIFIDEACTIVATE)
$usecase   = isset($_POST['usecase']) ? trim($_POST['usecase']) : 'WIFIACTIVATE';
$allowed   = array('WIFIACTIVATE','WIFIDEACTIVATE');
if (!in_array($usecase, $allowed)) $usecase = 'WIFIACTIVATE';

if (empty($endpoint) || empty($usuario) || empty($password) || !isset($_FILES['archivo'])) {
    echo "<span class='err'>".ts()."Parámetros incompletos</span>";
    echo "</body></html>";
    exit;
}

// ====== Carga archivo ======
$tmpName = $_FILES['archivo']['tmp_name'];
if (!is_uploaded_file($tmpName)) {
    echo "<span class='err'>".ts()."No se recibió archivo válido.</span>";
    echo "</body></html>";
    exit;
}

// Contar registros (rápido)
$total = 0;
$fhCount = fopen($tmpName, 'r');
if ($fhCount) {
    $hasHeader = false;
    $peek = fgetcsv($fhCount);
    if ($peek && (in_array('numero', $peek) || in_array('msisdn', $peek) || in_array('imsi', $peek))) {
        $hasHeader = true;
    }
    if ($hasHeader) {
        while (($row = fgetcsv($fhCount)) !== false) { $total++; }
    } else {
        $total = 1;
        while (($row = fgetcsv($fhCount)) !== false) { $total++; }
    }
    fclose($fhCount);
}
write_estado($ESTADO_JSON, array('en_progreso'=>true,'total'=>$total,'procesados'=>0));

// ====== Reabrir para procesamiento ======
$fh = fopen($tmpName, 'r');
if (!$fh) {
    echo "<span class='err'>".ts()."No se pudo abrir el archivo para lectura.</span>";
    echo "</body></html>";
    exit;
}

$headers = array();
$first   = fgetcsv($fh);
if ($first !== false) {
    if (in_array('numero', $first) || in_array('msisdn', $first) || in_array('imsi', $first)) {
        $headers = $first; // tiene cabecera
    } else {
        process_row($first, $headers, $endpoint, $usuario, $password, $context, $usecase, $delay, $ESTADO_JSON, $PAUSAR_FLAG, $DETENER_FLAG, $total, 0);
    }
}
$procesados = empty($headers) ? 1 : 0;

$idxNumero = -1; $idxMsisdn = -1; $idxImsi = -1;
if (!empty($headers)) {
    for ($i=0; $i<count($headers); $i++) {
        $h = strtolower(trim($headers[$i]));
        if ($h === 'numero') { $idxNumero = $i; }
        if ($h === 'msisdn') { $idxMsisdn = $i; }
        if ($h === 'imsi')   { $idxImsi   = $i; }
    }
}

// Bucle
while (($row = fgetcsv($fh)) !== false) {
    $procesados++;
    process_row($row, $headers, $endpoint, $usuario, $password, $context, $usecase, $delay, $ESTADO_JSON, $PAUSAR_FLAG, $DETENER_FLAG, $total, $procesados, $idxNumero, $idxMsisdn, $idxImsi);
}
fclose($fh);

// Finaliza
write_estado($ESTADO_JSON, array('en_progreso'=>false,'total'=>$total,'procesados'=>$total));
echo ts()."✅ Proceso finalizado. Total procesados: ".$total."<br/>";
echo "</body></html>";
exit;


// ============== Funciones ==============

function process_row($row, $headers, $endpoint, $usuario, $password, $context, $usecase, $delay, $ESTADO_JSON, $PAUSAR_FLAG, $DETENER_FLAG, $total, $procesados, $idxNumero=-1, $idxMsisdn=-1, $idxImsi=-1)
{
    if (file_exists($DETENER_FLAG)) {
        print_log(ts()."⏹ Solicitud de detener recibida. Abortando…");
        write_estado($ESTADO_JSON, array('en_progreso'=>false,'total'=>$total,'procesados'=>$procesados-1));
        exit;
    }
    while (file_exists($PAUSAR_FLAG)) {
        print_log(ts()."⏸ En pausa…");
        usleep(400000);
        if (file_exists($DETENER_FLAG)) {
            print_log(ts()."⏹ Detenido durante pausa. Abortando…");
            write_estado($ESTADO_JSON, array('en_progreso'=>false,'total'=>$total,'procesados'=>$procesados-1));
            exit;
        }
    }

    $msisdn = ''; $imsi = '';
    if (!empty($headers)) {
        if ($idxNumero >=0 && isset($row[$idxNumero]) && $row[$idxNumero] !== '') $msisdn = trim($row[$idxNumero]);
        if ($msisdn === '' && $idxMsisdn >=0 && isset($row[$idxMsisdn]) && $row[$idxMsisdn] !== '') $msisdn = trim($row[$idxMsisdn]);
        if ($idxImsi >=0 && isset($row[$idxImsi]) && $row[$idxImsi] !== '') $imsi = trim($row[$idxImsi]);
    } else {
        if (isset($row[0])) $msisdn = trim($row[0]);
        if (isset($row[1])) $imsi   = trim($row[1]);
    }

    if ($msisdn === '') {
        print_log("<span class='err'>".ts()."Fila inválida (sin msisdn/numero)</span>");
        write_estado($ESTADO_JSON, array('en_progreso'=>true,'total'=>$total,'procesados'=>$procesados));
        return;
    }

    $messageId = date('YmdHis').'-'.mt_rand(100,999);
    $orderId   = $context;

    $xml = build_xml($msisdn, $imsi, $usecase, $orderId, $usuario, $password, $messageId, $context);

    $ok = send_xml($endpoint, $xml, $http_code, $resp);

    print_log(ts()."Enviando MSISDN=".$msisdn." IMSI=".$imsi." Usecase=".$usecase." → HTTP ".$http_code);
    if ($resp !== '') {
        $short = mb_substr(strip_tags($resp), 0, 300, 'UTF-8');
        print_log(ts()."Resp: ".htmlspecialchars($short, ENT_QUOTES, 'UTF-8').(strlen($resp)>300?'…':''));
    }

    write_estado($ESTADO_JSON, array('en_progreso'=>true,'total'=>$total,'procesados'=>$procesados));

    if ($delay > 0) usleep($delay * 1000);
}

function build_xml($msisdn, $imsi, $usecase, $orderId, $username, $password, $messageId, $context)
{
    $msisdn    = htmlspecialchars($msisdn, ENT_QUOTES, 'UTF-8');
    $imsi      = htmlspecialchars($imsi, ENT_QUOTES, 'UTF-8');
    $usecase   = htmlspecialchars($usecase, ENT_QUOTES, 'UTF-8');
    $orderId   = htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8');
    $username  = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    $password  = htmlspecialchars($password, ENT_QUOTES, 'UTF-8');
    $messageId = htmlspecialchars($messageId, ENT_QUOTES, 'UTF-8');
    $context   = htmlspecialchars($context, ENT_QUOTES, 'UTF-8');

    $imsiAttr = $imsi !== '' ? ' imsi="'.$imsi.'"' : '';
    $imsiTag  = $imsi !== '' ? '<amx:imsi>'.$imsi.'</amx:imsi>' : '';

    $xml =
'<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:add="http://www.w3.org/2005/08/addressing" xmlns:amx="http://schemas.ericsson.com/ma/CA/AMXCENAMMobilePrepaidGT/" xmlns:asy="http://schemas.ericsson.com/async/" xmlns:cai3="http://schemas.ericsson.com/cai3g1.2/">
  <soapenv:Header>
    <add:Security>
      <add:UsernameToken>
        <add:Username>'.$username.'</add:Username>
        <add:Password>'.$password.'</add:Password>
      </add:UsernameToken>
    </add:Security>
    <add:MessageID>'.$messageId.'</add:MessageID>
    <cai3:Context>'.$context.'</cai3:Context>
  </soapenv:Header>
  <soapenv:Body>
    <cai3:Set>
      <cai3:MOType>PrepaidMobile@http://schemas.ericsson.com/ma/CA/AMXCENAMMobilePrepaidGT/</cai3:MOType>
      <cai3:MOId>
        <cai3:OrderId>'.$orderId.'</cai3:OrderId>
        <amx:msisdn>'.$msisdn.'</amx:msisdn>'.
        ($imsi !== '' ? "\n        <amx:imsi>".$imsi.'</amx:imsi>' : '').
'      </cai3:MOId>
      <cai3:MOAttributes>
        <amx:SetPrepaidMobile'.$imsiAttr.' msisdn="'.$msisdn.'">
          <amx:Usecase>'.$usecase.'</amx:Usecase>
          <amx:msisdn>'.$msisdn.'</amx:msisdn>'.
          ($imsiTag !== '' ? "\n          ".$imsiTag : '').
'
        </amx:SetPrepaidMobile>
      </cai3:MOAttributes>
    </cai3:Set>
  </soapenv:Body>
</soapenv:Envelope>';

    return $xml;
}

function send_xml($endpoint, $xml, &$http_code, &$resp)
{
    $ch = curl_init($endpoint);
    $headers = array(
        'Content-Type: text/xml; charset=utf-8',
        'Accept: text/xml'
        // 'SOAPAction: "SetPrepaidMobile"' // si el backend lo requiere, descomenta y ajusta
    );
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $resp = curl_exec($ch);
    if ($resp === false) {
        $http_code = 0;
        $resp = 'cURL error: '.curl_error($ch);
        curl_close($ch);
        return false;
    }
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($http_code >= 200 && $http_code < 300);
}
