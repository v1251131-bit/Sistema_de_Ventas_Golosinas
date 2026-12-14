CREATE DATABASE IF NOT EXISTS sistema_golosinas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_golosinas;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  rol ENUM('admin','vendedor') NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO categorias (id, nombre) VALUES
 (1,'Caramelos y Chupetines'),(2,'Gomitas y Marshmallows'),(3,'Chocolates'),
 (4,'Galletas y Wafers'),(5,'Snacks y Piqueos Salados'),(6,'Bebidas y Refrescos');

-- stock_paquetes y stock_unidades se llevan por separado para poder abrir paquetes.
-- precio_compra / precio_venta: por paquete si presentacion='Paquete', por unidad si 'Unidad'.
-- precio_venta_unidad: precio de una unidad suelta (igual a precio_venta en productos por unidad).
CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  categoria_id INT NOT NULL,
  presentacion ENUM('Paquete','Unidad') NOT NULL DEFAULT 'Unidad',
  unidades_por_paquete INT NOT NULL DEFAULT 1,
  precio_compra DECIMAL(10,2) NOT NULL DEFAULT 0,
  precio_venta DECIMAL(10,2) NOT NULL DEFAULT 0,
  precio_venta_unidad DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_paquetes INT NOT NULL DEFAULT 0,
  stock_unidades INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 5,
  creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATETIME NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  descuento DECIMAL(10,2) NOT NULL DEFAULT 0,
  tipo_pago ENUM('contado','fiado') NOT NULL DEFAULT 'contado',
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  costo_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  estado ENUM('activa','anulada') NOT NULL DEFAULT 'activa',
  fecha_anulacion DATETIME NULL,
  INDEX (fecha), INDEX (estado)
) ENGINE=InnoDB;

-- precio_venta y precio_compra quedan congelados al momento de la venta
CREATE TABLE IF NOT EXISTS detalle_venta (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NULL,
  nombre_producto VARCHAR(120) NOT NULL,
  tipo_venta ENUM('paquete','unidad') NOT NULL,
  cantidad INT NOT NULL,
  precio_venta DECIMAL(10,2) NOT NULL,
  precio_compra DECIMAL(10,4) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Reposiciones / inversión en mercadería (salida de caja)
CREATE TABLE IF NOT EXISTS compras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NULL,
  nombre_producto VARCHAR(120) NOT NULL,
  tipo ENUM('paquete','unidad') NOT NULL,
  cantidad INT NOT NULL,
  costo_unitario DECIMAL(10,4) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  motivo ENUM('inicial','reposicion') NOT NULL DEFAULT 'reposicion',
  fecha DATETIME NOT NULL,
  INDEX (fecha),
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Otros gastos operativos (bolsas, luz, pasajes...). Estos sí restan de la ganancia.
CREATE TABLE IF NOT EXISTS gastos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  descripcion VARCHAR(160) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  fecha DATETIME NOT NULL,
  INDEX (fecha)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reportes_ganancia (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('dia','semana') NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  ventas DECIMAL(10,2) NOT NULL DEFAULT 0,
  costos DECIMAL(10,2) NOT NULL DEFAULT 0,
  otros_gastos DECIMAL(10,2) NOT NULL DEFAULT 0,
  ganancia DECIMAL(10,2) NOT NULL DEFAULT 0,
  generado_en DATETIME NOT NULL,
  UNIQUE KEY uq_reporte (tipo, fecha_inicio)
) ENGINE=InnoDB;
-- El usuario admin / admin123 se crea automáticamente la primera vez que abras login.php

-- Ventas a crédito (fiados) y sus abonos
CREATE TABLE IF NOT EXISTS fiados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  cliente VARCHAR(100) NOT NULL,
  telefono VARCHAR(30) NULL,
  monto DECIMAL(10,2) NOT NULL,
  pagado DECIMAL(10,2) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','pagado','anulado') NOT NULL DEFAULT 'pendiente',
  fecha DATETIME NOT NULL,
  INDEX (estado),
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS abonos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fiado_id INT NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  fecha DATETIME NOT NULL,
  INDEX (fecha),
  FOREIGN KEY (fiado_id) REFERENCES fiados(id) ON DELETE CASCADE
) ENGINE=InnoDB;
