# **Tienda Interna — Definición completa**

La tienda interna permite registrar la venta de productos o servicios adicionales dentro del hostal, como bebidas, snacks, artículos de higiene o servicios extra. Este módulo no forma parte directa de la estadía, pero puede integrarse con ella para centralizar el consumo del huésped.

El sistema debe manejar un catálogo de productos donde cada ítem tiene un nombre, precio, stock opcional y categoría. No es necesario hacerlo complejo al inicio, pero sí lo suficiente para identificar claramente qué se está vendiendo.

Cuando se realiza una venta, el sistema registra una transacción independiente que incluye el producto, cantidad, precio unitario, total y método de pago. Esta venta puede realizarse de dos formas: como venta directa al público o asociada a una estadía activa.

Cuando la venta se asocia a una estadía, el sistema puede manejarlo de dos maneras según lo que definas como negocio. La primera es registrar el pago inmediato, funcionando como una venta independiente. La segunda, más potente, es cargar el consumo a la cuenta del huésped, permitiendo que se pague al final junto con la estadía. Este segundo enfoque integra la tienda con el flujo principal del sistema y mejora la experiencia del cliente.

En caso de manejar consumos acumulados, estos deben reflejarse en el comprobante final del huésped, sumándose al total de la estadía. Esto implica que el sistema debe poder distinguir entre pagos realizados y consumos pendientes.

El módulo también puede manejar control de stock de forma básica. Cada venta descuenta automáticamente la cantidad disponible del producto. Si el stock llega a cero, el producto puede marcarse como no disponible. Este control puede ser opcional si se quiere mantener el sistema más simple en una primera versión.

A nivel financiero, las ventas de tienda también representan ingresos, por lo que deben integrarse con el módulo de pagos. Cada venta puede generar un pago inmediato o registrarse como parte de un pago posterior si está asociada a una estadía.

El sistema debe permitir consultar reportes de ventas, como productos más vendidos, ingresos por tienda en un periodo o ventas por método de pago. Esto ayuda a entender qué productos generan mayor rentabilidad.

Este módulo amplía el alcance del sistema, pasando de solo gestionar habitaciones a también manejar consumos adicionales, lo que refleja mejor la operación real de un hostal.

