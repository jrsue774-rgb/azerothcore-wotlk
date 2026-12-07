<?php
// registro.php: crea una cuenta en AzerothCore por SOAP.
// Debe estar en la misma carpeta que config.php y registro.html.

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['error' => 'Método no permitido']);
}

$config = require __DIR__ . '/config.php';

// Leer el JSON que envía registro.html
$entrada = json_decode(file_get_contents('php://input'), true);
if (!is_array($entrada)) {
    responder(400, ['error' => 'Datos inválidos']);
}

$usuario = trim($entrada['usuario'] ?? '');
$correo  = trim($entrada['correo'] ?? '');
$clave   = $entrada['clave'] ?? '';

// Validaciones
if (!preg_match('/^[A-Za-z0-9]{3,16}$/', $usuario)) {
    responder(400, ['error' => 'Usuario: 3 a 16 letras o números, sin espacios']);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder(400, ['error' => 'Correo no válido']);
}
if (!preg_match('/^[A-Za-z0-9]{6,10}$/', $clave)) {
    responder(400, ['error' => 'Contraseña: 6 a 10 letras o números, sin espacios']);
}

// Comando que se enviará al worldserver
$comando = "account create $usuario $clave";

$xml = '<?xml version="1.0" encoding="utf-8"?>'
    . '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:AC">'
    . '<SOAP-ENV:Body><ns1:executeCommand><command>'
    . htmlspecialchars($comando, ENT_XML1)
    . '</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>';

$ch = curl_init("http://{$config['soap_host']}:{$config['soap_port']}/");
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $xml,
    CURLOPT_HTTPHEADER     => ['Content-Type: text/xml'],
    CURLOPT_USERPWD        => $config['soap_user'] . ':' . $config['soap_pass'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);

$respuesta = curl_exec($ch);
$http      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errorCurl = curl_error($ch);
curl_close($ch);

if ($respuesta === false) {
    responder(502, ['error' => 'No se pudo conectar al servidor del juego: ' . $errorCurl]);
}

if ($http === 200) {
    // Nota: el correo no se guarda todavía (el comando SOAP no lo incluye).
    responder(200, ['ok' => true]);
}

if ($http === 401 || $http === 403) {
    responder(500, ['error' => 'El servidor rechazó la clave de adminweb (revisa config.php)']);
}

// Error del servidor (por ejemplo, la cuenta ya existe)
$detalle = 'No se pudo crear la cuenta';
if (preg_match('/<faultstring>(.*?)<\/faultstring>/s', $respuesta, $m)) {
    $detalle = trim(strip_tags($m[1]));
}
responder(400, ['error' => $detalle]);