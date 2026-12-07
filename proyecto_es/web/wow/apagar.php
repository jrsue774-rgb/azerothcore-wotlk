<?php
// Clave secreta: cámbiala y dásela solo a quien confíes
$CLAVE_APAGAR = 'CAMBIA_ESTA_CLAVE';

if (($_GET['clave'] ?? '') !== $CLAVE_APAGAR) {
    http_response_code(403);
    exit('Clave incorrecta');
}

// Datos SOAP: se leen de config.php (no se suben a GitHub)
$cfg  = require __DIR__ . '/config.php';
$host = $cfg['soap_host'];
$port = $cfg['soap_port'];
$user = $cfg['soap_user'];
$pass = $cfg['soap_pass'];

// 1) Apagado ordenado del worldserver (guarda a los jugadores)
$xml = '<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:AC">
<SOAP-ENV:Body><ns1:executeCommand><command>server shutdown 5</command></ns1:executeCommand></SOAP-ENV:Body>
</SOAP-ENV:Envelope>';

$ch = curl_init("http://$host:$port/");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $xml,
    CURLOPT_USERPWD => "$user:$pass",
    CURLOPT_HTTPHEADER => ['Content-Type: text/xml'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
]);
curl_exec($ch);
curl_close($ch);

// 2) Esperar y detener los contenedores
sleep(8);
$salida = shell_exec('docker stop ac-worldserver ac-authserver ac-database 2>&1');

echo "Servidor apagado.<br><pre>$salida</pre>";