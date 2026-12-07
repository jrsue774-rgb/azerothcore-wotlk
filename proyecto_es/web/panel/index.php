<?php header('Content-Type: text/html; charset=utf-8'); $paginaActual = 'panel'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel en español — Servidor WoW 3.3.5a</title>
<link rel="stylesheet" href="/wow/estilo.css">
</head>
<body>
<?php require __DIR__ . '/../wow/menu.php'; ?>

<main class="pagina">
  <header class="encabezado">
    <h1>Panel en español</h1>
    <p>Solo lectura · se actualiza cada 5 segundos</p>
  </header>

  <div class="panel-pestanas" role="tablist">
    <button data-vista="cuentas" class="activa">Cuentas</button>
    <button data-vista="personajes">Personajes</button>
    <button data-vista="reinos">Reinos</button>
  </div>
  <section class="panel panel-contenido">
    <div class="panel-info">
      <span id="total"></span>
      <span><span class="punto"></span>Actualizado: <span id="hora">—</span></span>
    </div>
    <div class="tabla-caja"><table class="tabla" id="tabla"></table></div>
  </section>
</main>

<script>
// Columnas: [clave en la vista, nombre en español, columna original en inglés]
const COLUMNAS = {
  cuentas: [
    ['id','ID','id'], ['usuario','Usuario','username'], ['correo','Correo','email'],
    ['fecha_registro','Fecha de registro','joindate'], ['ultimo_ingreso','Último ingreso','last_login'],
    ['ultima_ip','Última IP','last_ip'], ['conectado','En línea','online'],
    ['personajes','Personajes','characters'],
    ['sal','Sal','salt'], ['verificador','Verificador','verifier']
  ],
  personajes: [
    ['nombre','Nombre','name'], ['cuenta','Cuenta','account'], ['nivel','Nivel','level'],
    ['raza','Raza','race'], ['clase','Clase','class'], ['genero','Género','gender'],
    ['faccion','Facción','race'], ['oro','Oro','money'], ['mapa','Mapa','map'],
    ['zona','Zona','zone'], ['hermandad','Hermandad','guild'], ['horas_jugadas','Horas jugadas','totaltime'],
    ['ultima_conexion','Última conexión','logout_time'], ['conectado','En línea','online']
  ],
  reinos: [
    ['id','ID','id'], ['nombre','Nombre','name'], ['direccion','Dirección','address'], ['puerto','Puerto','port']
  ]
};

let vistaActual = 'cuentas';

function celda(fila, clave) {
  const td = document.createElement('td');
  let valor = fila[clave];
  if (clave === 'oro') {
    valor = `${fila.oro} oro ${fila.plata} plata`;
  }
  if (valor === null || valor === '') valor = '—';
  if (clave === 'sal' || clave === 'verificador') td.className = 'mono';
  if (clave === 'conectado' && valor === 'Sí') td.className = 'si';
  if (clave === 'faccion') {
    const s = document.createElement('span');
    s.className = 'insignia ' + (valor === 'Alianza' ? 'i-alianza' : valor === 'Horda' ? 'i-horda' : '');
    s.textContent = valor;
    td.append(s);
    return td;
  }
  td.textContent = valor;   // textContent: nunca se interpreta como HTML
  return td;
}

function dibujar(vista, datos) {
  const tabla = document.getElementById('tabla');
  tabla.replaceChildren();
  const thead = tabla.createTHead().insertRow();
  for (const [, nombre, original] of COLUMNAS[vista]) {
    const th = document.createElement('th');
    th.textContent = nombre;
    th.title = 'Columna original: ' + original;
    thead.appendChild(th);
  }
  const tbody = tabla.createTBody();
  for (const fila of datos.filas) {
    const tr = tbody.insertRow();
    for (const [clave] of COLUMNAS[vista]) tr.appendChild(celda(fila, clave));
  }
  document.getElementById('total').textContent = `Total de filas: ${datos.total}`;
  document.getElementById('hora').textContent = new Date().toLocaleTimeString('es');
}

async function cargar() {
  const vista = vistaActual;
  try {
    const r = await fetch('datos.php?vista=' + vista, { cache: 'no-store' });
    const datos = await r.json();
    if (vista !== vistaActual) return;          // el usuario cambió de pestaña mientras cargaba
    if (!r.ok) throw new Error(datos.error || 'Error');
    dibujar(vista, datos);
  } catch (e) {
    const total = document.getElementById('total');
    total.replaceChildren();
    const span = document.createElement('span');
    span.className = 'error';
    span.textContent = 'Error: ' + e.message;
    total.appendChild(span);
  }
}

function cambiar(vista) {
  vistaActual = vista;
  document.querySelectorAll('.panel-pestanas button').forEach(b => b.classList.toggle('activa', b.dataset.vista === vista));
  document.getElementById('tabla').replaceChildren();
  cargar();
}

document.querySelectorAll('.panel-pestanas button').forEach(b => b.addEventListener('click', () => cambiar(b.dataset.vista)));
cambiar('cuentas');
setInterval(cargar, 5000);
</script>
</body>
</html>
