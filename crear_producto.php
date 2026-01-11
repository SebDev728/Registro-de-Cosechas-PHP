<?php
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name'] ?? '');
    if ($name === '') $errors[] = 'El nombre del producto es obligatorio.';
    if (empty($errors)) {
        $stmt = $conn->prepare('INSERT INTO products (name) VALUES (?)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $stmt->close();
        header('Location: index.php'); exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Crear producto</title>
  <link rel="stylesheet" href="styles.css">
  <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body>
  <div class="wrap">
    <div class="card">
    <h2>Crear producto</h2>
    <?php if (!empty($errors)): foreach($errors as $e): ?><div style="color:#8b1d1d;background:#fff0f0;padding:8px;border-radius:6px;margin-bottom:8px"><?=htmlspecialchars($e)?></div><?php endforeach; endif; ?>
    <form method="post">
      <input type="text" name="product_name" placeholder="Nombre del producto" required maxlength="255">
      <div style="text-align:right;margin-top:8px"><button>Crear</button></div>
    </form>
    <p style="margin-top:12px"><a href="index.php">Volver</a></p>
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
