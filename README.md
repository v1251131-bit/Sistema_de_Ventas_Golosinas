# Sistema_de_Ventas_Golosinas
**Proyecto académico**

| | |
|---|---|
| Institución | Instituto de Educación Superior Tecnológico Público Santa Lucía |
| Programa de estudios | Arquitectura de Plataformas y Servicios de Tecnologías de la Información |
| Semestre | IV |
| Curso | Análisis y Diseño de Sistemas |
| Docente | Rene Choqquetinco Mamani |
| Estudiante | Victor Jampier Aliaga Cabana |

## Objetivo

Diseñar e implementar un sistema web para gestionar el inventario, las ventas y los resultados económicos de una tienda de golosinas.

Sistema web de gestión y punto de venta para una tienda de golosinas, hecho con **PHP (PDO)**, **MySQL**, HTML, CSS y JavaScript. Pensado para ejecutarse en **XAMPP**.

## Funciones

- **Panel principal** con tarjetas de resumen del día: ingresos, ventas, egresos, ganancia (día y semana de lunes a viernes), caja del día y fiados por cobrar.
- **Productos e inventario:** 6 categorías, presentación por paquete o por unidad, stock separado de paquetes y unidades, reposición de stock, apertura de paquetes, edición de precios, eliminación con confirmación y alerta de stock mínimo.
- **Nueva venta:** búsqueda en tiempo real y filtro por categoría, venta por paquete o por unidad suelta, validación estricta de stock, descuento (en S/ o en %) y pago al contado o **fiado**.
- **Costos históricos congelados:** cada venta guarda el precio de venta y de compra vigentes en ese momento; cambiar precios después no altera la ganancia ya registrada.
- **Historial de ventas:** las ventas no se borran, se **anulan** (devuelven el stock y dejan de sumar en ingresos y ganancias).
- **Fiados:** lista de clientes con saldo, abonos parciales o totales.
- **Otros gastos:** gastos operativos (bolsas, luz, pasajes…) que se restan de la ganancia.
- **Reportes de ganancia** por día y por semana (lunes a viernes), guardados en la base de datos.
- **Usuarios y roles:** administrador y vendedor, creación de usuarios, restablecer contraseña y cambio de contraseña propia.
- **Reiniciar datos:** botón con confirmación que vacía productos, ventas, fiados, compras, gastos y reportes (conserva usuarios y categorías).

## Roles

| | Administrador | Vendedor |
|---|---|---|
| Nueva venta | Sí | Sí |
| Historial de ventas | Ver y anular | Solo ver |
| Fiados (abonos) | Sí | Sí |
| Productos, gastos, reportes | Sí | No |
| Usuarios y reiniciar datos | Sí | No |
| Cambiar su contraseña | Sí | Sí |

## Requisitos

- XAMPP (Apache, PHP 8 o superior y MySQL/MariaDB) o un hosting con PHP y MySQL.
- Conexión a internet en el navegador: las fuentes, los íconos, SweetAlert2 y Chart.js se cargan desde CDN.

## Instalación

1. Copia la carpeta del proyecto a `htdocs/sistema_golosinas`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre phpMyAdmin e importa `sql/sistema_golosinas.sql` (crea la base `sistema_golosinas`).
4. Si tu MySQL tiene otra contraseña o usuario, ajústalos en `config/conexion.php`.
5. Entra a `http://localhost/sistema_golosinas/login.php`.

**Acceso inicial:** usuario `admin`, contraseña `admin123` (se crea automáticamente la primera vez). **Cámbiala desde "Mi cuenta" antes de usar el sistema con datos reales.**

### Si ya tenías una versión anterior

Importa **una sola vez** `sql/actualizacion_v2.sql`. Agrega roles, descuentos y fiados sin borrar tus datos.

## Cómo se calcula

- **Ingresos / Ventas del día:** suma de las ventas activas (con descuento aplicado). Las anuladas no cuentan.
- **Egresos:** compras de mercadería (stock inicial y reposiciones) más otros gastos.
- **Ganancia = ventas − costo de lo vendido − otros gastos.** La reposición de mercadería no se vuelve a restar: ya figura en Egresos y su costo se descuenta al vender.
- **Caja del día:** dinero realmente cobrado (ventas al contado más abonos de fiados) menos egresos. Los fiados no suman hasta que se cobran.
- **Semana:** de lunes a viernes. Las ventas de sábado y domingo cuentan en la ganancia del día, pero no en la semanal.
- **Venta por unidad de un paquete:** su costo es el precio de compra del paquete dividido entre las unidades por paquete.

## Uso desde el celular

Con la PC y el celular en la misma red Wi-Fi, abre `http://IP_DE_TU_PC/sistema_golosinas/login.php` en el navegador del celular (busca la IP con `ipconfig`). Si no carga, permite Apache en el firewall de Windows. Úsalo solo en redes de confianza.

## Estructura

```
sistema_golosinas/
├── config/conexion.php      Conexión PDO, sesión y funciones de cálculo
├── includes/                Encabezado con menú lateral y pie
├── assets/                  Estilos (css) y scripts (js)
├── sql/                     Base de datos, actualización y consultas de revisión
├── login.php, logout.php    Acceso
├── index.php                Panel principal
├── nueva_venta.php          Punto de venta
├── productos.php            Inventario
├── historial.php            Historial y anulación de ventas
├── fiados.php               Cuentas por cobrar
├── gastos.php               Otros gastos
├── reportes.php             Reportes de ganancia
├── usuarios.php, perfil.php Usuarios y contraseña
└── reiniciar.php            Borrado de datos
```

## Revisión de datos

`sql/revision_ganancias.sql` contiene consultas para detectar productos o ventas con costos inconsistentes.

## Limitaciones

- Sin datos de cliente con DNI/RUC, IGV, comprobante imprimible ni integración con pasarelas de pago.
- Reportes sin rango de fechas libre ni exportación a PDF o Excel.
- No hay forma de restar o fijar stock manualmente: solo se agrega por reposición.
- El botón de reiniciar borra los datos de forma definitiva.
- Fue desarrollado sin pruebas automáticas; conviene probarlo con datos de ejemplo antes de usarlo en el negocio.

## Seguridad

- Contraseñas guardadas con `password_hash`.
- Consultas con PDO y parámetros preparados.
- Para uso fuera de tu red local, cambia la contraseña de MySQL, no dejes `root` sin clave y sirve el sistema por HTTPS.

## Licencia

Por definir. Si lo publicas, añade un archivo `LICENSE` (por ejemplo MIT).
