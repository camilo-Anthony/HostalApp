# **Gestión de Reservas — Definición completa**

La gestión de reservas permite planificar la ocupación futura del hostal, asegurando que las habitaciones puedan ser asignadas con anticipación sin generar conflictos con otras reservas, huéspedes activos o mantenimientos programados. Una reserva representa una **intención futura de hospedaje**, por lo que no afecta el estado actual de la habitación, pero sí bloquea su disponibilidad en el rango de fechas definido.

El flujo inicia con la **consulta de fechas**, donde el recepcionista ingresa un rango de check-in y check-out. El sistema responde mostrando únicamente las habitaciones disponibles para ese periodo. Esta disponibilidad se presenta de dos formas: una lista directa de habitaciones disponibles para selección rápida, y una vista tipo calendario semanal en formato de matriz, donde las habitaciones se organizan por filas y los días por columnas. Cada intersección permite visualizar el estado de una habitación en una fecha específica, facilitando la comprensión global de la ocupación. Adicionalmente, existe una vista mensual como apoyo visual para ubicar fechas, pero no para operar directamente.

Una vez identificadas las habitaciones disponibles, el usuario puede seleccionar una o varias. El sistema no obliga a cumplir una cantidad exacta solicitada, sino que permite trabajar con disponibilidad real. Si se seleccionan múltiples habitaciones, el sistema crea múltiples reservas independientes, cada una asociada a una habitación, pero vinculadas mediante un identificador de grupo para mantener la relación entre ellas.

Cada reserva incluye datos básicos del cliente, donde el nombre es obligatorio y el teléfono es importante para contacto. El DNI es opcional en esta etapa y se solicita posteriormente al momento del check-in. También se registran las fechas de ingreso y salida, el precio por noche y el total calculado en base al número de noches, con posibilidad de ajuste manual si es necesario.

Antes de confirmar la creación, el sistema valida que no exista conflicto en el rango de fechas. Esta validación considera reservas existentes, huéspedes activos y mantenimientos programados. Solo si la habitación está completamente libre en ese periodo, la reserva se registra.

Las reservas pueden tener pagos anticipados, los cuales se registran en el historial de pagos. El estado de la reserva se determina automáticamente en función del monto pagado: pendiente si no hay pago, confirmada si hay pago parcial y completada si el pago cubre el total.

Solo las reservas en estado pendiente pueden cancelarse automáticamente por inactividad, ya que no existe compromiso económico. Este proceso puede ejecutarse mediante una tarea en segundo plano que revise periódicamente las reservas sin pago y las marque como no completadas después de un tiempo definido. Las reservas que ya tienen algún pago no deben cancelarse automáticamente, ya que implican un compromiso financiero y requieren gestión manual.

Cuando llega la fecha de ingreso, la reserva puede convertirse en una estadía real. Este proceso no genera una sola entidad, sino que cada reserva se transforma en una estadía independiente en el módulo de huéspedes, manteniendo coherencia con el modelo operativo del sistema. Esto permite que cada habitación se gestione de forma autónoma durante la operación.

El módulo está diseñado desde el inicio para ser consumido por sistemas externos mediante API, como un futuro landing o chatbot. Por ello, toda la lógica de disponibilidad y validación se encuentra centralizada en el backend, garantizando consistencia independientemente del origen de la solicitud.

A nivel de datos, cada reserva representa una habitación en un rango de fechas y contiene información del cliente, relación con la habitación (incluyendo un snapshot para historial), fechas, precios, estado, pagos asociados y referencia opcional a un grupo. Este modelo evita duplicidad, permite flexibilidad y mantiene una estructura escalable.

