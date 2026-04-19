# **Gestión de Habitaciones — Definición completa**

La gestión de habitaciones es la base operativa del sistema, ya que controla qué espacios están disponibles para uso y en qué condiciones se encuentran. Cada habitación se registra con un número único, tipo y precio por noche, y cuenta con un estado que representa su situación actual dentro del hostal.

Los estados operativos son: disponible, ocupada, limpieza y mantenimiento. El flujo principal de uso sigue una secuencia lógica: una habitación disponible puede ser asignada a un huésped, pasando automáticamente a ocupada al realizar el check-in. Cuando el huésped realiza el check-out, la habitación no vuelve directamente a disponible, sino que pasa automáticamente a estado limpieza, reflejando que aún no está lista para su reutilización. Una vez que el personal realiza la limpieza, la habitación se marca manualmente como disponible, cerrando el ciclo.

El estado de mantenimiento funciona como un bloqueo operativo estricto. Una habitación en mantenimiento no puede ser utilizada ni asignada. A diferencia de un simple cambio de estado, el mantenimiento se gestiona exclusivamente mediante historiales formales (con fechas explícitas y motivos documentados) centralizados en el panel de control de la habitación. 

Si el mantenimiento se registra comenzando "hoy" o en fechas pasadas, el sistema muta instantáneamente el estado físico de la habitación de `available` a `maintenance` para reflejar la realidad del recinto. 

El sistema no depende únicamente del estado actual para determinar la disponibilidad futura. Para casos de previsión, se manejan períodos de mantenimiento con fechas futuras programadas que bloquean lógicamente los calendarios de reservas.
Adicionalmente, el sistema soporta **Mantenimientos Indefinidos**. Si una avería es severa y no tiene fecha estimada de solución (dejando la fecha fin en blanco), el sistema bloqueará la disponibilidad de la habitación perpetuamente en el futuro. Este bloqueo solo se levanta cuando el administrador presiona visualmente "Finalizar Mantenimiento", detonando una acción profunda en la base de datos que automáticamente busca ese expediente abierto y lo clausura (estampando la fecha de hoy), retornando la habitación a disponible y generando un récord auditable perfecto.

El sistema impone reglas para evitar inconsistencias: no se pueden crear habitaciones con números duplicados ni eliminar habitaciones que estén en uso o relacionadas con operaciones activas. Además, el estado se sincroniza automáticamente con el módulo de huéspedes para reflejar siempre la realidad operativa, evitando errores como doble ocupación o asignaciones indebidas.

Este módulo actúa como punto central para otros procesos del sistema, ya que es utilizado por huéspedes, reservas, disponibilidad y reportes, asegurando que toda la operación se base en información consistente y confiable.

# **Lógica de complejidad— Definición completa**

La lógica de disponibilidad es el núcleo del sistema y se encarga de determinar si una habitación puede ser utilizada o reservada dentro de un rango de fechas específico. No se basa únicamente en el estado actual de la habitación, sino en un análisis completo de lo que ocurre en el tiempo, ya que una habitación puede estar ocupada hoy pero libre en fechas futuras o viceversa.

Una habitación se considera disponible únicamente cuando no existe ningún conflicto dentro del rango solicitado. Para determinar esto, el sistema evalúa tres elementos principales que pueden bloquear su uso: las reservas existentes, las estadías de huéspedes y los mantenimientos programados.

En el caso de las reservas, el sistema verifica si existe alguna que se cruce con las fechas solicitadas. Dos reservas entran en conflicto cuando comparten al menos una noche en común. Sin embargo, la fecha de salida no se considera ocupada, lo que permite que una reserva termine el mismo día que otra comienza sin generar conflicto. Esta regla es fundamental para permitir continuidad operativa sin generar bloqueos innecesarios.

En cuanto a los huéspedes, el sistema revisa si existe una estadía que ocupe la habitación dentro del rango evaluado. Si el huésped aún no ha realizado check-out, se utiliza siempre la fecha estimada de salida para calcular la disponibilidad futura. Por esta razón, es obligatorio que toda estadía tenga una fecha estimada, incluso si el cliente no está seguro de cuándo se irá. Si el huésped extiende su estadía, esa fecha se actualiza y la disponibilidad se recalcula automáticamente, lo que puede generar conflictos con reservas futuras si no se controla correctamente.

Los mantenimientos funcionan como bloqueos temporales. Si una habitación tiene un mantenimiento programado que se cruza con las fechas solicitadas, esa habitación no estará disponible durante ese periodo, pero sí podrá ser utilizada fuera de ese rango. Esto permite planificar reparaciones sin afectar innecesariamente la operación futura.

La evaluación final combina estos tres factores. Solo si no existe ninguna reserva en conflicto, ningún huésped ocupando la habitación en ese rango y ningún mantenimiento que interfiera, la habitación se considera disponible. Este análisis siempre se realiza en el backend y es la única fuente de verdad para todo el sistema, incluyendo la interfaz, el calendario visual y futuras integraciones mediante API.

La disponibilidad no debe entenderse como un resultado binario, sino como información útil para la toma de decisiones. El sistema puede indicar cuántas habitaciones están disponibles frente a cuántas fueron solicitadas, permitiendo al usuario ajustar fechas, reducir cantidad o tomar decisiones operativas según la situación real.

En resumen, la disponibilidad es una validación basada en tiempo que integra reservas, huéspedes y mantenimiento bajo una misma lógica de solapamiento. Este enfoque garantiza que no existan dobles asignaciones, permite flexibilidad en la operación diaria y asegura consistencia en todo el sistema.

