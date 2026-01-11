<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$warehouse_id = isset($_GET['warehouse_id']) ? (int)$_GET['warehouse_id'] : 0;
if ($warehouse_id <= 0) { echo 'Almacén no especificado'; exit; }

$wR = $conn->prepare('SELECT id,name FROM warehouses WHERE id = ?'); $wR->bind_param('i',$warehouse_id); $wR->execute(); $warehouse = $wR->get_result()->fetch_assoc(); $wR->close();
if (!$warehouse) { echo 'Almacén no encontrado'; exit; }

// List shipments (ventas) for this warehouse
$sR = $conn->prepare('SELECT s.id,s.product_id,s.quantity,s.created_at,p.name as product_name FROM shipments s JOIN products p ON p.id = s.product_id WHERE s.warehouse_id = ? ORDER BY s.created_at DESC');
$sR->bind_param('i',$warehouse_id); $sR->execute(); $shipments = $sR->get_result()->fetch_all(MYSQLI_ASSOC); $sR->close();

// Totales por producto
$totR = $conn->prepare('SELECT p.id,p.name,COALESCE(SUM(s.quantity),0) as total_sold FROM products p LEFT JOIN shipments s ON s.product_id = p.id AND s.warehouse_id = ? GROUP BY p.id,p.name HAVING total_sold>0');
$totR->bind_param('i',$warehouse_id); $totR->execute(); $totals = $totR->get_result()->fetch_all(MYSQLI_ASSOC); $totR->close();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Historial — <?=htmlspecialchars($warehouse['name'])?></title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <div class="hero">
      <div>
        <h2>Historial — <?=htmlspecialchars($warehouse['name'])?></h2>
        <div class="meta">Ventas y movimiento por almacén</div>
      </div>
      <div style="margin-left:auto" class="actions">
        <a class="btn" href="index.php">Volver</a>
      </div>
    </div>

    <div style="margin-top:6px" class="card">
      <h3>Ventas (recientes)</h3>
      <?php if (empty($shipments)): ?>
        <div class="card">No hay ventas registradas para este almacén.</div>
      <?php else: ?>
        <table class="table">
          <thead><tr><th>Fecha</th><th>Producto</th><th>Cantidad (kg)</th></tr></thead>
          <tbody>
            <?php foreach($shipments as $sh): ?>
              <tr>
                <td><?=htmlspecialchars($sh['created_at'])?></td>
                <td><?=htmlspecialchars($sh['product_name'])?></td>
                <td><?= (int)$sh['quantity'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div style="margin-top:14px" class="card">
      <h3>Totales vendidos (por producto)</h3>
      <?php if (empty($totals)): ?><div class="card">No hay ventas.</div>
      <?php else: ?>
        <table class="table">
          <thead><tr><th>Producto</th><th>Total vendido</th></tr></thead>
          <tbody>
            <?php foreach($totals as $t): ?>
              <tr>
                <td><?=htmlspecialchars($t['name'])?></td>
                <td><?= (int)$t['total_sold'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
