<?php
$CLAVE = 'CAMBIA_ESTA_CLAVE';

if (($_GET['clave'] ?? '') !== $CLAVE) {
    http_response_code(403);
    exit('Clave incorrecta');
}

set_time_limit(120);

$salida = shell_exec('cd /d D:\wow\azerothcore-wotlk && docker compose up -d 2>&1');

echo "Servidor encendiéndose (espera 1 o 2 minutos).<br><pre>$salida</pre>";