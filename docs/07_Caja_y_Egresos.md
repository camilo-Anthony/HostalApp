**Módulo de Egresos — Definición completa**

El módulo de egresos permite registrar y controlar todos los gastos del hostal, complementando el módulo de pagos para tener una visión real del flujo de dinero. Mientras los pagos representan ingresos, los egresos representan salidas de dinero necesarias para la operación diaria.

Este módulo no está ligado a huéspedes ni reservas, ya que los gastos pueden provenir de distintas fuentes como compras, servicios, mantenimiento o gastos operativos. Por ello, se maneja como un registro independiente dentro del sistema.

Cada egreso se registra como una transacción individual, manteniendo el mismo enfoque que los pagos: no se modifican ni eliminan directamente, sino que cualquier corrección se realiza mediante nuevos registros. Esto garantiza trazabilidad y control financiero.

Al registrar un egreso, se deben incluir datos como el monto, la descripción del gasto, la categoría, el método de pago y la fecha. La categoría permite organizar los egresos en tipos como mantenimiento, limpieza, servicios, compras o administración, facilitando el análisis posterior.

El sistema también puede permitir adjuntar o referenciar un comprobante externo, como una boleta o factura en papel, ya sea mediante una nota o un archivo, para respaldar el gasto. Esto es útil para auditoría y control interno.

A diferencia de los ingresos, los egresos no tienen estados complejos. Se registran directamente como ejecutados, ya que representan dinero que ya salió. Sin embargo, se puede contemplar en el futuro una distinción entre egresos pendientes y ejecutados si se desea manejar cuentas por pagar.

Este módulo permite generar reportes financieros clave, como el total de egresos por periodo, egresos por categoría o comparación entre ingresos y gastos. Esto permite calcular utilidades reales y entender la rentabilidad del negocio.

El objetivo principal es que el sistema no solo muestre cuánto dinero entra, sino también cuánto dinero sale, permitiendo una gestión financiera completa y realista del hostal.

# **Caja diaria — Definición completa**

La caja diaria es el módulo encargado de controlar el dinero real que se maneja durante un periodo operativo, normalmente un turno o un día. Su función no es registrar ingresos o egresos, ya que eso lo hacen otros módulos, sino validar que el dinero registrado en el sistema coincida con el dinero físico o real disponible.

Este módulo funciona como una capa de control sobre los movimientos financieros. Todos los pagos y egresos ocurren de forma independiente, pero cuando existe una caja abierta, esos movimientos se agrupan dentro de ese periodo, permitiendo tener una visión clara de cuánto dinero debería haber en caja.

El funcionamiento se basa en tres momentos clave: apertura, operación y cierre. Al iniciar el turno, un usuario abre la caja registrando un monto inicial, que representa el dinero disponible al comenzar. A partir de ese momento, la caja queda activa y todos los movimientos de dinero que ocurran durante ese periodo se asocian automáticamente a ella.

Durante la operación, el sistema acumula los ingresos provenientes de pagos de huéspedes, reservas o ventas de tienda, y también los egresos registrados. Cada uno de estos movimientos mantiene su propio registro y su autor (usuario que lo realizó), pero además queda vinculado a la caja activa.

El sistema calcula constantemente un monto esperado, que representa cuánto dinero debería haber en caja según los registros. Este cálculo se obtiene sumando el monto inicial más todos los ingresos y restando todos los egresos registrados durante el periodo.

Al finalizar el turno, se realiza el cierre de caja. En este momento, el usuario responsable cuenta el dinero real disponible e ingresa ese monto en el sistema. El sistema compara el monto esperado con el monto real y determina si existe una diferencia. Esta diferencia puede ser un faltante o un sobrante, y queda registrada como parte del cierre.

La caja no pertenece a un usuario en términos de propiedad de los movimientos, sino que tiene un usuario responsable que la abre y generalmente la cierra. Durante el periodo activo, múltiples usuarios pueden operar el sistema y registrar movimientos, pero todos quedan asociados a la misma caja.

El sistema debe permitir una sola caja activa en un momento determinado, evitando duplicidad y manteniendo coherencia con la realidad física del negocio. En escenarios más avanzados se podrían manejar cajas por turno o por área, pero no por usuario individual.

Cada caja registra información como el usuario que la abrió, fecha y hora de apertura, monto inicial, fecha y hora de cierre, monto esperado, monto real y diferencia. También puede incluir observaciones en caso de inconsistencias detectadas.

Este módulo permite consultar historiales de caja, revisar cierres anteriores, identificar patrones de faltantes o sobrantes y mejorar el control interno del negocio. No modifica los pagos ni egresos, sino que los organiza y valida.

