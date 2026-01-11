<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if ($product_id <= 0) { echo 'Producto no especificado'; exit; }

$pR = $conn->prepare('SELECT id,name FROM products WHERE id = ?');
$pR->bind_param('i', $product_id); $pR->execute(); $product = $pR->get_result()->fetch_assoc(); $pR->close();
if (!$product) { echo 'Producto no encontrado'; exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = (int)($_POST['quantity'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    if ($qty <= 0) $errors[] = 'La cantidad (kg) debe ser mayor que 0.';
    if (empty($errors)) {
        $stmt = $conn->prepare('INSERT INTO cultivations (product_id,quantity,notes) VALUES (?,?,?)');
        $stmt->bind_param('iis', $product_id, $qty, $notes);
        $stmt->execute(); $stmt->close();
        header('Location: cultivos_pendientes.php?product_id=' . $product_id); exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Registrar cultivo (kg semillas)</title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <div class="card">
    <h2>Registrar cultivo para: <?=htmlspecialchars($product['name'])?></h2>
    <div class="small">Las cantidades de cultivo se registran en kilos de semillas (kg).</div>
    <?php if (!empty($errors)): foreach($errors as $e): ?><div style="color:#8b1d1d;background:#fff0f0;padding:8px;border-radius:6px;margin-bottom:8px"><?=htmlspecialchars($e)?></div><?php endforeach; endif; ?>
    <form method="post">
      <label>Cantidad de semillas (kg):</label>
      <input type="number" name="quantity" min="1" step="0.01" required>
      <label>Notas (opcional):</label>
      <textarea name="notes" rows="3"></textarea>
      <div style="text-align:right;margin-top:8px"><button>Registrar</button></div>
    </form>
    <p style="margin-top:12px"><a href="product.php?id=<?=$product_id?>">Volver al producto</a></p>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
