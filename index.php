<?php
// index.php - crear productos (solo nombre) y almacenes
require_once __DIR__ . '/db.php';
$conn = $mysqli;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_product'])) {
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

    if (isset($_POST['create_warehouse'])) {
        $wname = trim($_POST['warehouse_name'] ?? '');
        if ($wname === '') $errors[] = 'El nombre del almacén es obligatorio.';
        if (empty($errors)) {
            $stmt = $conn->prepare('INSERT INTO warehouses (name) VALUES (?)');
            $stmt->bind_param('s', $wname);
            $stmt->execute();
            $stmt->close();
            header('Location: index.php'); exit;
        }
    }
}

$products = [];
$pR = $conn->query("SELECT id,name,created_at FROM products ORDER BY created_at DESC");
if ($pR) while ($r = $pR->fetch_assoc()) $products[] = $r;

$warehouses = [];
$wR = $conn->query("SELECT id,name,created_at FROM warehouses ORDER BY created_at DESC");
if ($wR) while ($w = $wR->fetch_assoc()) $warehouses[] = $w;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Gestor de Cosechas — Inicio</title>
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;700&family=Poppins:wght@300;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <style>
    :root{--bg:#f6fbf9;--card:#fff;--accent:#06b6d4;--accent2:#0ea5a0;--muted:#6b7280}
    *{box-sizing:border-box}
    body{font-family:Poppins,Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#eefaf8,#ffffff);margin:0;color:#07303a}
    .wrap{max-width:1000px;margin:28px auto;padding:18px}
    header{display:flex;align-items:center;justify-content:space-between;padding:18px;border-radius:12px;background:linear-gradient(90deg,var(--accent2),var(--accent));color:#fff;box-shadow:0 10px 30px rgba(4,10,20,0.06)}
    header h1{font-family:'Baloo 2';margin:0}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px;margin-top:22px}
    .card{background:var(--card);padding:16px;border-radius:14px;box-shadow:0 12px 28px rgba(6,22,28,0.06)}
    .card h3{margin:0 0 8px;font-size:18px}
    a.product-link{color:inherit;text-decoration:none}
    a.product-link:hover{text-decoration:underline}
    form{display:flex;gap:12px;align-items:center}
    input[type=text]{flex:1;padding:10px;border-radius:10px;border:1px solid #e6eef0}
    .btn{background:var(--accent);color:#fff;padding:10px 14px;border-radius:10px;text-decoration:none;border:none;font-weight:700}
    .muted{color:var(--muted)}
    .small{font-size:13px;color:var(--muted)}
    .cols{display:flex;gap:18px;flex-wrap:wrap}
    .col{flex:1;min-width:280px}
    .errors{margin:10px 0}
    .err{background:#fff0f0;color:#8b1d1d;padding:8px;border-radius:8px}
    @media(max-width:720px){.cols{flex-direction:column}}
  </style>
</head>
<body>
  <div class="wrap">
    <?php require_once __DIR__ . '/inc/header.php'; ?>

    <?php if (!empty($errors)): ?>
      <div class="errors"><?php foreach($errors as $e): ?><div class="err"><?=htmlspecialchars($e)?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <section style="margin-top:18px" class="cols">
      <div class="col card">
        <h3>Crear producto</h3>
        <p class="muted">Solo nombre</p>
        <form method="post">
          <input type="text" name="product_name" placeholder="Nombre del producto" required maxlength="255">
          <button class="btn" name="create_product">Crear</button>
        </form>
      </div>

      <div class="col card">
        <h3>Crear almacén</h3>
        <p class="muted">Nombre del almacén</p>
        <form method="post">
          <input type="text" name="warehouse_name" placeholder="Nombre del almacén" required maxlength="255">
          <button class="btn" name="create_warehouse">Crear</button>
        </form>
      </div>
    </section>

    <section style="margin-top:22px">
      <h3>Productos</h3>
      <?php if (empty($products)): ?><div class="card small">No hay productos aún.</div>
      <?php else: ?>
        <div class="grid products-grid">
          <?php foreach($products as $p): ?>
            <article class="card">
              <h3><a class="product-link" href="product.php?id=<?= (int)$p['id'] ?>"><?=htmlspecialchars($p['name'])?></a></h3>
              <div class="small">Creado: <?=htmlspecialchars($p['created_at'])?></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section style="margin-top:22px">
      <h3>Almacenes</h3>
      <?php if (empty($warehouses)): ?><div class="card small">No hay almacenes.</div>
      <?php else: ?>
        <div class="grid">
          <?php foreach($warehouses as $w): ?>
            <article class="card">
              <h3><?=htmlspecialchars($w['name'])?></h3>
              <div class="small">Creado: <?=htmlspecialchars($w['created_at'])?></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </div>
</body>
</html>
