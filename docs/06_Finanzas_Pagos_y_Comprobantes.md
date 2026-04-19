# **Módulo de Pagos — Definición completa**

El módulo de pagos es el encargado de registrar, controlar y consolidar todos los ingresos del sistema, tanto de huéspedes como de reservas. No pertenece exclusivamente a un solo módulo, sino que actúa como una capa transversal que se relaciona con estadías, reservas y en el futuro con otros componentes como tienda o egresos.

El sistema no maneja un único pago por operación, sino un historial de pagos. Cada movimiento de dinero se registra como una transacción independiente, lo que permite tener trazabilidad completa y evitar inconsistencias. Esto significa que tanto una reserva como una estadía pueden tener múltiples pagos asociados a lo largo del tiempo, incluyendo adelantos, pagos parciales o pagos finales.

En el caso de reservas, los pagos representan adelantos. Estos no son obligatorios para crear la reserva, pero sí determinan su estado. Si no existe pago, la reserva permanece pendiente. Si existe un pago parcial, pasa a confirmada. Si el monto acumulado alcanza el total, se considera completada. Estos estados no se asignan manualmente, sino que se calculan automáticamente en base al dinero registrado. Solo las reservas pendientes pueden cancelarse automáticamente, ya que no tienen compromiso económico.

En el caso de huéspedes, el pago se realiza generalmente al inicio de la estadía, pero el sistema permite registrar pagos adicionales durante la permanencia, especialmente cuando el huésped extiende su estadía. Todos estos pagos se acumulan dentro de la misma estadía, manteniendo un historial continuo. El monto total puede calcularse dinámicamente en base a la duración real y el precio por noche, o manejarse como acumulado según la lógica que definas en implementación.

Cada pago registra información clave como el monto, el método de pago, la fecha y una referencia opcional. El sistema debe permitir diferentes métodos como efectivo, transferencia, billeteras digitales u otros, sin limitar la estructura. Esto es importante para reportes posteriores, como ingresos por método de pago.

El módulo no solo registra pagos, sino que también permite generar comprobantes. En el caso de huéspedes, el comprobante se genera al finalizar la estadía, incluyendo todos los pagos realizados y el detalle completo de la permanencia. En reservas, los pagos pueden reflejarse como adelantos, pero el comprobante final normalmente se consolida al momento del check-out, cuando la reserva ya se convirtió en estadía.

El sistema no elimina pagos ni permite modificaciones directas una vez registrados, ya que representan movimientos financieros reales. En su lugar, cualquier corrección debe hacerse mediante nuevos registros que compensen o ajusten el monto, garantizando así integridad y auditoría.

A nivel de estructura, los pagos se almacenan en una tabla independiente que puede relacionarse tanto con reservas como con huéspedes. Un pago pertenece a uno u otro, pero no a ambos simultáneamente. Esto mantiene claridad en la lógica y evita ambigüedades.

Este módulo también sirve como base para reportes financieros, permitiendo calcular ingresos totales, ingresos por periodo, por método de pago o por tipo de operación. Es el punto central para entender el rendimiento económico del hostal.

**Comprobantes y Facturación — Definición completa**

El módulo de comprobantes es el encargado de generar el respaldo formal de los ingresos del hostal. No solo cumple una función administrativa, sino también legal cuando se integra con facturación electrónica. Este módulo toma como base la información de pagos y estadías para construir documentos claros, completos y auditables.

El comprobante no se genera al momento del pago individual, sino al finalizar la estadía, ya que es en ese punto donde se tiene el consumo real completo del huésped. Esto incluye fechas reales de permanencia, cantidad de noches, precio aplicado y todos los pagos realizados durante la estadía. De esta manera, el comprobante refleja la operación completa y no fragmentos de ella.

Cada estadía genera su propio comprobante de forma individual. En el caso de grupos, donde existen múltiples habitaciones vinculadas, el sistema puede generar adicionalmente un comprobante consolidado que agrupe todas las estadías relacionadas, mostrando tanto el detalle por habitación como el total general. Esto es útil cuando un solo cliente paga por todo el grupo.

El comprobante debe incluir información básica como datos del cliente, detalle de la habitación, fechas de ingreso y salida, precio por noche, total calculado y listado de pagos realizados. También puede incluir observaciones adicionales si es necesario.

A nivel de tipos, el sistema debe permitir manejar al menos dos formatos: boleta y factura. La boleta es más simple y puede requerir solo nombre o documento básico, mientras que la factura requiere datos más completos como razón social, RUC y dirección fiscal. Esta diferenciación es importante para futuras integraciones con sistemas de facturación electrónica.

La generación del comprobante debe ser controlada. Una vez emitido, no debe modificarse directamente, ya que representa un documento oficial. Si existe algún error, el sistema debe permitir mecanismos como anulación o emisión de un nuevo comprobante correctivo, dependiendo de las reglas que se definan.

El módulo debe estar preparado para integrarse con servicios de facturación electrónica en el futuro. Esto implica que los datos deben estructurarse de forma clara y completa desde el inicio, aunque inicialmente el sistema solo genere comprobantes internos en PDF o formato imprimible.

Cada comprobante debe tener un identificador único, una numeración correlativa y registro de fecha de emisión. Esto es importante tanto para control interno como para cumplimiento normativo si se activa la facturación electrónica.

Este módulo se apoya completamente en la información del sistema, principalmente en huéspedes y pagos, por lo que no debe permitir la edición manual de montos que no correspondan con los datos registrados. Todo debe ser consistente con la operación real.

