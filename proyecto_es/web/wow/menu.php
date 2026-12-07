<?php
// menu.php: barra superior común. Antes de incluirlo, define $paginaActual:
// 'registro', 'npc' o 'panel'. registro.html (estático) lleva una copia de este mismo HTML.
$paginaActual = $paginaActual ?? '';
$activa = function (string $p) use ($paginaActual): string {
    return $p === $paginaActual ? ' class="activa" aria-current="page"' : '';
};
?>
<header class="barra">
  <a class="marca" href="/wow/registro.html">
    <svg class="marca-sello" viewBox="0 0 40 40" aria-hidden="true">
      <path d="M20 2 L36 9 V20 C36 29 29 35 20 38 C11 35 4 29 4 20 V9 Z" fill="none" stroke="currentColor" stroke-width="2"/>
      <path d="M20 9 L23 17 L31 17 L24.5 22 L27 30 L20 25 L13 30 L15.5 22 L9 17 L17 17 Z" fill="currentColor"/>
    </svg>
    <span><strong>Servidor WoW 3.3.5a</strong><small>AzerothCore en Docker</small></span>
  </a>
  <nav class="pestanas-menu" aria-label="Secciones">
    <a href="/wow/registro.html"<?= $activa('registro') ?>>Registro</a>
    <a href="/wow/crear_npc.php"<?= $activa('npc') ?>>Crear NPC</a>
    <a href="/panel/"<?= $activa('panel') ?>>Panel en español</a>
    <a href="#" class="enlace-pma" target="_blank" rel="noopener">phpMyAdmin</a>
  </nav>
</header>
<script>
  // phpMyAdmin está en otro servidor (puerto 8080) del mismo equipo: se arma con el nombre del equipo actual
  document.querySelectorAll('.enlace-pma').forEach(a => { a.href = location.protocol + '//' + location.hostname + ':8080/'; });
</script>
