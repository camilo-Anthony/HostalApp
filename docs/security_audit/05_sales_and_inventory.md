# Auditoría de Seguridad Arquitectónica: Módulo de Tienda e Inventario (Ventas)

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Análisis de escenarios críticos, desincronización de stock y salvaguardas estructurales en POS.

## Escenario 1: Fantasmas de Caja Chica (Ventas Directas vs Cargos a Habitación)
**Descripción:** Un huésped escoge un agua mineral de S/ 5 y dice "cárgalo a mi habitación". En un sistema contable ingenuo, la venta registraría S/ 5 de ingresos en la Caja de ese Turno. Pero en realidad, la recepcionista no tiene ese billete de S/ 5 en su mano, lo que le generaría un "Faltante" ciego al cerrar turno.
**Solución Arquitectónica Implementada:**
* Separación de Base Devengada vs Efectivo Real: En `SaleService@processSale`, el código detecta agresivamente el `type`. Si la venta es `room_charge` (Cargo a Habitación), la base de datos se limita a sumar esa deuda matemática al Balance del Huésped, pero **jamás inyecta un recibo (CashMovement)** a la Caja Registradora de ese turno. Solo cuando el huésped hace su Check-out (que podría ser 3 días después en el turno de otra persona) y entrega el billete, ese el momento exacto en el que el registro financiero toca físicamente la caja abierta. Contabilidad inquebrantable.

## Escenario 2: Asalto Concurrente de Inventario ("Race Condition" de Venta Dual)
**Descripción:** Queda exactamente 1 botella de Coca-Cola. Dos recepcionistas en distintas computadoras intentan venderla exactamente a la misma vez. Al hacerlo sincrónicamente, el sistema podría bajar el stock a `-1`.
**Solución Arquitectónica Implementada:**
* Candado Fuerte de SQL (Pessimistic Lock): `SaleService` envuelve cada producto de la canasta en un estrangulamiento `Product::lockForUpdate()->findOrFail()`. Literalmente, pone a esperar al servidor del recepcionista "B" hasta que el "A" termine, haciendo imposible perforar el piso del inventario. El sistema disparará el rechazo "Stock Insuficiente" para el segundo, protegiendo las existencias bajo estrés transaccional.

## Escenario 3: La Inflación Perversa del Suministro
**Descripción:** Una cajera le cobra al cuarto 3 bebidas a S/ 5 cada una. Esa madrugada, el administrador actualiza el catalogo y pone las bebidas a S/ 8. Al hacer Check-out, el sistema asume que el huésped debe 3x8 = S/ 24, cobrando un exceso abusivo por consumos pasados.
**Solución Arquitectónica Implementada:**
* Snapshot de Valor Unitario: El modelo `SaleItem` congela permanentemente el nombre real (`product_name_snapshot`) y sobre todo el valor histórico (`unit_price`). La deuda se calculará a base del precio con el que se le entregó el ítem esa noche. La inflación de catálogos carece de retroactividad lógica gracias a esto.

## Escenario 4: Negligencia Operativa y Quiebre de Suministro
**Descripción:** Nadie revisa la despensa. Los insumos de alto movimiento se acaban en la madrugada y el hostal pierde fuerza de venta y confort porque no es advertido.
**Solución Arquitectónica Implementada:**
* Creador Autónomo de Alertas Lógicas: Cada vez que una venta descuenta un ítem, si detecta límite crítico (<= 5), en lugar de callar lanza una `App\Models\Alert`. Esta alerta se acopla dinámicamente y se propaga en el dashboard de los Administradores (Severidad: `warning` o `critical`), forzando una atención visual pre-desabastecimiento.
