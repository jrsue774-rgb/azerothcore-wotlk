# Proyecto en español: servidor WoW 3.3.5a + página web

Esta carpeta contiene lo que **agregamos nosotros** al servidor AzerothCore para la exposición de **Base de Datos**.
El resto del repositorio es AzerothCore original (no se modificó `src/`).

## ¿Qué hay aquí?

| Carpeta / archivo | Para qué sirve |
|---|---|
| `web/wow/registro.html` + `registro.php` | Página para crear una cuenta del juego. Envía el comando al servidor por SOAP. |
| `web/wow/crear_npc.php` (+ `bustos.js`, `menu.php`, `estilo.css`, `fuentes/`) | Página para crear NPC propios (número de entry desde 9000000) y aplicarlos en el juego. |
| `web/wow/apagar.php`, `ensender.php` | Apagar y encender el servidor desde el navegador (protegidos con una clave). |
| `web/panel/index.php` + `datos.php` | Panel de **solo lectura** que muestra cuentas, personajes y reinos en español. |
| `sql/crear_zonas.sql` | Crea la tabla `acore_es.zonas` (número de zona → nombre en español). |
| `sql/crear_vistas.sql` | Crea la base `acore_es` con **vistas en español** que leen en vivo las tablas originales. |
| `scripts/` | `ensender.sh`, `apagar.sh` y `actualizar.sh` para manejar Docker. |
| `docs/` | Guía de la exposición, mapa del código y dónde está cada cosa. |
| `docker-compose.override.ejemplo.yml` | Activa SOAP y agrega phpMyAdmin (puerto 8080). |

## Lo que NO se sube (por seguridad)

- Contraseñas: `.env`, `config.php`, `config_npc.php`, `config_panel.php` y los `.conf` del servidor.
- Datos de la base de datos (cuentas, personajes) y los registros (logs).

En su lugar hay archivos `*.ejemplo.php` con datos inventados.

## Cómo instalarlo (resumen)

1. **Servidor:** en la carpeta del repositorio, `docker compose up -d` (AzerothCore con Docker).
2. **SOAP y phpMyAdmin:** copiar `docker-compose.override.ejemplo.yml` a la raíz del repositorio como `docker-compose.override.yml`.
3. **Base en español:** ejecutar en MySQL primero `sql/crear_zonas.sql` y luego `sql/crear_vistas.sql`.
4. **Usuarios de MySQL con pocos permisos** (cambia `TU_CLAVE`):
   ```sql
   CREATE USER 'panel_lectura'@'%' IDENTIFIED BY 'TU_CLAVE';
   GRANT SELECT ON acore_es.* TO 'panel_lectura'@'%';

   CREATE USER 'panel_npc'@'%' IDENTIFIED BY 'TU_CLAVE';
   GRANT SELECT, INSERT, DELETE ON acore_world.creature                 TO 'panel_npc'@'%';
   GRANT SELECT, INSERT, DELETE ON acore_world.creature_template        TO 'panel_npc'@'%';
   GRANT SELECT, INSERT, DELETE ON acore_world.creature_template_model  TO 'panel_npc'@'%';
   GRANT SELECT ON acore_world.creature_template_locale                 TO 'panel_npc'@'%';
   GRANT SELECT ON acore_characters.characters                          TO 'panel_npc'@'%';
   ```
5. **Página web (XAMPP):** copiar `web/wow` y `web/panel` dentro de `C:\xampp\htdocs\`.
6. **Configuración:** en cada carpeta, copiar el `*.ejemplo.php` sin la palabra `.ejemplo` y poner los datos reales.
   En `apagar.php` y `ensender.php`, cambiar `CAMBIA_ESTA_CLAVE`.

Direcciones: registro `http://localhost/wow/registro.html` · Crear NPC `http://localhost/wow/crear_npc.php` · panel `http://localhost/panel/`.

## Reglas que seguimos

- Nunca se modifican ni borran tablas o filas originales del juego. Solo se agregan NPC con entry ≥ 9000000.
- El panel solo lee (permiso `SELECT`), a través de vistas.
- La contraseña de una cuenta nunca se guarda: AzerothCore guarda una **sal** y un **verificador** (SRP6).
