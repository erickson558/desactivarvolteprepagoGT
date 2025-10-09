<?php
// procesar.php — Envío SOAP con MSISDN + IMSI y 2 casos de uso (WIFIACTIVATE / WIFIDEACTIVATE)
// Formato de línea base (consola y log):
// [i] msisdn=50247233953 / imsi=704012052454462 → WIFIACTIVATE [YYYY-mm-dd HH:ii:ss.mmm]
// PHP 5.4.31

ini_set('max_execution_time', 0);
date_default_timezone_set('America/Guatemala');

// ---- Salida en tiempo real para tu iframe ----
header('Content-Type: text/html; charset=UTF-8');
ob_implicit_flush(true);
while (ob_get_level()) ob_end_flush();

// ---- Utilidades UI ----
function timestamp() {
    $microtime = explode(' ', microtime());
    $milis = str_pad((int)($microtime[0] * 1000), 3, '0', STR_PAD_LEFT);
    return "[" . date('Y-m-d H:i:s') . ".$milis]";
}
function enviarMensaje($mensaje) {
    $mensaje = str_replace(array("\n", "\r", "'"), array('\\n', '', "\\'"), $mensaje);
    $mensaje = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo "<script>"
       . "if(parent && parent.actualizarConsola) parent.actualizarConsola('$mensaje');"
       . "</script>\n";
    ob_flush(); flush();
}
function actualizarProgreso($progreso, $enviados, $total) {
    echo "<script>"
       . "if(parent && parent.actualizarBarraEnvio) parent.actualizarBarraEnvio($progreso);"
       . "if(parent && parent.actualizarContadores) parent.actualizarContadores($enviados, $total);"
       . "</script>\n";
    ob_flush(); flush();
}

// ---- Redacción de payload para LOG (oculta MSISDN/IMSI dentro del XML) ----
function redact_payload_for_log($xml) {
    // Atributos
    $xml = preg_replace('/\bmsisdn="[^"]*"/i', 'msisdn="502XXXX"', $xml);
    $xml = preg_replace('/\bimsi="[^"]*"/i',   'imsi="XXXXX"',   $xml);
    // Tags
    $xml = preg_replace('/<\s*amx:msisdn\s*>[^<]*<\s*\/\s*amx:msisdn\s*>/i', '<amx:msisdn>502XXXX</amx:msisdn>', $xml);
    $xml = preg_replace('/<\s*amx:imsi\s*>[^<]*<\s*\/\s*amx:imsi\s*>/i',     '<amx:imsi>XXXXX</amx:imsi>',       $xml);
    // Si quisieras ocultar Context/MessageID/OrderId (msisdn+imsi), descomenta:
    // $xml = preg_replace('/<cai3:Context>.*?<\\/cai3:Context>/i', '<cai3:Context>REDACTED</cai3:Context>', $xml);
    // $xml = preg_replace('/<add:MessageID>.*?<\\/cai3:MessageID>/i', '<add:MessageID>REDACTED</add:MessageID>', $xml);
    // $xml = preg_replace('/<cai3:OrderId>.*?<\\/cai3:OrderId>/i', '<cai3:OrderId>REDACTED</cai3:OrderId>', $xml);
    return $xml;
}

// ---- SOAP builder (MessageID/Context = msisdn + imsi) ----
function buildSOAP($user, $pass, $msisdn, $imsi, $usecase) {
    $ctx = $msisdn . $imsi; // concatenación sin separadores
    $messageId = $ctx;

    $ns_amx = "http://schemas.ericsson.com/ma/CA/AMXCENAMMobilePrepaidGT/";
    return '<?xml version="1.0" encoding="ISO-8859-1" standalone="yes"?>'
    . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" '
    . 'xmlns:add="http://www.w3.org/2005/08/addressing" '
    . 'xmlns:amx="' . $ns_amx . '" '
    . 'xmlns:asy="http://schemas.ericsson.com/async/" '
    . 'xmlns:cai3="http://schemas.ericsson.com/cai3g1.2/">'
      . '<soapenv:Header>'
        . '<add:Security>'
          . '<add:UsernameToken>'
            . '<add:Username>' . htmlspecialchars($user, ENT_QUOTES) . '</add:Username>'
            . '<add:Password>' . htmlspecialchars($pass, ENT_QUOTES) . '</add:Password>'
          . '</add:UsernameToken>'
        . '</add:Security>'
        . '<add:MessageID>' . $messageId . '</add:MessageID>'
        . '<cai3:Context>' . $ctx . '</cai3:Context>'
      . '</soapenv:Header>'
      . '<soapenv:Body>'
        . '<cai3:Set>'
          . '<cai3:MOType>PrepaidMobile@' . $ns_amx . '</cai3:MOType>'
          . '<cai3:MOId>'
            . '<cai3:OrderId>' . $ctx . '</cai3:OrderId>'
            . '<amx:msisdn>' . htmlspecialchars($msisdn, ENT_QUOTES) . '</amx:msisdn>'
            . '<amx:imsi>'   . htmlspecialchars($imsi,   ENT_QUOTES) . '</amx:imsi>'
          . '</cai3:MOId>'
          . '<cai3:MOAttributes>'
            . '<amx:SetPrepaidMobile imsi="' . htmlspecialchars($imsi, ENT_QUOTES) . '" '
                                      . 'msisdn="' . htmlspecialchars($msisdn, ENT_QUOTES) . '">'
              . '<amx:Usecase>' . $usecase . '</amx:Usecase>'
              . '<amx:msisdn>' . htmlspecialchars($msisdn, ENT_QUOTES) . '</amx:msisdn>'
              . '<amx:imsi>'   . htmlspecialchars($imsi,   ENT_QUOTES) . '</amx:imsi>'
            . '</amx:SetPrepaidMobile>'
          . '</cai3:MOAttributes>'
        . '</cai3:Set>'
      . '</soapenv:Body>'
    . '</soapenv:Envelope>';
}

// ---- Envío SOAP ----
function enviarSOAP($endpoint, $xml) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true); // headers + body (para log)
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: text/xml; charset=utf-8',
        'SOAPAction: ""',
        'Content-Length: ' . strlen($xml),
    ));
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return "❌ cURL Error: " . $err;
    }
    $info = curl_getinfo($ch);
    curl_close($ch);

    $header_size = isset($info['header_size']) ? (int)$info['header_size'] : 0;
    $status = isset($info['http_code']) ? (int)$info['http_code'] : 0;
    $headers = substr($raw, 0, $header_size);
    $body = substr($raw, $header_size);

    return "HTTP $status\n" . $headers . "\n" . $body;
}

// ---- POST principal ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $contrasena = isset($_POST['contrasena']) ? trim($_POST['contrasena']) : '';
    $delay      = isset($_POST['delay']) ? intval($_POST['delay']) : 1000;

    // Endpoint: si NO eligen "otro", usamos el del select; si es "otro", usamos el textbox
    $endpoint = (isset($_POST['endpoint_select']) && $_POST['endpoint_select'] !== 'otro' && $_POST['endpoint_select'] !== '')
        ? trim($_POST['endpoint_select'])
        : trim($_POST['endpoint']);

    // Modo de envío (doble / solo_activate / solo_deactivate)
    $modo = isset($_POST['modo']) ? $_POST['modo'] : 'doble';

    if (!is_dir('logs')) mkdir('logs', 0755, true);
    $logFile = 'logs/log_' . date('Ymd_His') . '.txt';
    $log = fopen($logFile, 'w');

    $enviados = 0; $omitidos = 0; $errores = 0;

    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === 0) {
        $archivo = $_FILES['archivo']['tmp_name'];
        $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        // Limpieza de estados
        @unlink("detener.txt");
        @unlink("pausar.txt");

        $totalLineas = count($lineas);
        echo "<script>if(parent && parent.actualizarTotalRegistros) parent.actualizarTotalRegistros($totalLineas);</script>";

        enviarMensaje('🚀 Inicio: ' . date('Y-m-d H:i:s'));
        enviarMensaje('🔗 Endpoint: ' . htmlspecialchars($endpoint, ENT_QUOTES, 'UTF-8'));
        enviarMensaje('👤 Usuario: ' . htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8'));
        enviarMensaje('📄 Archivo: ' . htmlspecialchars($_FILES['archivo']['name'], ENT_QUOTES, 'UTF-8'));
        enviarMensaje('⚙️ Modo: ' . $modo);
        fwrite($log, timestamp() . " Inicio\n");

        $i = 0;
        foreach ($lineas as $linea) {
            $i++;

            // Control de estado
            if (file_exists("detener.txt")) {
                enviarMensaje("⛔ Proceso detenido por el usuario.");
                fwrite($log, timestamp() . " Proceso detenido por el usuario\n");
                break;
            }
            while (file_exists("pausar.txt")) {
                enviarMensaje("⏸ En pausa...");
                fwrite($log, timestamp() . " Pausado\n");
                sleep(1);
                if (file_exists("detener.txt")) break 2;
            }

            $linea = trim($linea);
            if ($linea === '') {
                $omitidos++;
                enviarMensaje('⚠️ ['.$i.'] Línea vacía omitida');
                fwrite($log, timestamp() . " [$i] Vacía\n");
                actualizarProgreso(($i / $totalLineas) * 100, $enviados, $totalLineas);
                continue;
            }

            // Acepta coma o punto y coma: MSISDN,IMSI
            $partes = preg_split('/[;,]/', $linea);
            if (count($partes) < 2) {
                $omitidos++;
                enviarMensaje('⚠️ ['.$i.'] Formato inválido (se espera MSISDN,IMSI): ' . htmlspecialchars($linea, ENT_QUOTES, 'UTF-8'));
                fwrite($log, timestamp() . " [$i] Formato inválido: $linea\n");
                actualizarProgreso(($i / $totalLineas) * 100, $enviados, $totalLineas);
                continue;
            }

            $msisdn = trim($partes[0]);
            $imsi   = trim($partes[1]);

            if ($msisdn === '' || $imsi === '') {
                $omitidos++;
                enviarMensaje('⚠️ ['.$i.'] MSISDN/IMSI vacío');
                fwrite($log, timestamp() . " [$i] MSISDN/IMSI vacío\n");
                actualizarProgreso(($i / $totalLineas) * 100, $enviados, $totalLineas);
                continue;
            }

            // Casos por modo
            $casos = array();
            if ($modo === 'solo_activate') {
                $casos[] = 'WIFIACTIVATE';
            } elseif ($modo === 'solo_deactivate') {
                $casos[] = 'WIFIDEACTIVATE';
            } else {
                $casos[] = 'WIFIACTIVATE';
                $casos[] = 'WIFIDEACTIVATE';
            }

            foreach ($casos as $usecase) {
                $xml = buildSOAP($usuario, $contrasena, $msisdn, $imsi, $usecase);

                // ======= LÍNEA BASE (misma en LOG y CONSOLA) =======
                // [i] msisdn=REAL / imsi=REAL → USECASE [YYYY-mm-dd HH:ii:ss.mmm]
                $tsNow = timestamp();
                $lineBase = "[$i] msisdn={$msisdn} / imsi={$imsi} \xE2\x86\x92 {$usecase} {$tsNow}"; // \xE2\x86\x92 = →

                // 1) Escribir en LOG con el formato solicitado
                fwrite($log, $lineBase . "\n");

                // 2) Mostrar en CONSOLA con el mismo formato
                enviarMensaje($lineBase);

                // (opcional) Guardar XML redactado
                $xmlLog = redact_payload_for_log($xml);
                fwrite($log, "XML ($usecase):\n$xmlLog\n\n");

                // Envío
                $inicio = microtime(true);
                $resp = enviarSOAP($endpoint, $xml);
                $duracion = round(microtime(true) - $inicio, 2);

                if (strpos($resp, 'Fault') !== false || stripos($resp, 'error') !== false) {
                    $errores++;
                    enviarMensaje('❌ ['.$i.'] Error en respuesta ('.$usecase.') — '.$duracion.'s');
                    fwrite($log, "[$i] ERROR ({$usecase}) msisdn={$msisdn} / imsi={$imsi} — {$duracion}s {$tsNow}\n$resp\n\n");
                } else {
                    $enviados++;
                    enviarMensaje('✅ ['.$i.'] OK ('.$usecase.') — '.$duracion.'s');
                    fwrite($log, "[$i] OK ({$usecase}) msisdn={$msisdn} / imsi={$imsi} — {$duracion}s {$tsNow}\n$resp\n\n");
                }

                // Delay entre casos del mismo par
                if ($delay > 0) usleep($delay * 1000);
            }

            // Actualizar progreso visual
            actualizarProgreso(($i / $totalLineas) * 100, $enviados, $totalLineas);

            // Delay entre líneas
            if ($delay > 0) usleep($delay * 1000);
        }

        // Resumen final
        enviarMensaje("\n🎯 Resumen:");
        enviarMensaje("📄 Total líneas: " . $totalLineas);
        enviarMensaje("📤 Envíos OK: " . $enviados);
        enviarMensaje("⚠️ Omitidos: " . $omitidos);
        enviarMensaje("❌ Errores (HTTP/Fault): " . $errores);
        enviarMensaje("🕓 Fin: " . date('Y-m-d H:i:s'));
        enviarMensaje('📁 <a href="' . $logFile . '" target="_blank">Descargar log completo</a>');

        fwrite($log, timestamp() . " Resumen\n");
        fwrite($log, "Total lineas: $totalLineas\n");
        fwrite($log, "Envíos OK: $enviados\n");
        fwrite($log, "Omitidos: $omitidos\n");
        fwrite($log, "Errores: $errores\n");
        fclose($log);

        echo "<script>"
           . "if(parent && parent.finalizarBarra) parent.finalizarBarra();"
           . "if(parent && parent.actualizarLogFileName) parent.actualizarLogFileName('$logFile');"
           . "</script>";

    } else {
        enviarMensaje('❌ Error al subir el archivo');
        echo "<script>if(parent && parent.showToast) parent.showToast('Error al subir el archivo', 'error');</script>";
    }
}

ob_flush(); flush(); exit;
?>
