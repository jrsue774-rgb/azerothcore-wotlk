# Dónde está todo: proyecto servidor WoW

## 1. Carpetas del proyecto

| Qué | Dónde |
|---|---|
| Servidor (AzerothCore) | `D:\wow\azerothcore-wotlk\` |
| Configuración del servidor | `D:\wow\azerothcore-wotlk\env\dist\etc\` (`worldserver.conf`, `authserver.conf`) |
| Configuración de Docker | `D:\wow\azerothcore-wotlk\docker-compose.yml` (oficial, no tocar) y `docker-compose.override.yml` (la nuestra: SOAP y phpMyAdmin) |
| Contraseña root de MySQL | `D:\wow\azerothcore-wotlk\.env` (**no compartir**) |
| Módulo de la casa de subastas | `D:\wow\azerothcore-wotlk\modules\mod-auctionsim\` |
| Registros (logs) del servidor | `D:\wow\azerothcore-wotlk\env\dist\logs\` |
| Cliente del juego | `D:\wow\ChromieCraft_3.3.5a\ChromieCraft_3.3.5a\` (realmlist: `Data\*\realmlist.wtf`) |
| Scripts para encender, apagar y actualizar | `D:\wow\ensender.sh`, `D:\wow\apagar.sh`, `D:\wow\actualizar.sh` |
| Página de registro de cuentas | `C:\xampp\htdocs\wow\` (`registro.html`, `registro.php`, `config.php`) |
| Respaldo antiguo (2 de noviembre) | `D:\RESPALDO\` |

## 2. Archivos nuevos (creados para la exposición)

| Archivo | Para qué |
|---|---|
| `D:\wow\GUIA_EXPOSICION.md` | Guion de la exposición, en español sencillo. |
| `D:\wow\MAPA_DEL_CODIGO.md` | Archivo y línea de cada parte del código. |
| `D:\wow\DONDE_ESTA_TODO.md` | Este documento. |
| `D:\wow\conteo_tablas_paso2.tsv` | Filas de cada una de las 445 tablas (foto del 6 de diciembre de 2026). |
| `D:\wow\panel_es\crear_vistas.sql` | El SQL que crea la base `acore_es` y sus 3 vistas. |
| `C:\xampp\htdocs\panel\index.php` | La página del panel (3 pestañas). |
| `C:\xampp\htdocs\panel\datos.php` | Devuelve los datos de las vistas en JSON. |
| `C:\xampp\htdocs\panel\config_panel.php` | Conexión del usuario `panel_lectura` (contiene su clave; **no compartir**). |
| `C:\xampp\htdocs\panel\.htaccess` | Impide abrir `config_panel.php` desde el navegador. |

En MySQL se añadieron:
- La base **`acore_es`**, con las vistas `cuentas`, `personajes` y `reinos`.
- El usuario **`panel_lectura`**, que solo tiene permiso `SELECT` sobre `acore_es.*`.

## 3. Direcciones web

| Qué | URL |
|---|---|
| **Panel** | http://localhost/panel/ |
| Registro de cuentas | http://localhost/wow/registro.html |
| phpMyAdmin | http://localhost:8080 |

## 4. Puertos

| Puerto | Servicio |
|---|---|
| 3724 | authserver (inicio de sesión) |
| 8085 | worldserver (el juego) |
| 7878 | SOAP (comandos remotos; lo usa `registro.php`) |
| 3307 | MySQL, visto desde el PC (3306 dentro de Docker) |
| 8080 | phpMyAdmin |
| 80 | Apache de XAMPP (panel y registro) |

## 5. Cómo deshacer todo lo nuevo

Las tres bases originales quedan intactas. Para quitar solo lo añadido:

```sql
DROP DATABASE acore_es;
DROP USER 'panel_lectura'@'%';
```
Después, borrar la carpeta `C:\xampp\htdocs\panel\` y la carpeta `D:\wow\panel_es\`.

Hay además una cuenta de prueba, **PRUEBAPANEL**, creada al verificar la página de registro. Para quitarla, usar en la consola del worldserver el comando `.account delete PRUEBAPANEL`.
