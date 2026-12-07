<?php
// datos.php: devuelve en JSON el contenido de UNA vista de acore_es.
// Solo lectura. El parámetro "vista" solo puede ser uno de tres valores fijos (lista blanca);
// cualquier otro valor se rechaza. No se recibe ningún otro dato del usuario.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Lista blanca: cada vista con su consulta fija
$consultas = [
    'cuentas'    => 'SELECT id, usuario, correo, fecha_registro, ultimo_ingreso, ultima_ip, conectado, sal, verificador, personajes FROM cuentas ORDER BY id',
    'personajes' => 'SELECT id, nombre, cuenta, nivel, raza, clase, genero, faccion, oro, plata, cobre, mapa, id_zona, zona, hermandad, conectado, tiempo_jugado_seg, horas_jugadas, ultima_conexion FROM personajes ORDER BY id',
    'reinos'     => 'SELECT id, nombre, direccion, puerto FROM reinos ORDER BY id',
];

$vista = $_GET['vista'] ?? '';
if (!array_key_exists($vista, $consultas)) {
    responder(400, ['error' => 'Vista no válida']);
}

$cfg = require __DIR__ . '/config_panel.php';

try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['base']};charset=utf8mb4",
        $cfg['user'],
        $cfg['clave'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]
    );
    $stmt = $pdo->prepare($consultas[$vista]);
    $stmt->execute();
    $filas = $stmt->fetchAll();
} catch (PDOException $e) {
    // No se muestra el detalle (podría revelar datos de conexión)
    responder(503, ['error' => 'No se pudo conectar a la base de datos. ¿Está encendido Docker?']);
}

// Recortar sal y verificador: primeros 16 caracteres + "..."
if ($vista === 'cuentas') {
    foreach ($filas as &$f) {
        $f['sal']         = substr($f['sal'], 0, 16) . '...';
        $f['verificador'] = substr($f['verificador'], 0, 16) . '...';
    }
    unset($f);
}

responder(200, ['vista' => $vista, 'total' => count($filas), 'filas' => $filas, 'hora' => date('H:i:s')]);
