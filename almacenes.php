<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['warehouse_name'] ?? '');
    if ($name === '') $errors[] = 'El nombre del almacén es obligatorio.';
    if (empty($errors)) {
        $stmt = $conn->prepare('INSERT INTO warehouses (name) VALUES (?)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $stmt->close();
        header('Location: almacenes.php'); exit;
    }
}

$warehouses = [];
$r = $conn->query('SELECT id,name,created_at FROM warehouses ORDER BY created_at DESC');
if ($r) while ($w = $r->fetch_assoc()) $warehouses[] = $w;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Almacenes</title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h2>Crear almacén</h2>
      <?php if (!empty($errors)): foreach($errors as $e): ?><div style="color:#8b1d1d;background:#fff0f0;padding:8px;border-radius:6px;margin-bottom:8px"><?=htmlspecialchars($e)?></div><?php endforeach; endif; ?>
      <form method="post">
        <input type="text" name="warehouse_name" placeholder="Nombre del almacén" required maxlength="255">
        <div style="text-align:right;margin-top:8px"><button>Crear</button></div>
      </form>
    </div>

    <h3 style="margin-top:18px">Almacenes</h3>
    <?php if (empty($warehouses)): ?>
      <div class="card">No hay almacenes.</div>
    <?php else: ?>
      <div class="grid">
        <?php foreach($warehouses as $w): ?>
          <div class="card">
            <strong><?=htmlspecialchars($w['name'])?></strong>
            <div style="font-size:13px;color:#6b7280;margin-top:6px">Creado: <?=htmlspecialchars($w['created_at'])?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p style="margin-top:18px"><a href="index.php">Volver</a></p>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
