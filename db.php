<?php
// db.php - conexión y creación de esquema completo mínimo
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'rudier_db';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass);
if ($mysqli->connect_errno) {
    die('Error de conexión MySQL: ' . $mysqli->connect_error);
}

// Crear base de datos si no existe
$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$mysqli->select_db($dbName);

// Crear tabla products
$mysqli->query("CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Crear tabla warehouses
$mysqli->query("CREATE TABLE IF NOT EXISTS warehouses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Tabla cultivations (registra cantidad y fecha automática)
$mysqli->query("CREATE TABLE IF NOT EXISTS cultivations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Asegurar columnas existentes si la tabla fue creada antes (migraciones)
$mysqli->query("ALTER TABLE cultivations ADD COLUMN IF NOT EXISTS quantity INT NOT NULL DEFAULT 0");
$mysqli->query("ALTER TABLE cultivations ADD COLUMN IF NOT EXISTS notes TEXT");

// Tabla harvests
$mysqli->query("CREATE TABLE IF NOT EXISTS harvests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cultivation_id INT DEFAULT NULL,
  product_id INT NOT NULL,
  good_qty INT DEFAULT 0,
  bad_qty INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (cultivation_id) REFERENCES cultivations(id) ON DELETE SET NULL
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Si la tabla existía de una versión anterior, garantizar columnas necesarias
$mysqli->query("ALTER TABLE harvests ADD COLUMN IF NOT EXISTS cultivation_id INT DEFAULT NULL");
$mysqli->query("ALTER TABLE harvests ADD COLUMN IF NOT EXISTS product_id INT NOT NULL DEFAULT 0");
$mysqli->query("ALTER TABLE harvests ADD COLUMN IF NOT EXISTS good_qty INT DEFAULT 0");
$mysqli->query("ALTER TABLE harvests ADD COLUMN IF NOT EXISTS bad_qty INT DEFAULT 0");


// Tabla que guarda stock agregado por almacén y producto (resumen)
$mysqli->query("CREATE TABLE IF NOT EXISTS warehouse_stock (
  id INT AUTO_INCREMENT PRIMARY KEY,
  warehouse_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY (warehouse_id, product_id),
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Stock por cosecha (referencia a harvests y almacén)
$mysqli->query("CREATE TABLE IF NOT EXISTS harvest_stock (
  id INT AUTO_INCREMENT PRIMARY KEY,
  harvest_id INT NOT NULL,
  warehouse_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (harvest_id) REFERENCES harvests(id) ON DELETE CASCADE,
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Registros de ventas (shipments)
$mysqli->query("CREATE TABLE IF NOT EXISTS shipments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  warehouse_id INT NOT NULL,
  harvest_id INT DEFAULT NULL,
  quantity INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
  FOREIGN KEY (harvest_id) REFERENCES harvests(id) ON DELETE SET NULL
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Closeable via include, leave $mysqli available
return;
