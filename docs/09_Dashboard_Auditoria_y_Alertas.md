# **Dashboard y Reportes — Definición completa**

El dashboard es la capa de visualización del sistema y tiene como objetivo mostrar, de forma clara y en tiempo real, el estado operativo y financiero del hostal. No genera datos nuevos, sino que consolida la información proveniente de huéspedes, reservas, pagos y egresos para facilitar la toma de decisiones.

El sistema debe permitir visualizar rápidamente la situación actual del negocio. Esto incluye cuántas habitaciones están ocupadas, cuántas están disponibles, cuántas están en limpieza o mantenimiento y cuál es el nivel de ocupación general. Esta información se obtiene directamente del módulo de habitaciones y huéspedes activos.

A nivel financiero, el dashboard muestra los ingresos generados en un periodo determinado, calculados a partir de los pagos registrados, así como los egresos del mismo periodo. Con estos datos, el sistema puede mostrar una utilidad neta aproximada, permitiendo entender si el negocio está generando ganancias o pérdidas.

También es importante mostrar indicadores como ingresos por método de pago, lo que permite identificar cómo están pagando los clientes, e ingresos por tipo de habitación, lo que ayuda a entender qué tipo de habitaciones generan más rentabilidad.

El sistema debe permitir filtrar la información por periodos de tiempo, como el día actual, la última semana, el último mes o un rango personalizado. Esto permite analizar el comportamiento del negocio en diferentes momentos.

En cuanto a reservas, el dashboard puede mostrar cuántas están pendientes, confirmadas o completadas, así como alertas de reservas que están próximas a vencer o que requieren atención. Esto ayuda a no perder oportunidades de ingreso.

También se pueden incluir alertas operativas, como habitaciones que llevan mucho tiempo en limpieza, huéspedes que deberían haber hecho check-out según su fecha estimada o posibles conflictos futuros por extensiones que podrían afectar reservas.

El módulo de reportes permite ir más allá del dashboard y generar listados detallados, como historial de huéspedes, reporte de ingresos por periodo, egresos por categoría o movimientos financieros completos. Estos reportes pueden ser exportables o imprimibles según necesidad.

El objetivo de este módulo no es solo mostrar datos, sino transformar la información del sistema en herramientas prácticas para mejorar la operación, optimizar ingresos y mantener el control del negocio.

# **Auditoría (quién hizo qué) — Definición completa**

La auditoría es el módulo encargado de registrar las acciones importantes que ocurren dentro del sistema, permitiendo saber quién hizo qué, cuándo lo hizo y sobre qué elemento. No interviene en la operación, pero actúa como un registro histórico que garantiza trazabilidad y control interno.

Cada acción relevante realizada por un usuario debe quedar registrada automáticamente. Esto incluye operaciones críticas como creación de reservas, check-in de huéspedes, registros de pagos, modificaciones de datos importantes o generación de comprobantes. El objetivo no es registrar absolutamente todo, sino capturar los eventos que impactan el negocio o pueden requerir revisión posterior.

Cada registro de auditoría debe contener información clara y suficiente para entender lo ocurrido. Esto incluye el identificador del usuario que realizó la acción, el tipo de acción ejecutada, el módulo afectado, el identificador del registro involucrado y la fecha y hora exacta. Adicionalmente, puede incluir detalles del cambio realizado, como valores anteriores y nuevos, especialmente en modificaciones importantes.

La auditoría no debe ser editable ni eliminable, ya que representa un historial confiable del sistema. Esto asegura que cualquier revisión posterior refleje exactamente lo que ocurrió en su momento, sin alteraciones.

Este módulo se integra directamente con todos los demás. Cada vez que ocurre una acción relevante en huéspedes, reservas, pagos, tienda, egresos o usuarios, se genera automáticamente un registro en auditoría. Esto permite reconstruir eventos completos en caso de errores, conflictos o revisiones administrativas.

La auditoría también permite identificar responsabilidades dentro del equipo. Si ocurre un error en una reserva o un pago mal registrado, se puede saber qué usuario realizó la acción y en qué momento, facilitando la corrección y evitando problemas futuros.

A nivel de consulta, el sistema puede permitir filtrar registros de auditoría por usuario, tipo de acción, módulo o rango de fechas. Esto facilita la búsqueda de eventos específicos sin necesidad de revisar todo el historial.

Este módulo debe diseñarse de forma eficiente, ya que puede crecer rápidamente con el tiempo. No es necesario cargar toda la auditoría en memoria ni mostrarla completa, sino consultarla de forma paginada o filtrada según necesidad.

# **Alertas internas — Definición completa**

El módulo de alertas internas se encarga de notificar al personal sobre situaciones importantes que requieren atención dentro del sistema. Su objetivo no es solo informar, sino prevenir errores operativos y ayudar a que el sistema “piense por el usuario”.

Las alertas no son notificaciones externas como correos o mensajes, sino avisos dentro del sistema que aparecen en el dashboard o en secciones clave, permitiendo que el recepcionista o administrador actúe a tiempo.

Estas alertas se generan automáticamente en base a reglas definidas que analizan el estado del sistema en tiempo real o en intervalos programados. No dependen de que el usuario las cree manualmente, sino que el sistema las detecta según condiciones específicas.

Un caso importante es el de huéspedes cuya fecha estimada de salida ya pasó pero siguen marcados como hospedados. Esto indica que el check-out no fue registrado y puede afectar la disponibilidad de habitaciones. El sistema genera una alerta para que el recepcionista tome acción.

Otro caso relevante son las reservas próximas a iniciar. El sistema puede alertar cuando una reserva está por comenzar, permitiendo preparar la habitación o confirmar con el cliente. También puede alertar sobre reservas pendientes que están cerca de expirar, ayudando a evitar pérdida de ingresos.

Las alertas también pueden aplicarse a la operación interna, como habitaciones que llevan demasiado tiempo en estado de limpieza o mantenimiento, lo que podría indicar retrasos o problemas operativos.

En el ámbito financiero, se pueden generar alertas si existen diferencias en el cierre de caja, si hay movimientos inusuales o si no se ha cerrado una caja abierta después de cierto tiempo.

Cada alerta debe contener información clara sobre el problema, el módulo afectado y la acción sugerida. No basta con mostrar que hay un problema, sino que debe orientar al usuario sobre qué hacer.

Las alertas pueden manejar estados como activa, atendida o ignorada, permitiendo llevar control de cuáles ya fueron revisadas. Esto evita que el sistema se llene de notificaciones irrelevantes.

A nivel visual, las alertas deben ser visibles pero no invasivas, integrándose en el dashboard o en un panel específico. También pueden priorizarse según importancia, destacando las más críticas.

Este módulo puede evolucionar en el futuro para incluir notificaciones externas como WhatsApp o correo, pero inicialmente su enfoque es interno para mejorar la operación diaria.

