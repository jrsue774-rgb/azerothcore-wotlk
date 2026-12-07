# Guía de exposición: la base de datos del servidor WoW

## Antes de empezar (5 minutos antes)
1. Abrir **Docker Desktop** y esperar a que diga *Engine running*. Los servidores se encienden solos.
2. Abrir el **Panel de control de XAMPP** y pulsar **Start** en *Apache*.
3. Abrir en el navegador **http://localhost/panel/** (el panel) y **http://localhost/wow/registro.html** (la página de registro).

---

## 1. Idea general (para decirlo al inicio)
> "El servidor usa **MySQL** con **tres bases de datos**: `acore_auth` guarda las **cuentas**, `acore_characters` guarda los **personajes** y `acore_world` guarda el **mundo del juego** (monstruos, objetos, misiones). Las tablas están en inglés porque el programa las busca por ese nombre. Para mostrarlas en español creamos una base aparte, `acore_es`, con **vistas**: una vista es una tabla *virtual* que lee la original en vivo, sin copiarla ni modificarla."

Datos para impresionar: `acore_world` tiene **314 tablas** y casi **3 millones de filas**, por ejemplo 150.161 criaturas colocadas en el mapa y 46.096 objetos.

---

## 2. Tabla `account` (cuentas), base `acore_auth` → pestaña **Cuentas**
| Campo en el panel | Campo original | Qué significa |
|---|---|---|
| ID | `id` | Número único de la cuenta. |
| Usuario | `username` | Nombre para entrar al juego (se guarda en MAYÚSCULAS). |
| Correo | `email` | Correo. Sale vacío en las cuentas de la web, porque la página todavía no lo envía. |
| Fecha de registro | `joindate` | Cuándo se creó la cuenta. |
| Último ingreso / Última IP | `last_login` / `last_ip` | Cuándo y desde qué dirección entró por última vez. |
| Conectado | `online` | Si ahora mismo está dentro del juego. |
| Sal / Verificador | `salt` / `verifier` | **No es la contraseña.** Son el resultado de un cálculo matemático (SRP6). |

**Frase clave:** *"La contraseña nunca se guarda. Al registrarse se genera una **sal** aleatoria y, con ella, un **verificador**. Al iniciar sesión, el servidor comprueba que el jugador conoce la contraseña sin que esta viaje por la red."*

**Demostración:** crear una cuenta en `registro.html` y mirar cómo aparece en la pestaña Cuentas en menos de 10 segundos.

---

## 3. Tabla `characters` (personajes), base `acore_characters` → pestaña **Personajes**
| Campo en el panel | Campo original | Qué significa |
|---|---|---|
| ID | `guid` | Número único del personaje. |
| Nombre | `name` | Nombre del personaje. |
| Cuenta | `account` | Número de la cuenta dueña; el panel muestra su nombre uniéndola con `account`. **Así se relacionan las dos tablas.** |
| Nivel | `level` | Nivel (1 a 80). |
| Raza / Clase / Género | `race` / `class` / `gender` | Se guardan como **números** (por ejemplo, raza 1 = Humano). La vista los traduce. |
| Facción | (se calcula a partir de `race`) | Alianza u Horda según la raza. |
| Oro | `money` | Se guarda en monedas de **cobre**: 1 oro = 10.000 cobre. |
| Mapa / ID de zona | `map` / `zone` | Dónde está el personaje. El nombre de la zona no está en la base: viene de archivos del juego. |
| Tiempo jugado | `totaltime` | Segundos jugados (el panel lo muestra en horas y minutos). |

**Frase clave:** *"Una cuenta puede tener varios personajes: es una relación **uno a muchos**. La columna `account` de `characters` apunta al `id` de `account`."*

**Demostración:** crear un personaje en el juego y verlo aparecer en la pestaña Personajes. Si el personaje está jugando, «Conectado» cambia a **Sí**.

Si en «Cuenta» aparece **—**, ese personaje pertenece a una cuenta que ya no existe.

---

## 4. Tabla `realmlist` (reinos), base `acore_auth` → pestaña **Reinos**
| Campo | Original | Qué significa |
|---|---|---|
| Nombre | `name` | Nombre del reino que se ve en la lista del juego (*AzerothCore*). |
| Dirección / Puerto | `address` / `port` | Adónde se conecta el juego después de iniciar sesión (puerto 8085). |

**Frase clave:** *"El jugador inicia sesión en el **authserver** (puerto 3724), que consulta esta tabla para decirle a qué **worldserver** conectarse."*

---

## 5. Si el profesor pide "muéstrenos en el código"
Abrir **`D:\wow\MAPA_DEL_CODIGO.md`**. Ahí están el archivo y la línea de cada cosa. Los tres más probables:
- Tabla `account`: `data/sql/base/db_auth/account.sql:23`
- Creación de una cuenta: `src/server/game/Accounts/AccountMgr.cpp:43`
- Cálculo del verificador (SRP6): `src/common/Cryptography/Authentication/SRP6.cpp:39`

## 6. Botón «Abrir phpMyAdmin»
Abre http://localhost:8080 para ver las tablas originales en inglés. Sirve para mostrar que la vista `acore_es.cuentas` y la tabla `acore_auth.account` tienen los mismos datos.
**Ojo:** en phpMyAdmin **no** editar ni borrar nada.

## Preguntas que pueden hacer
- **¿Por qué no traducir las tablas?** Porque el servidor las busca por su nombre en inglés y dejaría de funcionar.
- **¿El panel puede cambiar datos?** No. Usa un usuario de MySQL que **solo puede leer** las vistas.
- **¿Dónde está la contraseña?** En ningún lado. Solo se guardan la sal y el verificador.
