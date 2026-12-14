USE sistema_golosinas;
-- Ejecutar UNA sola vez si ya tenías la base de datos creada.
-- El usuario admin existente conserva el rol admin.
ALTER TABLE usuarios ADD COLUMN rol ENUM('admin','vendedor') NOT NULL DEFAULT 'admin';
ALTER TABLE ventas
  ADD COLUMN subtotal DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER fecha,
  ADD COLUMN descuento DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal,
  ADD COLUMN tipo_pago ENUM('contado','fiado') NOT NULL DEFAULT 'contado' AFTER descuento;
UPDATE ventas SET subtotal = total WHERE subtotal = 0;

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
