USE sistema_golosinas;
-- 1) Productos por paquete dañados por el error de edición (unidades_por_paquete=1)
SELECT id, nombre, unidades_por_paquete, precio_compra, precio_venta, precio_venta_unidad
FROM productos WHERE presentacion='Paquete' AND unidades_por_paquete=1;
-- Corrige cada uno desde Productos > Editar (unidades por paquete y precio por unidad suelta).

-- 2) Líneas de venta con costo 0 (ganancia inflada) o costo >= precio (ganancia nula o negativa)
SELECT d.venta_id, d.nombre_producto, d.tipo_venta, d.cantidad, d.precio_venta, d.precio_compra
FROM detalle_venta d JOIN ventas v ON v.id=d.venta_id
WHERE v.estado='activa' AND (d.precio_compra=0 OR d.precio_compra>=d.precio_venta);

-- 3) Ventas cuyo costo_total no coincide con la suma de su detalle (tolerancia 0.05)
SELECT v.id, v.costo_total, ROUND(SUM(d.cantidad*d.precio_compra),2) costo_detalle
FROM ventas v JOIN detalle_venta d ON d.venta_id=v.id GROUP BY v.id
HAVING ABS(v.costo_total - costo_detalle) > 0.05;
