-- crear_vistas.sql
-- Crea la base acore_es con VISTAS en español que leen EN VIVO las tablas originales.
-- No modifica acore_auth, acore_characters ni acore_world: solo las lee.
-- Requiere la tabla acore_es.zonas (crear_zonas.sql) para la columna zona.
-- Para deshacer: DROP DATABASE acore_es;

CREATE DATABASE IF NOT EXISTS acore_es
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE acore_es;

-- ---------------------------------------------------------------
-- Vista: cuentas  (lee acore_auth.account)
-- ---------------------------------------------------------------
CREATE OR REPLACE SQL SECURITY DEFINER VIEW cuentas AS
SELECT
  a.id                 AS id,
  a.username           AS usuario,
  a.email              AS correo,
  a.joindate           AS fecha_registro,
  a.last_login         AS ultimo_ingreso,
  a.last_ip            AS ultima_ip,
  CASE WHEN a.online > 0 THEN 'Sí' ELSE 'No' END AS conectado,
  HEX(a.salt)          AS sal,
  HEX(a.verifier)      AS verificador,
  (SELECT COUNT(*) FROM acore_characters.characters AS ch WHERE ch.account = a.id) AS personajes
FROM acore_auth.account AS a;

-- ---------------------------------------------------------------
-- Vista: personajes  (lee acore_characters.characters + acore_auth.account)
-- ---------------------------------------------------------------
CREATE OR REPLACE SQL SECURITY DEFINER VIEW personajes AS
SELECT
  c.guid AS id,
  c.name AS nombre,
  a.username AS cuenta,
  c.level AS nivel,
  CASE c.race
    WHEN 1  THEN 'Humano'
    WHEN 2  THEN 'Orco'
    WHEN 3  THEN 'Enano'
    WHEN 4  THEN 'Elfo de la noche'
    WHEN 5  THEN 'No-muerto'
    WHEN 6  THEN 'Tauren'
    WHEN 7  THEN 'Gnomo'
    WHEN 8  THEN 'Trol'
    WHEN 10 THEN 'Elfo de sangre'
    WHEN 11 THEN 'Draenei'
    ELSE CAST(c.race AS CHAR)
  END AS raza,
  CASE c.class
    WHEN 1  THEN 'Guerrero'
    WHEN 2  THEN 'Paladín'
    WHEN 3  THEN 'Cazador'
    WHEN 4  THEN 'Pícaro'
    WHEN 5  THEN 'Sacerdote'
    WHEN 6  THEN 'Caballero de la Muerte'
    WHEN 7  THEN 'Chamán'
    WHEN 8  THEN 'Mago'
    WHEN 9  THEN 'Brujo'
    WHEN 11 THEN 'Druida'
    ELSE CAST(c.class AS CHAR)
  END AS clase,
  CASE c.gender
    WHEN 0 THEN 'Hombre'
    WHEN 1 THEN 'Mujer'
    ELSE CAST(c.gender AS CHAR)
  END AS genero,
  CASE
    WHEN c.race IN (1,3,4,7,11) THEN 'Alianza'
    WHEN c.race IN (2,5,6,8,10) THEN 'Horda'
    ELSE 'Desconocida'
  END AS faccion,
  c.money DIV 10000 AS oro,
  (c.money DIV 100) MOD 100 AS plata,
  c.money MOD 100 AS cobre,
  CASE c.map
    WHEN 0   THEN 'Reinos del Este'
    WHEN 1   THEN 'Kalimdor'
    WHEN 530 THEN 'Terrallende'
    WHEN 571 THEN 'Rasganorte'
    ELSE CAST(c.map AS CHAR)
  END AS mapa,
  c.zone AS id_zona,
  COALESCE(z.nombre, CONCAT('Zona ', c.zone)) AS zona,
  g.name AS hermandad,
  CASE WHEN c.online > 0 THEN 'Sí' ELSE 'No' END AS conectado,
  c.totaltime AS tiempo_jugado_seg,
  c.totaltime DIV 3600 AS horas_jugadas,
  CASE WHEN c.logout_time > 0 THEN FROM_UNIXTIME(c.logout_time) END AS ultima_conexion
FROM acore_characters.characters AS c
LEFT JOIN acore_auth.account AS a ON a.id = c.account
LEFT JOIN acore_es.zonas AS z ON z.id = c.zone
LEFT JOIN acore_characters.guild_member AS gm ON gm.guid = c.guid
LEFT JOIN acore_characters.guild AS g ON g.guildid = gm.guildid;

-- ---------------------------------------------------------------
-- Vista: reinos  (lee acore_auth.realmlist)
-- ---------------------------------------------------------------
CREATE OR REPLACE SQL SECURITY DEFINER VIEW reinos AS
SELECT
  r.id      AS id,
  r.name    AS nombre,
  r.address AS direccion,
  r.port    AS puerto
FROM acore_auth.realmlist AS r;
