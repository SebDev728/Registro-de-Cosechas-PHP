<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = $conn->prepare('SELECT id,name,created_at FROM products WHERE id = ?');
$res->bind_param('i', $product_id);
$res->execute();
$product = $res->get_result()->fetch_assoc();
$res->close();
if (!$product) {
    echo "Producto no encontrado"; exit;
}

// Totales disponibles (sum of warehouse_stock for product)
$totR = $conn->prepare('SELECT SUM(quantity) as total_available FROM warehouse_stock WHERE product_id = ?');
$totR->bind_param('i', $product_id);
$totR->execute();
$total = $totR->get_result()->fetch_assoc()['total_available'] ?? 0;
$totR->close();

// Warehouses listing with available for this product
$wR = $conn->prepare('SELECT w.id,w.name,IFNULL(ws.quantity,0) as available FROM warehouses w LEFT JOIN warehouse_stock ws ON ws.warehouse_id = w.id AND ws.product_id = ? ORDER BY w.name');
$wR->bind_param('i', $product_id);
$wR->execute();
$warehouses = $wR->get_result()->fetch_all(MYSQLI_ASSOC);
$wR->close();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Producto — <?=htmlspecialchars($product['name'])?></title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <?php require_once __DIR__ . '/inc/header.php'; ?>
    <div class="card">
      <h2><?=htmlspecialchars($product['name'])?></h2>
      <div>Disponibles para vender (kg, total): <strong><?= (int)$total ?></strong></div>
      <div style="margin-top:12px" class="grid">
        <a class="btn" href="registrar_cultivo.php?product_id=<?=$product_id?>">Registrar cultivos</a>
        <a class="btn" href="cultivos_pendientes.php?product_id=<?=$product_id?>">Cultivos pendientes</a>
        <a class="btn" href="registrar_cosecha.php?product_id=<?=$product_id?>">Registrar cosechas</a>
      </div>
    </div>

    <div style="margin-top:14px" class="card">
      <h3>Almacenes</h3>
          <?php foreach($warehouses as $w): ?>
            <div class="list-row">
              <div>
                <strong><?=htmlspecialchars($w['name'])?></strong>
                <div class="meta">Almacén</div>
              </div>
              <div class="actions">
                <div class="meta">Disponibles (kg): <strong><?= (int)$w['available'] ?></strong></div>
                <?php if ($w['available']>0): ?>
                  <a class="btn" href="vender.php?product_id=<?=$product_id?>&warehouse_id=<?=$w['id']?>">Vender</a>
                <?php endif; ?>
                <a class="btn alt" href="warehouse_view.php?warehouse_id=<?=$w['id']?>">Historial</a>
              </div>
            </div>
          <?php endforeach; ?>
    </div>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
