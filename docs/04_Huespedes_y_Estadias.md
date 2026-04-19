# **Gestión de Huéspedes — Definición completa**

La gestión de huéspedes representa la operación diaria del hostal y es el núcleo del sistema. Este módulo controla el registro, seguimiento y finalización de las estadías, asegurando que cada habitación ocupada esté correctamente asociada a una persona y a un flujo de pagos.

Cada registro dentro de este módulo no representa solo a una persona, sino una **estadía**, es decir, la ocupación de una habitación durante un periodo de tiempo. Por esta razón, una persona puede tener múltiples estadías si ocupa varias habitaciones, especialmente en casos de grupos o familias.

El flujo inicia con el check-in, donde se registra el DNI del huésped y su nombre (posiblemente autocompletado). Luego se selecciona una habitación disponible y se define el precio por noche, junto con un pago inicial. Antes de confirmar, el sistema valida que la habitación esté realmente disponible, es decir, que no esté ocupada, en limpieza o en mantenimiento, y que no exista conflicto operativo.

Al confirmar el check-in, se crea una estadía activa y la habitación cambia automáticamente a estado ocupada. Desde ese momento, la estadía se considera abierta y puede evolucionar con el tiempo.

Durante la estadía, el sistema permite extender la permanencia del huésped sin necesidad de crear nuevos registros. Esto se logra actualizando la fecha estimada de salida y registrando pagos adicionales dentro de la misma estadía. De esta forma, se mantiene un historial continuo y coherente de toda la permanencia.

El sistema también contempla casos donde un huésped o grupo ocupa múltiples habitaciones. En estos casos, se utiliza el concepto de grupo, donde un solo registro inicial permite asignar varias habitaciones. Internamente, el sistema crea múltiples estadías independientes, una por cada habitación, pero todas quedan vinculadas mediante un identificador común de grupo. Esto permite manejar cada habitación de forma autónoma (pagos, extensiones, check-out), manteniendo al mismo tiempo la relación entre ellas.

Cada estadía maneja su propio flujo financiero. Los pagos se registran en una tabla independiente, permitiendo múltiples abonos a lo largo del tiempo. Esto evita inconsistencias y facilita el control de ingresos. El pago inicial se registra al momento del check-in, y cualquier extensión genera pagos adicionales asociados a la misma estadía.

El proceso de check-out marca el cierre definitivo de la estadía. Al ejecutarse, se registra la fecha y hora real de salida, el estado de la estadía pasa a finalizado, y la habitación cambia automáticamente a estado limpieza. Posteriormente, el personal deberá marcarla manualmente como disponible una vez esté lista.

En cuanto a comprobantes, cada estadía genera su propio comprobante al finalizar, incluyendo el detalle completo de pagos y tiempo de permanencia. En el caso de grupos, adicionalmente se puede generar un comprobante consolidado cuando todas las estadías asociadas han sido finalizadas, mostrando el resumen total de todas las habitaciones involucradas.

A nivel de datos, cada estadía incluye información como identificación del huésped (DNI y nombre), relación con la habitación (incluyendo un snapshot del número para mantener historial), fechas reales y estimadas, estado, precio aplicado y observaciones. Los pagos se gestionan en una estructura separada, y las relaciones de grupo permiten organizar múltiples estadías bajo una misma operación.

Este módulo es crítico porque conecta directamente con habitaciones, pagos y reservas, y su correcto diseño garantiza que no existan errores como doble ocupación, pérdida de información o inconsistencias financieras. Es, en esencia, el reflejo digital de lo que ocurre en la recepción del hostal.

Dentro del flujo operativo del sistema Antigravity, la gestión de estadías debe contemplar la posibilidad de extensión en cualquier momento, sin necesidad de cerrar y recrear una nueva estadía. Esto significa que una estadía no se considera un evento estático, sino una entidad dinámica que puede modificarse a lo largo del tiempo mediante acciones controladas desde el mismo módulo de huésped o estadía.

Cuando un huésped se encuentra en una estadía activa, el sistema debe permitir que un usuario autorizado, generalmente recepcionista o administrador, pueda ejecutar una acción de “prolongar estadía”. Esta acción no debe duplicar registros ni fragmentar la información, sino que debe actualizar los parámetros de la estadía existente, específicamente la fecha de salida prevista, manteniendo intacto el historial original de ingreso y los datos asociados. Cada extensión debe registrarse como un evento interno dentro de la estadía, permitiendo auditoría completa de los cambios realizados, incluyendo quién realizó la modificación, en qué momento y cuál fue el motivo o referencia si se proporciona.

La prolongación de estadía debe integrarse directamente con el sistema de disponibilidad. Antes de confirmar una extensión, el sistema debe validar que la habitación continúe disponible en el nuevo rango de fechas solicitado. Esta validación no debe ser manual ni aislada, sino que debe utilizar el mismo servicio central de disponibilidad que utiliza reservas y check-ins, garantizando consistencia en toda la plataforma. Si la habitación no está disponible en el periodo extendido, el sistema debe impedir la acción o sugerir alternativas según la lógica definida.

Cada vez que una estadía es prolongada, el sistema puede opcionalmente generar un nuevo cálculo de costo asociado al tiempo adicional. Este cálculo no modifica pagos ya registrados, sino que se refleja como un saldo pendiente que podrá ser cubierto mediante nuevos pagos. Estos pagos adicionales deben integrarse al historial de la misma estadía, manteniendo el principio de pagos múltiples por operación. De esta manera, el sistema soporta escenarios reales donde el huésped paga parcialmente o en distintos momentos durante su permanencia.

