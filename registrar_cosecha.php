<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$cultivo_id = isset($_GET['cultivo_id']) ? (int)$_GET['cultivo_id'] : null;
if ($product_id <= 0) { echo 'Producto no especificado'; exit; }

$pR = $conn->prepare('SELECT id,name FROM products WHERE id = ?');
$pR->bind_param('i', $product_id); $pR->execute(); $product = $pR->get_result()->fetch_assoc(); $pR->close();
if (!$product) { echo 'Producto no encontrado'; exit; }

// Obtener cultivos del producto
$cultivos = [];
$cR = $conn->prepare('SELECT id,quantity,created_at FROM cultivations WHERE product_id = ? ORDER BY created_at DESC');
$cR->bind_param('i', $product_id); $cR->execute(); $cultivos = $cR->get_result()->fetch_all(MYSQLI_ASSOC); $cR->close();

// almacenes
$warehouses = [];
$wR = $conn->query('SELECT id,name FROM warehouses ORDER BY name'); if ($wR) while($w = $wR->fetch_assoc()) $warehouses[] = $w;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cult = (int)($_POST['cultivation_id'] ?? 0);
    $good = (int)($_POST['good_qty'] ?? 0);
    $bad = (int)($_POST['bad_qty'] ?? 0);
    $warehouse_id = (int)($_POST['warehouse_id'] ?? 0);
    if ($cult <= 0) $errors[] = 'Selecciona un cultivo.';
    if ($warehouse_id <= 0) $errors[] = 'Selecciona un almacén.';
    if ($good < 0 || $bad < 0) $errors[] = 'Cantidades inválidas (kg).';
    if ($good + $bad <= 0) $errors[] = 'Debes registrar al menos una unidad (buena o mala).';

    if (empty($errors)) {
        // Insert harvest
        $stmt = $conn->prepare('INSERT INTO harvests (cultivation_id,product_id,good_qty,bad_qty) VALUES (?,?,?,?)');
        $stmt->bind_param('iiii', $cult, $product_id, $good, $bad);
        $stmt->execute();
        $harvest_id = $conn->insert_id;
        $stmt->close();

        // If good qty >0, add to harvest_stock and warehouse_stock
        if ($good > 0) {
          // Some DB versions may have a product_id column on harvest_stock; detect and adapt
          $hasProductCol = false;
          $colCheck = $conn->query("SHOW COLUMNS FROM harvest_stock LIKE 'product_id'");
          if ($colCheck && $colCheck->num_rows > 0) $hasProductCol = true;

          if ($hasProductCol) {
            $s = $conn->prepare('INSERT INTO harvest_stock (harvest_id,warehouse_id,product_id,quantity) VALUES (?,?,?,?)');
            $s->bind_param('iiii', $harvest_id, $warehouse_id, $product_id, $good);
          } else {
            $s = $conn->prepare('INSERT INTO harvest_stock (harvest_id,warehouse_id,quantity) VALUES (?,?,?)');
            $s->bind_param('iii', $harvest_id, $warehouse_id, $good);
          }
          $s->execute(); $s->close();

            // update warehouse_stock (insert or update)
            $up = $conn->prepare('INSERT INTO warehouse_stock (warehouse_id,product_id,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)');
            $up->bind_param('iii', $warehouse_id, $product_id, $good); $up->execute(); $up->close();
          }

          // After successfully registering the harvest, remove the pending cultivation
          $del = $conn->prepare('DELETE FROM cultivations WHERE id = ?');
          $del->bind_param('i', $cult);
          $del->execute();
          $del->close();

          header('Location: product.php?id=' . $product_id); exit;
        header('Location: product.php?id=' . $product_id); exit;
    }
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Registrar cosecha — <?=htmlspecialchars($product['name'])?></title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php require_once __DIR__ . '/inc/header.php'; ?>
  <div class="wrap">

    <div class="hero">
      <div>
        <h2>Registrar cosecha para: <?=htmlspecialchars($product['name'])?></h2>
        <div class="small">Registra buenas y malas en kilos (kg). Recuerda: la cosecha en peso suele ser mayor que las semillas sembradas.</div>
      </div>
      <div style="margin-left:auto">
        <a class="btn alt" href="product.php?id=<?=$product_id?>">Volver al producto</a>
      </div>
    </div>

    <div class="card">
      <?php if (!empty($errors)): ?>
        <div class="errors">
          <?php foreach($errors as $e): ?>
            <div class="err"><?=htmlspecialchars($e)?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="cols" style="align-items:flex-start">
        <div class="col">
          <label class="small">Cultivo origen</label>
          <select name="cultivation_id" required>
            <option value="">-- seleccionar --</option>
            <?php foreach($cultivos as $c): ?>
              <option value="<?=$c['id']?>" <?= $cultivo_id && $cultivo_id==$c['id'] ? 'selected' : ''?>>Semillas: <?= (int)$c['quantity'] ?> kg — <?=htmlspecialchars($c['created_at'])?></option>
            <?php endforeach; ?>
          </select>

          <label class="small" style="margin-top:12px">Almacén destino (las buenas se almacenan aquí)</label>
          <select name="warehouse_id" required>
            <option value="">-- seleccionar --</option>
            <?php foreach($warehouses as $w): ?><option value="<?=$w['id']?>"><?=htmlspecialchars($w['name'])?></option><?php endforeach; ?>
          </select>
        </div>

        <div class="col">
          <div class="form-row">
            <div style="flex:1">
              <label class="small">Cantidad buena (kg)</label>
              <input type="number" name="good_qty" min="0" step="0.01" value="0" required>
            </div>
            <div style="width:18px"></div>
            <div style="flex:1">
              <label class="small">Cantidad mala (kg)</label>
              <input type="number" name="bad_qty" min="0" step="0.01" value="0" required>
            </div>
          </div>

          <div style="margin-top:14px;text-align:right" class="actions">
            <a class="btn ghost" href="product.php?id=<?=$product_id?>">Cancelar</a>
            <button class="btn" type="submit">Registrar cosecha</button>
          </div>
        </div>
      </form>
      <div class="footnote">Si no encuentras el cultivo en la lista, crea uno desde la página del producto (registra las semillas en kg).</div>
    </div>

    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
