<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$warehouse_id = isset($_GET['warehouse_id']) ? (int)$_GET['warehouse_id'] : 0;
if ($product_id <= 0 || $warehouse_id <= 0) { echo 'Parámetros inválidos'; exit; }

$pR = $conn->prepare('SELECT id,name FROM products WHERE id = ?'); $pR->bind_param('i',$product_id); $pR->execute(); $product = $pR->get_result()->fetch_assoc(); $pR->close();
$wR = $conn->prepare('SELECT id,name FROM warehouses WHERE id = ?'); $wR->bind_param('i',$warehouse_id); $wR->execute(); $warehouse = $wR->get_result()->fetch_assoc(); $wR->close();
if (!$product || !$warehouse) { echo 'Producto o almacén no válidos'; exit; }

$availR = $conn->prepare('SELECT quantity FROM warehouse_stock WHERE warehouse_id = ? AND product_id = ?'); $availR->bind_param('ii',$warehouse_id,$product_id); $availR->execute(); $avail = $availR->get_result()->fetch_assoc(); $availR->close();
$available = $avail ? (int)$avail['quantity'] : 0;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = (int)($_POST['quantity'] ?? 0);
    if ($qty <= 0) $errors[] = 'Cantidad inválida (kg) para vender.';
    if ($qty > $available) $errors[] = 'No hay suficiente stock en el almacén.';
    if (empty($errors)) {
        // registrar shipment
        $s = $conn->prepare('INSERT INTO shipments (product_id,warehouse_id,quantity) VALUES (?,?,?)');
        $s->bind_param('iii',$product_id,$warehouse_id,$qty); $s->execute(); $s->close();

        // decrementar warehouse_stock
        $d = $conn->prepare('UPDATE warehouse_stock SET quantity = quantity - ? WHERE warehouse_id = ? AND product_id = ?');
        $d->bind_param('iii',$qty,$warehouse_id,$product_id); $d->execute(); $d->close();

        header('Location: product.php?id=' . $product_id); exit;
    }
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Vender — <?=htmlspecialchars($product['name'])?></title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <div class="card">
    <h2>Vender producto: <?=htmlspecialchars($product['name'])?></h2>
    <div>Almacén: <strong><?=htmlspecialchars($warehouse['name'])?></strong></div>
    <div style="margin-top:6px">Disponibles (kg): <strong><?=$available?></strong></div>
    <?php if (!empty($errors)): foreach($errors as $e): ?><div style="color:#8b1d1d;background:#fff0f0;padding:8px;border-radius:6px;margin:8px 0"><?=htmlspecialchars($e)?></div><?php endforeach; endif; ?>
    <form method="post">
      <label>Cantidad a vender (kg — máx <?=$available?>)</label>
      <input type="number" name="quantity" min="1" max="<?=$available?>" step="0.01" required>
      <div style="text-align:right;margin-top:8px"><button>Vender</button></div>
    </form>
    <p style="margin-top:12px"><a href="product.php?id=<?=$product_id?>">Volver</a></p>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
