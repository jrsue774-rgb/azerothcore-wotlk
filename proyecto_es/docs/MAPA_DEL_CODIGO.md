# Mapa del código: dónde está cada cosa

Todas las rutas parten de `D:\wow\azerothcore-wotlk\`, salvo las de la página web, que están en `C:\xampp\htdocs\`.
Cada línea se comprobó buscándola en el código (grep). El formato es `archivo:línea`.

---

## (a) Dónde se define la tabla `account` (cuentas), base `acore_auth`

| Qué | Archivo:línea |
|---|---|
| Inicio de la tabla | `data/sql/base/db_auth/account.sql:23` |
| `username` (usuario) | `data/sql/base/db_auth/account.sql:25` |
| `salt` (sal, 32 bytes) | `data/sql/base/db_auth/account.sql:26` |
| `verifier` (verificador, 32 bytes) | `data/sql/base/db_auth/account.sql:27` |
| `email` (correo) | `data/sql/base/db_auth/account.sql:30` |
| `joindate` (fecha de registro) | `data/sql/base/db_auth/account.sql:32` |
| `last_ip` (última IP) | `data/sql/base/db_auth/account.sql:33` |
| `last_login` (último ingreso) | `data/sql/base/db_auth/account.sql:38` |
| `online` (conectado) | `data/sql/base/db_auth/account.sql:39` |
| Usuario único (no se repite) | `data/sql/base/db_auth/account.sql:50` |

**En una línea:** este archivo crea la tabla de cuentas. No hay columna de contraseña, solo `salt` y `verifier`.

Tabla de reinos (`realmlist`): `data/sql/base/db_auth/realmlist.sql:23`; nombre en la línea 25, dirección en la 26, puerto en la 29.

---

## (b) Dónde el authserver calcula y verifica la sal y el verificador (SRP6)

| Qué | Archivo:línea |
|---|---|
| Declaración de la clase SRP6 | `src/common/Cryptography/Authentication/SRP6.h:28` |
| Crea sal + verificador al registrar (`MakeRegistrationData`) | `src/common/Cryptography/Authentication/SRP6.cpp:31` |
| Fórmula del verificador: `v = g ^ H(s, H(usuario:clave)) mod N` | `src/common/Cryptography/Authentication/SRP6.cpp:39` (fórmula en la línea 41) |
| Verifica la respuesta del cliente al iniciar sesión (`VerifyChallengeResponse`) | `src/common/Cryptography/Authentication/SRP6.cpp:87` |
| El authserver carga la sal y el verificador de la base | `src/server/apps/authserver/Server/AuthSession.cpp:409-411` |
| El authserver comprueba si la contraseña es correcta | `src/server/apps/authserver/Server/AuthSession.cpp:473-474` |

**En una línea:** la contraseña nunca viaja ni se guarda. El servidor solo compara una prueba matemática (SRP6) con el verificador guardado.

---

## (c) Dónde se crea una cuenta (AccountMgr)

| Qué | Archivo:línea |
|---|---|
| Función `AccountMgr::CreateAccount` | `src/server/game/Accounts/AccountMgr.cpp:43` |
| Pasa usuario y clave a MAYÚSCULAS | `src/server/game/Accounts/AccountMgr.cpp:54-55` |
| Comprueba que el usuario no exista | `src/server/game/Accounts/AccountMgr.cpp:58` |
| Calcula sal y verificador | `src/server/game/Accounts/AccountMgr.cpp:64` |
| Hace el INSERT en la base | `src/server/game/Accounts/AccountMgr.cpp:61-71` |
| El SQL exacto del INSERT (`LOGIN_INS_ACCOUNT`) | `src/server/database/Database/Implementation/LoginDatabase.cpp:81` |
| El comando `.account create` llama a `CreateAccount` | `src/server/scripts/Commands/cs_account.cpp:280` (llamada en la línea 296) |

**En una línea:** el comando `account create` usa `CreateAccount`, que calcula la sal y el verificador y los inserta en `account`.

---

## (d) Dónde se define la tabla `characters` (personajes), base `acore_characters`

| Qué | Archivo:línea |
|---|---|
| Inicio de la tabla | `data/sql/base/db_characters/characters.sql:23` |
| `guid` (id del personaje) | línea 24 |
| `account` (id de la cuenta dueña) | línea 25 |
| `name` (nombre) | línea 26 |
| `race` / `class` / `gender` (raza, clase, género) | líneas 27 / 28 / 29 |
| `level` (nivel) | línea 30 |
| `money` (dinero en monedas de cobre) | línea 32 |
| `map` (mapa) | línea 44 |
| `online` (conectado) | línea 49 |
| `totaltime` (tiempo jugado, en segundos) | línea 51 |
| `zone` (zona) | línea 66 |
| Índice por cuenta (une el personaje con su cuenta) | línea 105 |

**En una línea:** cada fila es un personaje, y la columna `account` lo une con su cuenta de `acore_auth.account`.

---

## (e) Dónde se leen el nivel, la raza, la clase, el mapa y la zona de un personaje

**1. En la lista de personajes (la pantalla de selección):**

| Qué | Archivo:línea |
|---|---|
| Consulta SQL `CHAR_SEL_ENUM` (lee race, class, level, zone, map) | `src/server/database/Database/Implementation/CharacterDatabase.cpp:43` |
| Lee la raza y la clase | `src/server/game/Entities/Player/Player.cpp:1168-1169` |
| Lee la zona | `src/server/game/Entities/Player/Player.cpp:1201` |
| Lee el nivel | `src/server/game/Entities/Player/Player.cpp:1209` |
| Lee el mapa | `src/server/game/Entities/Player/Player.cpp:1211` |

**2. Al entrar al mundo con el personaje:**

| Qué | Archivo:línea |
|---|---|
| Consulta SQL `CHAR_SEL_CHARACTER` | `src/server/database/Database/Implementation/CharacterDatabase.cpp:69` |
| Función `Player::LoadFromDB` | `src/server/game/Entities/Player/PlayerStorage.cpp:5023` |
| Lee la raza y la clase | `src/server/game/Entities/Player/PlayerStorage.cpp:5090-5096` |
| Lee el nivel | `src/server/game/Entities/Player/PlayerStorage.cpp:5098` |
| Lee la posición y el mapa | `src/server/game/Entities/Player/PlayerStorage.cpp:5188-5189` |

**En una línea:** el servidor lee esas columnas con consultas preparadas y las convierte en datos del personaje. Al entrar al mundo la zona no se lee de la base: se recalcula a partir de la posición.

---

## (f) Dónde el servidor se conecta a la base

| Qué | Archivo:línea |
|---|---|
| `LoginDatabaseInfo` (worldserver) | `env/dist/etc/worldserver.conf:123` |
| `WorldDatabaseInfo` (worldserver) | `env/dist/etc/worldserver.conf:124` |
| `CharacterDatabaseInfo` (worldserver) | `env/dist/etc/worldserver.conf:125` |
| `LoginDatabaseInfo` (authserver) | `env/dist/etc/authserver.conf:232` |
| **Lo que de verdad se usa con Docker:** `AC_LOGIN_DATABASE_INFO`, `AC_WORLD_DATABASE_INFO`, `AC_CHARACTER_DATABASE_INFO` | `docker-compose.yml:75-77` (worldserver) y `docker-compose.yml:43-45` (importador de base) |
| El código que hace que una variable `AC_...` reemplace a la línea del `.conf` | `src/common/Configuration/Config.cpp:435-443` |

**En una línea:** el formato es `servidor;puerto;usuario;contraseña;base`. Con Docker, las variables `AC_...` del `docker-compose.yml` reemplazan lo que dice el `.conf`, y la contraseña sale del archivo `.env`.

---

## (g) La página de registro (PHP) y cómo guarda la cuenta

Carpeta: `C:\xampp\htdocs\wow\`

| Qué | Archivo:línea |
|---|---|
| El formulario | `registro.html` |
| Valida el usuario (3 a 16 letras o números) | `registro.php:30` |
| Valida la contraseña (6 a 10 letras o números) | `registro.php:36` |
| Arma el comando `account create usuario clave` | `registro.php:41` |
| Lo envía al worldserver por SOAP (puerto 7878) | `registro.php:43-57` |
| Datos de conexión a SOAP (contiene una clave, **no mostrar**) | `config.php` |
| El correo **no** se guarda | `registro.php:69` |

**En una línea:** la página web no toca la base. Le pide al servidor del juego, por SOAP, que ejecute `account create`. Este llama a `AccountMgr::CreateAccount` (punto c), que calcula el SRP6 (punto b) y guarda la fila en `account` (punto a).

---

## Recorrido completo de una cuenta nueva

```
registro.html  →  registro.php:41 (arma el comando)
               →  SOAP puerto 7878  →  cs_account.cpp:296 (.account create)
               →  AccountMgr.cpp:64 (calcula sal y verificador con SRP6.cpp:31)
               →  LoginDatabase.cpp:81 (INSERT INTO account)
               →  tabla acore_auth.account  →  vista acore_es.cuentas  →  panel web
```
