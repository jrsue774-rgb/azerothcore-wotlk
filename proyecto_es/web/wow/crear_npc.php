<?php
// crear_npc.php: crea NPC propios (entry >= 9000000) en la base acore_world.
// - Solo inserta filas nuevas y solo borra filas con entry >= 9000000.
// - Usa el usuario MySQL panel_npc (config_npc.php) y SOAP con las credenciales de config.php.

declare(strict_types=1);
ini_set('display_errors', '0');   // los avisos van al log de Apache, nunca dentro del JSON
session_start();
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

const ENTRY_MIN   = 9000000;
const ARCHIVO_NPC = __DIR__ . '/npc_creados.json';
const CONF_WORLD  = 'D:/wow/azerothcore-wotlk/env/dist/etc/worldserver.conf';
const OVERRIDE    = 'D:/wow/azerothcore-wotlk/docker-compose.override.yml';

// Facciones permitidas (lista blanca): clave => [faction de AzerothCore, nombre]
const FACCIONES = [
    'alianza'  => [11, 'Alianza'],
    'horda'    => [85, 'Horda'],
    'amistoso' => [35, 'Amistoso con todos'],
];

// Razas: clave => [nombre, DisplayID de un NPC vestido de esa raza, facción por defecto, NPC de origen]
const RAZAS = [
    'humano'      => ['Humano',           3167,  'alianza', 'Guardia de la ciudad de Ventormenta'],
    'enano'       => ['Enano',            3524,  'alianza', 'Guardia de Forjaz'],
    'elfo_noche'  => ['Elfo de la noche', 2306,  'alianza', 'Centinela de Darnassus'],
    'gnomo'       => ['Gnomo',            6973,  'alianza', 'Evacuado de Gnomeregan'],
    'draenei'     => ['Draenei',          17372, 'alianza', 'Pacificador de El Exodar'],
    'orco'        => ['Orco',             4259,  'horda',   'Bruto de Orgrimmar'],
    'no_muerto'   => ['No-muerto',        7117,  'horda',   'Élite Guardia de la Muerte'],
    'tauren'      => ['Tauren',           2141,  'horda',   'Vigía de la Cima'],
    'trol'        => ['Trol',             4083,  'horda',   "Vigía de Sen'jin"],
    'elfo_sangre' => ['Elfo de sangre',   15511, 'horda',   'Guardián de la Ciudad de Lunargenta'],
];

const MAPAS = [0 => 'Reinos del Este', 1 => 'Kalimdor', 530 => 'Terrallende', 571 => 'Rasganorte'];

// Letras de cualquier idioma (con tildes y ñ), espacios, apóstrofo y guion
const REGEX_TEXTO = "/^[\\p{L}\\p{M} '’\\-]+$/u";

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function nombre_mapa(int $id): string { return MAPAS[$id] ?? "Mapa $id"; }

function nombre_faccion(int $faction): string {
    foreach (FACCIONES as [$f, $nombre]) if ($f === $faction) return $nombre;
    return (string)$faction;
}
function clave_faccion(int $faction): string {
    foreach (FACCIONES as $clave => [$f]) if ($f === $faction) return $clave;
    return '';
}

// Nivel máximo del servidor: variable AC_MAX_PLAYER_LEVEL del override de Docker o MaxPlayerLevel de worldserver.conf
function nivel_maximo(): array {
    $o = @file_get_contents(OVERRIDE);
    if ($o && preg_match('/AC_MAX_PLAYER_LEVEL\s*[:=]\s*["\']?(\d+)/', $o, $m)) return [(int)$m[1], ''];
    $c = @file_get_contents(CONF_WORLD);
    if ($c && preg_match('/^\s*MaxPlayerLevel\s*=\s*(\d+)/m', $c, $m)) return [(int)$m[1], ''];
    return [80, 'No se pudo leer MaxPlayerLevel; se usa 80.'];
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config_npc.php';
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['clave'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
    }
    return $pdo;
}

// Envía un comando al worldserver por SOAP (mismo mecanismo y credenciales que registro.php)
function soap(string $comando): bool {
    $c = require __DIR__ . '/config.php';
    $xml = '<?xml version="1.0" encoding="utf-8"?>'
        . '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:AC">'
        . '<SOAP-ENV:Body><ns1:executeCommand><command>' . htmlspecialchars($comando, ENT_XML1)
        . '</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>';
    $ch = curl_init("http://{$c['soap_host']}:{$c['soap_port']}/");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $xml,
        CURLOPT_HTTPHEADER     => ['Content-Type: text/xml'],
        CURLOPT_USERPWD        => $c['soap_user'] . ':' . $c['soap_pass'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $resp !== false && $http === 200;
}

// Los nombres de personaje se guardan como "Eli": primera letra mayúscula, resto minúsculas
function normalizar_personaje(string $n): string {
    $n = trim($n);
    return mb_strtoupper(mb_substr($n, 0, 1)) . mb_strtolower(mb_substr($n, 1));
}

function buscar_personaje(string $nombre): ?array {
    $st = db()->prepare('SELECT guid, name, level, online, map, position_x, position_y, position_z, orientation
                         FROM acore_characters.characters WHERE name = ? LIMIT 1');
    $st->execute([normalizar_personaje($nombre)]);
    $p = $st->fetch();
    return $p ?: null;
}

function texto_encontrado(array $p): string {
    return sprintf('Encontrado: personaje %s, nivel %d, en %s (%s)',
        $p['name'], $p['level'], nombre_mapa((int)$p['map']), $p['online'] ? 'en línea' : 'sin conexión');
}

// Modelos (avanzado): criaturas humanoides (type = 7) que existen en el mundo, sin repetir DisplayID, máximo 60.
function lista_modelos(string $filtro = ''): array {
    $sql = "SELECT m.CreatureDisplayID AS display, MIN(COALESCE(NULLIF(l.Name, ''), t.name)) AS nombre
            FROM acore_world.creature_template t
            JOIN acore_world.creature_template_model m ON m.CreatureID = t.entry AND m.Idx = 0
            LEFT JOIN acore_world.creature_template_locale l ON l.entry = t.entry AND l.locale = 'esMX'
            WHERE t.type = 7 AND t.entry < " . ENTRY_MIN . "
              AND t.name REGEXP '^[A-Za-z]'
              AND t.name NOT REGEXP 'bunny|credit|trigger|dnd|unused|deprecated|test|[(]ph[)]'
              AND EXISTS (SELECT 1 FROM acore_world.creature c WHERE c.id = t.entry)";
    $params = [];
    if ($filtro !== '') {
        $sql .= ' AND (t.name LIKE ? OR l.Name LIKE ?)';
        $like = '%' . addcslashes($filtro, '%_\\') . '%';
        $params = [$like, $like];
    }
    $sql .= ' GROUP BY m.CreatureDisplayID HAVING nombre REGEXP "^[[:alpha:]]" ORDER BY nombre LIMIT 60';
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

// ---- npc_creados.json: {"npcs": {entry: {"lugar": "...", "aplicado": bool}}, "borrados_sin_aplicar": n} ----
function leer_estado(): array {
    return normalizar_estado(is_file(ARCHIVO_NPC) ? (string)file_get_contents(ARCHIVO_NPC) : '');
}

function normalizar_estado(string $texto): array {
    $d = json_decode($texto, true);
    if (!is_array($d)) $d = [];
    if (!isset($d['npcs'])) {                     // formato anterior: {entry: "Junto a X"}
        $npcs = [];
        foreach ($d as $e => $v) if (is_numeric($e)) $npcs[(string)$e] = ['lugar' => (string)$v, 'aplicado' => true];
        $d = ['npcs' => $npcs, 'borrados_sin_aplicar' => 0];
    }
    $d['npcs'] = (array)$d['npcs'];
    $d['borrados_sin_aplicar'] = (int)($d['borrados_sin_aplicar'] ?? 0);
    return $d;
}

function cambiar_estado(callable $f): array {
    $fp = fopen(ARCHIVO_NPC, 'c+');
    if (!$fp) return leer_estado();
    flock($fp, LOCK_EX);
    // En Windows el bloqueo es obligatorio: hay que leer con el mismo manejador que tiene el bloqueo
    $d = $f(normalizar_estado((string)stream_get_contents($fp)));
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    flock($fp, LOCK_UN);
    fclose($fp);
    return $d;
}

function pendientes(array $d): int {
    $n = $d['borrados_sin_aplicar'];
    foreach ($d['npcs'] as $v) if (empty($v['aplicado'])) $n++;
    return $n;
}

function lista_npc(): array {
    $st = db()->prepare('SELECT t.entry, t.name, t.minlevel, t.faction, c.map
                         FROM acore_world.creature_template t
                         LEFT JOIN acore_world.creature c ON c.id = t.entry
                         WHERE t.entry >= ? ORDER BY t.entry');
    $st->execute([ENTRY_MIN]);
    $estado = leer_estado()['npcs'];
    $filas = [];
    foreach ($st->fetchAll() as $r) {
        $e = (string)$r['entry'];
        $filas[] = [
            'entry'    => (int)$e,
            'nombre'   => $r['name'],
            'nivel'    => (int)$r['minlevel'],
            'faccion'  => nombre_faccion((int)$r['faction']),
            'clase_f'  => clave_faccion((int)$r['faction']),
            'lugar'    => $estado[$e]['lugar'] ?? ($r['map'] !== null ? nombre_mapa((int)$r['map']) : '—'),
            'aplicado' => (bool)($estado[$e]['aplicado'] ?? true),
        ];
    }
    return $filas;
}

// ------------------------------------------------------------------
// Acciones (peticiones POST que devuelven JSON)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $resp = function (int $codigo, array $datos) { http_response_code($codigo); echo json_encode($datos, JSON_UNESCAPED_UNICODE); exit; };

    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) {
        $resp(400, ['error' => 'Datos inválidos (el texto debe enviarse en UTF-8).']);
    }
    if (!hash_equals($_SESSION['token'], (string)($in['token'] ?? ''))) {
        $resp(403, ['error' => 'La sesión caducó. Recarga la página.']);
    }
    $accion = (string)($in['accion'] ?? '');

    try {
        switch ($accion) {

        case 'buscar':
            $n = trim((string)($in['personaje'] ?? ''));
            $p = ($n === '' || mb_strlen($n) > 12) ? null : buscar_personaje($n);
            $resp(200, $p ? ['ok' => true, 'mensaje' => texto_encontrado($p)]
                          : ['ok' => false, 'mensaje' => 'No existe ningún personaje con ese nombre']);

        case 'modelos':
            $f = mb_substr(trim((string)($in['filtro'] ?? '')), 0, 40);
            $resp(200, ['ok' => true, 'modelos' => lista_modelos($f)]);

        case 'crear':
            [$max] = nivel_maximo();
            $nombre = trim((string)($in['nombre'] ?? ''));
            $desc   = trim((string)($in['descripcion'] ?? ''));
            $nivel  = filter_var($in['nivel'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
            $fclave = (string)($in['faccion'] ?? '');
            $raza   = (string)($in['raza'] ?? '');
            $manual = trim((string)($in['modelo_manual'] ?? ''));
            $pers   = trim((string)($in['personaje'] ?? ''));

            $errores = [];
            if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40 || !preg_match(REGEX_TEXTO, $nombre))
                $errores[] = 'Nombre: de 3 a 40 letras (se permiten espacios, apóstrofo y guion).';
            if ($nivel === false || $nivel === null) $errores[] = "Nivel: del 1 al $max.";
            if ($desc !== '' && (mb_strlen($desc) > 40 || !preg_match(REGEX_TEXTO, $desc)))
                $errores[] = 'Descripción: máximo 40 letras (se permiten espacios, apóstrofo y guion).';
            if (!isset(FACCIONES[$fclave])) $errores[] = 'Elige una facción.';

            // Modelo: ID manual > raza > criatura de la lista
            if ($manual !== '') {
                $modelo = filter_var($manual, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
                if ($modelo === false) $errores[] = 'ID de modelo: un número entero positivo.';
            } elseif ($raza !== '') {
                if (!isset(RAZAS[$raza])) $errores[] = 'Raza no válida.';
                else $modelo = RAZAS[$raza][1];
            } else {
                $modelo = filter_var($in['modelo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($modelo === false || $modelo === null) $errores[] = 'Elige una raza o un modelo.';
            }
            if ($pers === '') $errores[] = 'Escribe el nombre del personaje.';
            if ($errores) $resp(400, ['error' => implode(' ', $errores)]);

            $guardado = soap('saveall');   // guarda la posición de los jugadores conectados
            $p = buscar_personaje($pers);
            if (!$p) $resp(400, ['error' => 'No existe ningún personaje con ese nombre']);

            // 3 yardas delante del personaje, mirando hacia él
            $o = (float)$p['orientation'];
            $x = (float)$p['position_x'] + 3 * cos($o);
            $y = (float)$p['position_y'] + 3 * sin($o);
            $z = (float)$p['position_z'];
            $oNpc = fmod($o + M_PI, 2 * M_PI);
            $map = (int)$p['map'];
            $exp = $nivel > 70 ? 2 : ($nivel > 60 ? 1 : 0);   // expansión según el nivel (vida y daño correctos)

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $st = $pdo->prepare('SELECT MAX(entry) AS m FROM acore_world.creature_template WHERE entry >= ? FOR UPDATE');
                $st->execute([ENTRY_MIN]);
                $mx = $st->fetch()['m'];
                $entry = $mx === null ? ENTRY_MIN : (int)$mx + 1;

                $pdo->prepare('INSERT INTO acore_world.creature_template
                        (entry, name, subname, minlevel, maxlevel, exp, faction, npcflag, unit_class, ScriptName, AIName)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, \'\', \'\')')
                    ->execute([$entry, $nombre, $desc === '' ? null : $desc, $nivel, $nivel, $exp, FACCIONES[$fclave][0]]);
                $pdo->prepare('INSERT INTO acore_world.creature_template_model
                        (CreatureID, Idx, CreatureDisplayID, DisplayScale, Probability) VALUES (?, 0, ?, 1, 1)')
                    ->execute([$entry, $modelo]);
                $pdo->prepare('INSERT INTO acore_world.creature
                        (id, map, position_x, position_y, position_z, orientation, spawntimesecs)
                        VALUES (?, ?, ?, ?, ?, ?, 300)')
                    ->execute([$entry, $map, $x, $y, $z, $oNpc]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            $d = cambiar_estado(function ($d) use ($entry, $p) {
                $d['npcs'][(string)$entry] = ['lugar' => 'Junto a ' . $p['name'], 'aplicado' => false];
                return $d;
            });
            $resp(200, [
                'ok'         => true,
                'mensaje'    => 'NPC creado. Falta aplicarlo para que aparezca en el juego.'
                                . ($guardado ? '' : ' (No se pudo ejecutar «saveall»: se usó la última posición guardada.)'),
                'npcs'       => lista_npc(),
                'pendientes' => pendientes($d),
            ]);

        case 'borrar':
            $entry = filter_var($in['entry'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => ENTRY_MIN]]);
            if ($entry === false || $entry === null) $resp(400, ['error' => 'Entry no permitido: solo se pueden borrar NPC creados en esta página (entry >= 9000000).']);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM acore_world.creature WHERE id = ? AND id >= ?')->execute([$entry, ENTRY_MIN]);
                $pdo->prepare('DELETE FROM acore_world.creature_template_model WHERE CreatureID = ? AND CreatureID >= ?')->execute([$entry, ENTRY_MIN]);
                $pdo->prepare('DELETE FROM acore_world.creature_template WHERE entry = ? AND entry >= ?')->execute([$entry, ENTRY_MIN]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            $d = cambiar_estado(function ($d) use ($entry) {
                $k = (string)$entry;
                // Si ya estaba en el juego, sigue allí hasta reiniciar: queda un cambio pendiente
                if (!isset($d['npcs'][$k]) || !empty($d['npcs'][$k]['aplicado'])) $d['borrados_sin_aplicar']++;
                unset($d['npcs'][$k]);
                return $d;
            });
            $resp(200, ['ok' => true, 'mensaje' => 'NPC borrado. Pulsa Aplicar en el juego para que desaparezca del mundo.',
                        'npcs' => lista_npc(), 'pendientes' => pendientes($d)]);

        case 'aplicar':
            $ok = soap('server restart 5');
            if (!$ok && function_exists('shell_exec')) {
                $ok = trim((string)@shell_exec('docker restart ac-worldserver 2>&1')) === 'ac-worldserver';
            }
            if (!$ok) {
                $resp(500, ['error' => 'No se pudo reiniciar. Ejecuta a mano:', 'comando' => 'docker restart ac-worldserver']);
            }
            $d = cambiar_estado(function ($d) {
                foreach ($d['npcs'] as &$v) $v['aplicado'] = true;
                $d['borrados_sin_aplicar'] = 0;
                return $d;
            });
            $resp(200, ['ok' => true, 'mensaje' => 'Reiniciando el servidor. Entra al juego en uno o dos minutos.',
                        'npcs' => lista_npc(), 'pendientes' => 0]);

        default:
            $resp(400, ['error' => 'Acción no válida']);
        }
    } catch (PDOException $e) {
        error_log('crear_npc.php: ' . $e->getMessage());
        $resp(503, ['error' => 'Error de base de datos. ¿Está encendido Docker?']);
    }
}

// ------------------------------------------------------------------
// Página (GET)
// ------------------------------------------------------------------
[$nivelMax, $avisoNivel] = nivel_maximo();
$errorCarga = '';
try {
    $modelos = lista_modelos();
    $npcs = lista_npc();
} catch (PDOException $e) {
    error_log('crear_npc.php: ' . $e->getMessage());
    $modelos = [];
    $npcs = [];
    $errorCarga = 'No se pudo conectar a la base de datos. ¿Está encendido Docker?';
}
$pend = pendientes(leer_estado());
$paginaActual = 'npc';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear NPC — Servidor WoW 3.3.5a</title>
<link rel="stylesheet" href="/wow/estilo.css">
<script src="/wow/bustos.js"></script>
</head>
<body>
<?php require __DIR__ . '/menu.php'; ?>

<main class="pagina">
  <header class="encabezado">
    <h1>Crear un NPC</h1>
    <p>Elige cómo se llama, cómo se ve y dónde aparece.</p>
  </header>

  <?php if ($errorCarga): ?><div class="alerta alerta-error"><?= h($errorCarga) ?></div><?php endif; ?>
  <?php if ($avisoNivel): ?><div class="alerta alerta-error"><?= h($avisoNivel) ?></div><?php endif; ?>

  <div class="rejilla-npc">
    <form id="form-npc" class="panel" novalidate autocomplete="off">
      <div class="fila-2">
        <label class="campo">
          <span>Nombre</span>
          <input id="nombre" type="text" maxlength="40" required>
        </label>
        <label class="campo">
          <span>Nivel</span>
          <input id="nivel" type="number" min="1" max="<?= (int)$nivelMax ?>" value="<?= (int)$nivelMax ?>" required>
        </label>
      </div>
      <input id="nivel-barra" class="barra-nivel" type="range" min="1" max="<?= (int)$nivelMax ?>" value="<?= (int)$nivelMax ?>" aria-label="Nivel">
      <p class="ayuda">Máximo del servidor: <?= (int)$nivelMax ?></p>

      <label class="campo">
        <span>Descripción <small>(opcional)</small></span>
        <input id="descripcion" type="text" maxlength="40">
      </label>

      <section class="seccion">
        <h2>Raza</h2>
        <div class="razas" role="radiogroup" aria-label="Raza">
          <?php foreach (RAZAS as $clave => [$nombreRaza, , $fac]): ?>
            <label class="raza" data-faccion="<?= h($fac) ?>">
              <input type="radio" name="raza" value="<?= h($clave) ?>" data-faccion="<?= h($fac) ?>">
              <span class="raza-emblema" data-raza="<?= h($clave) ?>" data-faccion="<?= h($fac) ?>"></span>
              <span class="raza-nombre"><?= h($nombreRaza) ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <details class="avanzado" id="avanzado">
          <summary>Elegir otro modelo (avanzado)</summary>
          <label class="campo">
            <span>Buscar criatura por nombre</span>
            <input id="filtro-modelo" type="search" maxlength="40" placeholder="Ej.: guardia">
          </label>
          <label class="campo">
            <span>Criatura</span>
            <select id="modelo">
              <option value="">— Elige una criatura —</option>
              <?php foreach ($modelos as $m): ?>
                <option value="<?= (int)$m['display'] ?>"><?= h($m['nombre']) ?> (modelo <?= (int)$m['display'] ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="campo">
            <span>ID de modelo manual</span>
            <input id="modelo-manual" type="number" min="1" step="1">
          </label>
        </details>
      </section>

      <section class="seccion">
        <h2>Facción</h2>
        <div class="facciones" role="radiogroup" aria-label="Facción">
          <label class="faccion f-alianza">
            <input type="radio" name="faccion" value="alianza" checked>
            <span class="escudo" aria-hidden="true"></span>
            <span class="f-texto"><strong>Alianza</strong><small>Amistoso con la Alianza</small></span>
          </label>
          <label class="faccion f-horda">
            <input type="radio" name="faccion" value="horda">
            <span class="escudo" aria-hidden="true"></span>
            <span class="f-texto"><strong>Horda</strong><small>Amistoso con la Horda</small></span>
          </label>
          <label class="faccion f-amistoso">
            <input type="radio" name="faccion" value="amistoso">
            <span class="escudo" aria-hidden="true"></span>
            <span class="f-texto"><strong>Amistoso con todos</strong><small>No ataca a nadie</small></span>
          </label>
        </div>
      </section>

      <section class="seccion">
        <h2>Lugar</h2>
        <p class="ayuda">Aparece tres pasos delante del personaje.</p>
        <div class="caja-lugar">
          <label class="campo">
            <span>Nombre del personaje</span>
            <input id="personaje" type="text" maxlength="12">
          </label>
          <p id="estado-personaje" class="estado" aria-live="polite"></p>
        </div>
      </section>

      <div class="acciones">
        <button type="submit" class="boton boton-oro" id="btn-crear">Crear NPC</button>
        <button type="button" class="boton boton-borde" id="btn-aplicar" <?= $pend ? '' : 'disabled' ?>>Aplicar en el juego</button>
        <span class="ayuda" id="texto-pendientes"><?= $pend ? "Cambios pendientes: $pend" : 'No hay cambios pendientes' ?></span>
      </div>
      <div id="mensaje" class="alerta" hidden aria-live="polite"></div>
    </form>

    <aside class="panel vista-previa" id="vista-previa" data-faccion="alianza">
      <span class="etiqueta">Vista previa</span>
      <div class="pv-retrato" id="pv-retrato"></div>
      <h3 id="pv-nombre">Sin nombre</h3>
      <p id="pv-desc" class="pv-desc"></p>
      <p id="pv-nivel" class="pv-nivel">Nivel <?= (int)$nivelMax ?></p>
      <p class="pv-faccion"><span class="escudo escudo-chico" aria-hidden="true"></span><span id="pv-faccion">Alianza</span></p>
      <dl class="pv-datos">
        <div><dt>Modelo:</dt><dd id="pv-modelo">—</dd></div>
        <div><dt>Lugar:</dt><dd id="pv-lugar">—</dd></div>
      </dl>
    </aside>
  </div>

  <section class="panel">
    <h2>NPC creados</h2>
    <div class="tabla-caja">
      <table class="tabla">
        <thead><tr><th>Nombre</th><th>Nivel</th><th>Facción</th><th>Lugar</th><th>Estado</th><th></th></tr></thead>
        <tbody id="lista-npc"></tbody>
      </table>
    </div>
  </section>
</main>

<div id="dialogo" class="dialogo" hidden>
  <div class="panel dialogo-caja" role="alertdialog" aria-modal="true" aria-labelledby="dialogo-texto">
    <p id="dialogo-texto"></p>
    <div class="acciones">
      <button type="button" class="boton boton-oro" id="dialogo-si">Continuar</button>
      <button type="button" class="boton boton-borde" id="dialogo-no">Cancelar</button>
    </div>
  </div>
</div>

<script>
const TOKEN = <?= json_encode($_SESSION['token']) ?>;
const RAZAS = <?= json_encode(array_map(fn($r) => ['nombre' => $r[0], 'faccion' => $r[2]], RAZAS), JSON_UNESCAPED_UNICODE) ?>;
const NPCS_INICIALES = <?= json_encode($npcs, JSON_UNESCAPED_UNICODE) ?>;
const $ = id => document.getElementById(id);
const FACC = { alianza: 'Alianza', horda: 'Horda', amistoso: 'Amistoso con todos' };

async function pedir(datos) {
  const r = await fetch('crear_npc.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...datos, token: TOKEN })
  });
  const j = await r.json().catch(() => ({ error: 'Respuesta no válida del servidor' }));
  if (!r.ok) throw Object.assign(new Error(j.error || 'Error'), { datos: j });
  return j;
}

function mostrar(texto, tipo, comando) {
  const m = $('mensaje');
  m.hidden = false;
  m.className = 'alerta ' + (tipo === 'ok' ? 'alerta-ok' : 'alerta-error');
  m.textContent = texto;
  if (comando) { const c = document.createElement('code'); c.textContent = comando; m.append(' ', c); }
}

function confirmar(texto) {
  return new Promise(resolver => {
    $('dialogo-texto').textContent = texto;
    $('dialogo').hidden = false;
    $('dialogo-si').focus();
    const cerrar = v => { $('dialogo').hidden = true; $('dialogo-si').onclick = $('dialogo-no').onclick = null; resolver(v); };
    $('dialogo-si').onclick = () => cerrar(true);
    $('dialogo-no').onclick = () => cerrar(false);
  });
}

function marcarPendientes(n) {
  $('btn-aplicar').disabled = !n;
  $('texto-pendientes').textContent = n ? 'Cambios pendientes: ' + n : 'No hay cambios pendientes';
}

// Emblemas de las tarjetas de raza
document.querySelectorAll('.raza-emblema').forEach((el, i) => { el.innerHTML = busto(el.dataset.raza, el.dataset.faccion, 'e' + i); });

// --- Vista previa ---
const razaElegida = () => (document.querySelector('input[name=raza]:checked') || {}).value || '';
const faccionElegida = () => document.querySelector('input[name=faccion]:checked').value;

function actualizarVista() {
  const raza = razaElegida(), f = faccionElegida();
  $('pv-retrato').innerHTML = busto(raza, f, 'pv');
  $('pv-nombre').textContent = $('nombre').value.trim() || 'Sin nombre';
  const d = $('descripcion').value.trim();
  $('pv-desc').textContent = d ? '<' + d + '>' : '';
  $('pv-nivel').textContent = 'Nivel ' + ($('nivel').value || '—');
  $('pv-faccion').textContent = FACC[f];
  $('vista-previa').dataset.faccion = f;
  const manual = $('modelo-manual').value.trim(), sel = $('modelo').selectedOptions[0];
  $('pv-modelo').textContent = manual ? 'ID ' + manual
    : raza ? RAZAS[raza].nombre
    : (sel && sel.value ? sel.textContent : '—');
  const p = $('personaje').value.trim();
  $('pv-lugar').textContent = p ? 'junto a ' + p : '—';
}

['nombre', 'descripcion', 'personaje'].forEach(id => $(id).addEventListener('input', actualizarVista));
document.querySelectorAll('input[name=faccion]').forEach(r => r.addEventListener('change', actualizarVista));

// Elegir raza: preselecciona su facción y limpia el modelo avanzado
document.querySelectorAll('input[name=raza]').forEach(r => r.addEventListener('change', () => {
  document.querySelector(`input[name=faccion][value=${r.dataset.faccion}]`).checked = true;
  $('modelo').value = '';
  $('modelo-manual').value = '';
  actualizarVista();
}));

// Usar el modelo avanzado deselecciona la raza
function quitarRaza() { document.querySelectorAll('input[name=raza]').forEach(r => r.checked = false); actualizarVista(); }
$('modelo').addEventListener('change', () => { if ($('modelo').value) quitarRaza(); else actualizarVista(); });
$('modelo-manual').addEventListener('input', () => { if ($('modelo-manual').value.trim()) quitarRaza(); else actualizarVista(); });

// Nivel: número y barra sincronizados
$('nivel').addEventListener('input', () => { $('nivel-barra').value = $('nivel').value; actualizarVista(); });
$('nivel-barra').addEventListener('input', () => { $('nivel').value = $('nivel-barra').value; actualizarVista(); });

// Buscar criatura por nombre
let tFiltro;
$('filtro-modelo').addEventListener('input', () => {
  clearTimeout(tFiltro);
  tFiltro = setTimeout(async () => {
    try {
      const j = await pedir({ accion: 'modelos', filtro: $('filtro-modelo').value.trim() });
      const sel = $('modelo');
      sel.replaceChildren(new Option(j.modelos.length ? '— Elige una criatura —' : 'Ninguna criatura coincide', ''));
      for (const m of j.modelos) sel.add(new Option(`${m.nombre} (modelo ${m.display})`, m.display));
      actualizarVista();
    } catch (e) { mostrar(e.message, 'error'); }
  }, 350);
});

// Buscar personaje mientras se escribe
let tBuscar;
$('personaje').addEventListener('input', () => {
  clearTimeout(tBuscar);
  const est = $('estado-personaje');
  if (!$('personaje').value.trim()) { est.textContent = ''; est.className = 'estado'; return; }
  tBuscar = setTimeout(async () => {
    try {
      const j = await pedir({ accion: 'buscar', personaje: $('personaje').value });
      est.textContent = j.mensaje;
      est.className = 'estado ' + (j.ok ? 'estado-ok' : 'estado-error');
    } catch (e) { est.textContent = e.message; est.className = 'estado estado-error'; }
  }, 400);
});

// Tabla de NPC creados
function dibujarLista(npcs) {
  const tb = $('lista-npc');
  tb.replaceChildren();
  if (!npcs.length) {
    const td = tb.insertRow().insertCell();
    td.colSpan = 6; td.className = 'vacio'; td.textContent = 'Todavía no hay NPC creados.';
    return;
  }
  for (const n of npcs) {
    const tr = tb.insertRow();
    tr.insertCell().textContent = n.nombre;
    tr.insertCell().textContent = n.nivel;
    const s = document.createElement('span');
    s.className = 'insignia i-' + n.clase_f; s.textContent = n.faccion;
    tr.insertCell().append(s);
    tr.insertCell().textContent = n.lugar;
    const e = document.createElement('span');
    e.className = 'estado-npc ' + (n.aplicado ? 'en-juego' : 'pendiente');
    e.textContent = n.aplicado ? 'En el juego' : 'Pendiente';
    tr.insertCell().append(e);
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'boton-borrar'; b.textContent = 'Borrar';
    b.dataset.entry = n.entry; b.dataset.nombre = n.nombre;
    tr.insertCell().append(b);
  }
}

// Crear
$('form-npc').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = $('btn-crear');
  btn.disabled = true;
  try {
    const j = await pedir({
      accion: 'crear',
      nombre: $('nombre').value,
      nivel: $('nivel').value,
      descripcion: $('descripcion').value,
      faccion: faccionElegida(),
      raza: razaElegida(),
      modelo: $('modelo').value,
      modelo_manual: $('modelo-manual').value,
      personaje: $('personaje').value
    });
    mostrar(j.mensaje, 'ok');
    dibujarLista(j.npcs);
    marcarPendientes(j.pendientes);
  } catch (err) { mostrar(err.message, 'error'); }
  finally { btn.disabled = false; }
});

// Borrar
$('lista-npc').addEventListener('click', async e => {
  const b = e.target.closest('.boton-borrar');
  if (!b) return;
  if (!await confirmar(`¿Borrar el NPC «${b.dataset.nombre}»?`)) return;
  try {
    const j = await pedir({ accion: 'borrar', entry: Number(b.dataset.entry) });
    mostrar(j.mensaje, 'ok');
    dibujarLista(j.npcs);
    marcarPendientes(j.pendientes);
  } catch (err) { mostrar(err.message, 'error'); }
});

// Aplicar en el juego
$('btn-aplicar').addEventListener('click', async () => {
  if (!await confirmar('Esto reinicia el servidor y desconecta a todos los jugadores. ¿Continuar?')) return;
  try {
    const j = await pedir({ accion: 'aplicar' });
    mostrar(j.mensaje, 'ok');
    dibujarLista(j.npcs);
    marcarPendientes(0);
  } catch (err) { mostrar(err.message, 'error', err.datos && err.datos.comando); }
});

dibujarLista(NPCS_INICIALES);
actualizarVista();
</script>
</body>
</html>
