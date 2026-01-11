<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if ($product_id <= 0) { echo 'Producto no especificado'; exit; }

$pR = $conn->prepare('SELECT id,name FROM products WHERE id = ?');
$pR->bind_param('i', $product_id); $pR->execute(); $product = $pR->get_result()->fetch_assoc(); $pR->close();
if (!$product) { echo 'Producto no encontrado'; exit; }

$rows = [];
$r = $conn->prepare('SELECT id,quantity,notes,created_at FROM cultivations WHERE product_id = ? ORDER BY created_at DESC');
$r->bind_param('i', $product_id); $r->execute(); $rows = $r->get_result()->fetch_all(MYSQLI_ASSOC); $r->close();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cultivos pendientes (kg semillas)</title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <h2>Cultivos registrados para <?=htmlspecialchars($product['name'])?> — (kg semillas)</h2>
    <?php if (empty($rows)): ?>
      <div class="card">No hay cultivos registrados.</div>
    <?php else: ?>
      <?php foreach($rows as $c): ?>
        <div class="card">
          <div><strong>Semillas (kg):</strong> <?= (int)$c['quantity'] ?> — <span style="color:#6b7280">Registrado: <?=htmlspecialchars($c['created_at'])?></span></div>
          <?php if (!empty($c['notes'])): ?><div style="margin-top:6px">Notas: <?=htmlspecialchars($c['notes'])?></div><?php endif; ?>
          <div style="margin-top:8px"><a class="btn" href="registrar_cosecha.php?product_id=<?=$product_id?>&cultivo_id=<?=$c['id']?>">Registrar cosecha desde este cultivo</a></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <p><a href="product.php?id=<?=$product_id?>">Volver al producto</a></p>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
