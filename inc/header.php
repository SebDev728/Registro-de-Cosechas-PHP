<?php
// Simple header include with logo and nav
?>
<header class="appbar">
  <div style="display:flex;align-items:center;gap:12px">
    <img src="assets/logo.svg" alt="Rudier" style="height:44px">
    <div>
      <h1 style="margin:0">Rudier</h1>
      <div class="lead">Gestor de cosechas</div>
    </div>
  </div>
  <nav style="display:flex;gap:10px;align-items:center">
    <a class="btn" href="index.php">Inicio</a>
    <a class="btn alt" href="crear_producto.php">Nuevo producto</a>
    <a class="btn" href="almacenes.php">Almacenes</a>
  </nav>
</header>
