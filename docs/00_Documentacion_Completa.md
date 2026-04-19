# MANUAL TÉCNICO Y OPERATIVO COMPLETO - HOSTALAPP



**modo de desarrollo**
El desarrollo del sistema HostalApp debe abordarse como la construcción de una plataforma integral de gestión para hostales, donde todos los módulos definidos en el documento no se implementan como piezas aisladas, sino como partes de un flujo continuo y coherente que refleja la operación real del negocio. Desde el inicio, el sistema debe construirse sobre Laravel bajo una arquitectura MVC estricta, complementada con una capa de servicios que centraliza toda la lógica de negocio crítica, evitando duplicidad y asegurando consistencia en cada operación.

El sistema inicia con la autenticación basada en sesiones, estableciendo un acceso seguro donde cada usuario debe identificarse mediante credenciales. Esta autenticación no solo permite el ingreso, sino que se convierte en la base de trazabilidad de todo el sistema, ya que cada acción posterior quedará asociada a un usuario. Sobre esta base se construye la gestión de usuarios, donde los roles de administrador y recepcionista determinan el alcance de cada operación. Este control no es superficial, sino que se aplica en cada flujo, asegurando que solo usuarios autorizados puedan ejecutar acciones sensibles como configuración, egresos o gestión avanzada.

Una vez asegurado el acceso, el sistema se centra en su núcleo operativo: la gestión de habitaciones. Este módulo no solo almacena datos, sino que define el estado real del negocio en cada momento. Sin embargo, el estado de la habitación no debe entenderse como la única fuente de verdad, ya que la disponibilidad real depende de múltiples factores en el tiempo. Por esta razón, desde etapas tempranas del desarrollo se debe construir el servicio de disponibilidad como el núcleo lógico del sistema. Este servicio será responsable de evaluar reservas, estadías y mantenimientos en conjunto, determinando si una habitación puede utilizarse en un rango de fechas específico. Ningún módulo debe validar disponibilidad por su cuenta; todos deben delegar esta responsabilidad a este servicio central.

Con esta base, el sistema desarrolla el flujo de huéspedes mediante el concepto de estadía, que representa la operación diaria del hostal. El check-in no es solo un registro, sino una operación que involucra validación de disponibilidad, asignación de habitación, registro de datos del huésped y, opcionalmente, un pago inicial. Al confirmarse, la habitación cambia automáticamente a estado ocupada, reflejando el impacto inmediato en la operación. Durante la estadía, el sistema permite extender la permanencia sin fragmentar la información, manteniendo un historial continuo tanto en tiempo como en pagos. El check-out marca el cierre de esta operación, actualizando el estado de la habitación a limpieza y dejando lista la información para la generación del comprobante.

En paralelo, el sistema maneja reservas como una proyección futura de la ocupación. Estas no afectan el estado actual de la habitación, pero sí bloquean su disponibilidad en el tiempo. El flujo de reservas se construye completamente sobre el servicio de disponibilidad, asegurando que no existan conflictos con otras reservas, estadías activas o mantenimientos. Cada reserva puede evolucionar según los pagos registrados, sin intervención manual en su estado. Cuando llega la fecha de ingreso, la reserva se transforma en una o varias estadías reales, manteniendo coherencia con el modelo operativo del sistema.

Los pagos, aunque fundamentales, no se presentan como un módulo independiente, sino como una capacidad transversal integrada en todos los flujos. Cada operación que involucra dinero —ya sea una estadía, una reserva o una venta en tienda— registra pagos dentro de su propio contexto. Este enfoque evita fragmentación y refleja la realidad del negocio. Los pagos se almacenan como transacciones independientes, inmutables, permitiendo múltiples registros por operación y garantizando trazabilidad completa. Esta estructura permite que tanto reservas como estadías evolucionen financieramente sin perder consistencia.

A medida que el sistema gestiona ingresos, también debe contemplar egresos, los cuales se registran de forma independiente pero bajo el mismo principio de trazabilidad. Estos no dependen de huéspedes ni reservas, pero son esenciales para comprender la realidad financiera del negocio. Ambos flujos, ingresos y egresos, convergen en el módulo de caja diaria, que no genera movimientos, sino que los agrupa en un periodo operativo. La caja actúa como un mecanismo de control que valida que los registros del sistema coincidan con el dinero real, permitiendo detectar diferencias y mantener integridad financiera.

Con la operación completa, el sistema puede generar comprobantes al finalizar una estadía. Este proceso toma toda la información acumulada —tiempo de permanencia, pagos realizados, consumos adicionales— y construye un documento único que representa la transacción completa. Este comprobante no solo cumple una función administrativa, sino que se convierte en la base para futuras integraciones con facturación electrónica. Además, el sistema puede extender este flujo permitiendo el envío automático del comprobante mediante canales como WhatsApp, integrando así la comunicación con el cliente dentro del mismo ecosistema.

El sistema se expande con la tienda interna, que introduce la venta de productos adicionales. Estas ventas pueden operar de forma independiente o integrarse con una estadía, permitiendo acumular consumos que se reflejarán en el comprobante final. Este módulo amplía la representación de la operación real del hostal, donde no todo se limita a la habitación.

Toda esta información fluye hacia el dashboard, que actúa como una capa de visualización consolidada. Aquí el sistema transforma datos en indicadores útiles, mostrando ocupación, ingresos, egresos y alertas operativas. Este componente no genera lógica nueva, sino que consume los datos ya estructurados para facilitar la toma de decisiones.

En segundo plano, el sistema incorpora auditoría y alertas como mecanismos de control. La auditoría registra cada acción relevante, permitiendo reconstruir eventos y asignar responsabilidades. Las alertas, por su parte, analizan el estado del sistema para detectar situaciones que requieren atención, como check-outs no realizados o reservas próximas. Estas no dependen del usuario, sino que se generan automáticamente en base a reglas.

Las automatizaciones completan este ecosistema ejecutando acciones sin intervención humana. A través de tareas programadas, el sistema puede cancelar reservas pendientes, actualizar estados o generar alertas, manteniendo coherencia operativa en todo momento. Estas automatizaciones deben diseñarse con cuidado, evitando acciones irreversibles sin supervisión.

Finalmente, el sistema se prepara para integraciones externas mediante una API protegida, que permite a otros sistemas interactuar con la lógica central sin comprometer la seguridad. Esta API reutiliza los mismos servicios internos, especialmente el de disponibilidad, garantizando que no existan diferencias entre lo que ocurre dentro del sistema y lo que se expone externamente.

El resultado de este enfoque es un sistema completamente coherente, donde cada módulo no solo cumple su función individual, sino que se integra de manera natural en un flujo continuo que refleja fielmente la operación de un hostal. Antigravity no se construye como un conjunto de funcionalidades, sino como un ecosistema conectado donde datos, procesos y control trabajan en conjunto para ofrecer una solución robusta, escalable y lista para evolucionar hacia un producto SaaS.

**puntos a tomar en cuenta** 
El manejo de pagos dentro del sistema no debe implementarse como un módulo independiente con flujo propio de navegación, sino como una funcionalidad transversal integrada dentro de los procesos principales, específicamente en estadías, reservas y tienda. El sistema no debe tener una sección donde “se gestionen pagos” de forma aislada, ya que los pagos siempre existen en el contexto de una operación real.

A nivel de arquitectura, esto implica que el modelo Payment sí existe como entidad en base de datos, pero no tiene un controlador principal orientado a vistas completas, sino que se utiliza a través de acciones dentro de otros módulos. Por ejemplo, cuando se realiza un check-in en una estadía, el sistema debe permitir registrar un pago inicial dentro del mismo flujo. De igual forma, cuando una reserva recibe un adelanto o cuando se realiza una venta en tienda, el registro del pago ocurre como parte de esa operación, no como un proceso separado.

La relación de pagos debe implementarse mediante una relación polimórfica, permitiendo que un pago pertenezca a una estadía, a una reserva o a una venta de tienda. Esto evita duplicar estructuras y mantiene un modelo flexible. Internamente, cada pago debe contener información como monto, método de pago, fecha y referencia, pero su contexto siempre estará definido por la entidad a la que pertenece.

Desde el punto de vista de la lógica de negocio, los pagos deben ser inmutables. No se deben editar ni eliminar registros una vez creados, ya que representan movimientos financieros reales. Si existe un error, este debe corregirse mediante un nuevo pago que compense el anterior. Esta regla debe aplicarse en todos los puntos del sistema donde se registren pagos.

Los estados de las reservas no deben gestionarse manualmente, sino derivarse automáticamente del historial de pagos asociado. Por ejemplo, una reserva sin pagos es pendiente, con pago parcial es confirmada, y cuando el total pagado cubre el monto esperado, pasa a completada. Esta lógica debe implementarse en el servicio de reservas y no depender de inputs manuales del usuario.

En el caso de las estadías, el sistema debe permitir múltiples pagos a lo largo del tiempo, especialmente cuando el huésped extiende su permanencia. Estos pagos se acumulan dentro de la misma estadía y deben reflejarse posteriormente en el comprobante final. El sistema no debe forzar un único pago ni cerrar financieramente la estadía hasta el check-out.

Para la tienda interna, el sistema debe permitir dos comportamientos: registrar pagos inmediatos o acumular consumos a una estadía. En el segundo caso, no se genera un pago en ese momento, sino que se incrementa el consumo pendiente, el cual será pagado posteriormente y registrado como parte de la estadía.

A nivel técnico, se recomienda implementar un PaymentService que centralice la lógica de creación de pagos, validaciones y posibles efectos secundarios, como actualización de estados o integración con caja. De esta manera, aunque los pagos no tengan un módulo propio, su comportamiento sigue siendo consistente en todo el sistema.

Finalmente, los pagos deben integrarse automáticamente con el módulo de caja diaria. Cada vez que se registra un pago dentro de cualquier flujo, si existe una caja activa, este debe asociarse automáticamente a dicha caja. Esto garantiza que el control financiero sea coherente sin necesidad de intervención adicional del usuario.



---

# **Autenticación — Definición completa**

La autenticación del sistema se basa en un modelo **tradicional con sesiones en servidor**, donde cada usuario debe iniciar sesión con su usuario y contraseña para acceder. Al ingresar, el backend valida las credenciales contra la base de datos y, si son correctas, crea una sesión que identifica al usuario durante toda su navegación.

El sistema no permite acceso sin sesión activa. Cada vez que el usuario intenta acceder a una ruta protegida, el backend verifica la existencia de la sesión; si no existe o es inválida, se redirige automáticamente al login. De esta forma, el control de acceso siempre se mantiene del lado del servidor y no depende del frontend.

Las contraseñas se almacenan de forma segura mediante hash (no en texto plano), y la validación se realiza usando funciones seguras del lenguaje. Además, cada usuario tiene un rol definido (administrador o recepcionista), el cual determina qué acciones puede realizar dentro del sistema.

El proceso de cierre de sesión destruye completamente la sesión en el servidor, evitando accesos posteriores sin autenticación. Opcionalmente, se puede manejar expiración automática por inactividad para mayor seguridad.

En cuanto a la API, no se utiliza este mismo sistema de autenticación por sesiones. Los endpoints destinados a consumo externo (como reservas desde un landing en el futuro) se protegerán mediante un mecanismo independiente, como una API Key, asegurando que no puedan ser utilizados libremente por terceros.

En resumen, la autenticación separa claramente dos contextos: acceso interno seguro mediante sesiones para usuarios del sistema, y acceso controlado mediante tokens o claves para integraciones externas. Esto permite mantener el sistema simple, seguro y preparado para crecer sin complicaciones innecesarias.

# **Gestión de Usuarios — Definición completa**

La gestión de usuarios es el módulo encargado de controlar el acceso al sistema, definir permisos y establecer responsabilidades sobre cada acción realizada dentro del hostal. No solo permite iniciar sesión, sino que asegura que cada operación esté asociada a una persona identificable, lo cual es fundamental para seguridad y control interno.

Cada usuario representa a una persona real que interactúa con el sistema, como recepcionistas o administradores. Cada uno cuenta con credenciales únicas y todas sus acciones quedan registradas, permitiendo trazabilidad completa en combinación con el módulo de auditoría.

El acceso al sistema se realiza mediante autenticación basada en usuario y contraseña. Las contraseñas no se almacenan en texto plano, sino como hash con salt, garantizando seguridad. Una vez autenticado, el usuario mantiene una sesión activa que se valida en cada operación protegida del sistema.

El control de acceso se basa en roles. En una primera etapa, el sistema maneja dos roles principales: administrador y recepcionista. El administrador tiene acceso total al sistema, incluyendo gestión de usuarios, configuraciones, egresos y reportes. El recepcionista se enfoca en la operación diaria, pudiendo gestionar huéspedes, reservas, pagos y ventas, pero sin acceso a configuraciones críticas ni acciones sensibles como eliminar usuarios o modificar parámetros del sistema.

Cada acción dentro del sistema debe validar no solo que el usuario esté autenticado, sino también que tenga los permisos adecuados según su rol. Esto asegura que ningún usuario pueda ejecutar operaciones fuera de su alcance.

A nivel de datos, cada usuario cuenta con información básica como identificador, nombre, nombre de usuario para login, contraseña en formato hash, rol, estado (activo o inactivo) y fecha de creación. Adicionalmente, se puede registrar información como último acceso o quién creó ese usuario, lo cual aporta valor para auditoría.

El sistema no elimina usuarios, sino que los desactiva. Esto permite conservar el historial de acciones realizadas, evitando pérdida de información crítica. Existe además un usuario administrador principal que no puede ser eliminado ni desactivado, garantizando que siempre exista control total sobre el sistema.

Este módulo se integra directamente con la auditoría, ya que cada acción relevante en el sistema debe registrar el identificador del usuario que la realizó. Esto permite saber quién creó una reserva, quién registró un pago o quién modificó una estadía, facilitando el control y la detección de errores.

A nivel de seguridad, el sistema debe proteger todas las rutas sensibles, validar sesiones en cada petición, manejar correctamente el cierre de sesión y evitar la exposición de información crítica. También puede contemplarse en el futuro el control de sesiones múltiples o expiración automática por inactividad.

El diseño del módulo permite escalar en el futuro, agregando nuevos roles o permisos más específicos si el sistema lo requiere, pero manteniendo inicialmente una estructura simple para facilitar el desarrollo y la operación.

Por otro lado, la gestión de usuarios es una parte fundamental del sistema y debe ser responsabilidad exclusiva del administrador. Desde el panel administrativo, el usuario con rol de administrador debe poder crear, editar, desactivar usuarios y asignar roles específicos a cada uno. Estos roles determinan el nivel de acceso dentro del sistema, controlando qué acciones puede ejecutar cada usuario en los diferentes módulos. Por ejemplo, un recepcionista puede realizar check-in, check-out y registrar pagos, pero no necesariamente tiene acceso a configuraciones globales o gestión de usuarios.

El sistema de roles no debe ser rígido, sino configurable, permitiendo en el futuro la extensión de permisos si se requieren nuevos niveles de acceso. Internamente, esta gestión debe implementarse mediante un sistema de autorización basado en roles y permisos, donde cada acción del sistema valida si el usuario autenticado tiene los privilegios necesarios para ejecutarla. Esta validación debe ocurrir en el backend, no en el frontend, asegurando que no sea posible eludir restricciones mediante manipulación del cliente.

En conjunto, la capacidad de prolongar estadías desde el flujo del huésped y la administración centralizada de usuarios con roles forman parte de la lógica operativa que garantiza flexibilidad y control en el sistema. Estas funcionalidades no operan de manera aislada, sino que se integran con los servicios centrales como disponibilidad, pagos y auditoría, manteniendo coherencia en todo el ecosistema y permitiendo que el sistema se adapte a situaciones reales del día a día sin romper la integridad de los datos.



---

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



---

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



---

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



---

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



---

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



---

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



---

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



---

# **Configuración del sistema — Definición completa**

El módulo de configuración permite definir y controlar los parámetros globales del sistema sin necesidad de modificar el código. Su objetivo es adaptar el sistema a la realidad del hostal y permitir cambios operativos de forma rápida y segura.

Este módulo centraliza todas las variables que afectan el comportamiento general del sistema. En lugar de tener valores “fijos” en el código, estos se almacenan como configuraciones que pueden ser modificadas por el administrador.

Dentro de la configuración se incluyen datos básicos del negocio como nombre del hostal, dirección, teléfono y otros datos que pueden aparecer en comprobantes o interfaces. Esto permite personalizar el sistema para cada implementación.

También se definen parámetros operativos importantes como la hora de check-in y check-out, el tiempo de expiración de reservas pendientes, los métodos de pago habilitados y reglas específicas del negocio. Estos valores influyen directamente en la lógica del sistema, por lo que deben ser fácilmente modificables.

En el caso de precios, el sistema puede permitir definir precios base por tipo de habitación. Aunque cada habitación tiene su propio precio, esta configuración sirve como referencia o valor por defecto al momento de crear nuevas habitaciones.

Otro aspecto importante es la configuración de integraciones externas. Aquí se pueden definir claves API, endpoints o parámetros necesarios para conectarse con servicios como consulta de DNI, facturación electrónica o chatbot. Esto evita que estos datos sensibles estén en el código fuente.

El módulo debe estar restringido únicamente a usuarios administradores, ya que cualquier cambio puede afectar el comportamiento global del sistema. Además, los cambios realizados deben registrarse en auditoría para mantener control sobre quién modificó qué configuración.

Las configuraciones deben cargarse de forma centralizada en el sistema y ser accesibles por los distintos módulos cuando las necesiten. Esto asegura coherencia en toda la aplicación.

Este módulo también permite escalar el sistema en el futuro, ya que nuevas funcionalidades pueden depender de configuraciones adicionales sin necesidad de rediseñar la arquitectura.

# **Automatizaciones del sistema — Definición completa**

El módulo de automatizaciones se encarga de ejecutar acciones automáticamente dentro del sistema en base a reglas y condiciones previamente definidas. Su objetivo es reducir tareas manuales, evitar olvidos y mantener el sistema actualizado sin depender del usuario.

A diferencia de las alertas, que solo notifican, las automatizaciones sí ejecutan acciones directamente. Funcionan en segundo plano mediante procesos programados que revisan el estado del sistema en intervalos definidos.

Uno de los casos más importantes es la expiración de reservas pendientes. Cuando una reserva no tiene pago y supera el tiempo definido en configuración, el sistema la cambia automáticamente a estado no completado, liberando la habitación sin necesidad de intervención manual.

Otro caso clave es la actualización de estados. Por ejemplo, una reserva puede cambiar de pendiente a confirmada o completada automáticamente cuando se registran pagos. Aunque esto puede ocurrir en tiempo real, también puede validarse periódicamente como respaldo.

En el módulo de huéspedes, el sistema puede detectar automáticamente cuando una fecha estimada de salida ha pasado y marcar la estadía como vencida o generar una alerta. No necesariamente hace el check-out automático, pero sí mantiene coherencia en el estado.

En la caja diaria, el sistema puede generar recordatorios o incluso bloquear operaciones si una caja permanece abierta más allá de un tiempo razonable, dependiendo de las reglas que se definan.

También pueden existir automatizaciones relacionadas a mantenimiento, como cambiar el estado de una habitación a disponible después de cierto tiempo en limpieza, aunque esto depende del nivel de control que quieras manejar.

Este módulo debe ser flexible y basado en reglas, muchas de las cuales pueden configurarse desde el módulo de configuración del sistema, como tiempos de expiración o condiciones específicas.

Las automatizaciones deben ejecutarse de forma segura y controlada, evitando acciones destructivas o irreversibles sin supervisión. Además, cada acción automática relevante puede registrarse en auditoría, indicando que fue realizada por el sistema.

A nivel técnico, este módulo suele implementarse mediante tareas programadas (cron jobs o schedulers) que se ejecutan cada cierto tiempo, como cada minuto, cada hora o cada día, dependiendo de la necesidad.

# **Integraciones externas — Definición completa**

El módulo de integraciones externas permite conectar el sistema del hostal con servicios y plataformas externas para ampliar sus capacidades. Este módulo no altera la lógica interna, sino que actúa como una capa de comunicación que envía y recibe información hacia otros sistemas.

Una de las integraciones más importantes es la consulta de datos por DNI. El sistema se conecta a un servicio externo para obtener automáticamente el nombre del huésped, evitando errores de digitación y acelerando el proceso de check-in. Esta integración se utiliza en tiempo real cuando el recepcionista ingresa el documento.

Otra integración clave es la facturación electrónica. El sistema debe estar preparado para enviar los datos del comprobante a un proveedor externo que se encargue de validarlo y emitirlo oficialmente. Aunque inicialmente puedes trabajar con comprobantes internos, la estructura ya debe estar lista para esta conexión.

También se contempla la integración con APIs propias del sistema. Esto permite que otras aplicaciones, como un landing page o un chatbot, puedan consultar disponibilidad, crear reservas o acceder a información del hostal. Estas APIs deben estar protegidas mediante autenticación para evitar accesos no autorizados.

En el caso del chatbot o asistente de IA, la integración permite interpretar lenguaje natural y ejecutar acciones reales dentro del sistema, como crear reservas o responder consultas. Aquí el sistema actúa como backend y la IA como interfaz de interacción.

Otra posible integración es con métodos de pago externos, como billeteras digitales o pasarelas de pago. Esto permitiría registrar pagos automáticamente cuando el cliente realiza una transacción, reduciendo trabajo manual y errores.

El módulo también puede incluir integraciones con servicios de mensajería, como WhatsApp o correo electrónico, para enviar confirmaciones de reserva, recordatorios o notificaciones al cliente. Aunque inicialmente no es obligatorio, el sistema debe estar preparado para esto.

A nivel técnico, las integraciones deben manejarse de forma desacoplada del núcleo del sistema. Esto significa que si un servicio externo falla, el sistema principal debe seguir funcionando sin interrupciones. Además, se deben manejar errores, tiempos de espera y validaciones para asegurar estabilidad.

Las claves API, tokens y configuraciones necesarias para estas integraciones deben gestionarse desde el módulo de configuración del sistema, evitando exponer datos sensibles en el código.



---

# Decisiones Técnicas y Arquitectónicas (ADR)

Este documento es un registro vivo (*Architecture Decision Record* o ADR). A diferencia de los otros 10 módulos que explican las reglas funcionales del negocio, este documento explica **CÓMO** resolvimos los problemas a nivel de ingeniería (código y base de datos) y **POR QUÉ** elegimos esas técnicas para que futuras funciones no rompan la estabilidad del sistema.

Este archivo se irá actualizando conforme encontremos y resolvamos nuevos casos de uso y problemas lógicos técnicos.

---

## 1. Inmutabilidad Financiera e Histórica (Técnica: "Snapshotting")

**Problema:** En el rubro hotelero, la tarifa por noche de una habitación y su nomenclatura ("Piso 2", "Suite") cambia cada año. Si un Administrador editaba el precio base de S/50 a S/80 en la base de datos de Habitaciones, todas las boletas pasadas, reportes de contabilidad del año pasado y estadias en transcurso, matemáticamente sufrirían una alteración o arrojaban descuadres en la lógica del código debido a las relaciones dinámicas SQL.

**Solución Implementada:** 
- Al crear una *Estadía* (`Stay`) o *Reserva* (`Reservation`), la base de datos toma una «fotografía instantánea» en duro de la habitación en ese segundo exacto.
- Se crearon columnas dedicadas: `price_per_night` y `room_number_snapshot` explícitamente en las tablas de estadias y reservas separándolas de la base de las habitaciones estáticas.
- **Resultado:** El historial queda 100% esterilizado y blindado de cualquier cambio futuro del administrador sobre los objetos en la base de datos global.

## 2. Eliminación Segura y Prevención de Cascada (Técnica: "NullOnDelete")

**Problema:** Si el hostal derriba físicamente una habitación (ej: "101") y el administrador decide borrarla de la interfaz, el motor de SQL lanza un `Error 500 Constraint Violation` cortocircuitando el sistema; o ejecuta un *Delete Cascade* masivo y silente que destruiría miles de boletas de clientes y ventas conectadas a esa habitación.

**Solución Implementada:** 
- Nivel Controlador: La primera barrera, bloquea en caliente la solicitud (`RoomController@destroy`) si la habitación tiene una estadía activa o reserva pagada futura.
- Nivel Base de Datos: El foreign key en las migraciones de transacciones y estadías se alteró a `$table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();`. 
- **Resultado:** Una habitación sin operaciones activas *puede* ser eliminada. El motor "suelta la mano" de las estadías pasadas fijándolas en `NULL` de manera sana. Gracias a la técnica de "Snapshotting", el texto visual de esas estadías (`room_number_snapshot`) jamás desaparece, manteniendo el recibo fiscal intacto.

## 3. Independencia de Comprobantes vs Estadías (Técnica: Modelos Mutables Externos)

**Problema:** ¿Cuál es la función de *Anular un comprobante* cuando ya la *Estadía* fue cerrada en sistema y bloqueada matemáticamente? Si hay error de tipeo en la razón social de la SUNAT, un documento bloqueado no se puede modificar.

**Solución Implementada:**
- Se acopló el Modelo `Receipt` separándolo lógicamente de la base intocable de la "permanencia del huésped".
- **Comportamiento:** Si un cliente se equivocó de RUC, la *Estadía* del hotel queda totalmente congelada y sellada en caja. Pero el *Administrador* puede cambiar el estatus exclusivo de esa Factura a `Annulled`, y re-emitir cuantas facturas correctas necesite llenando el formulario aislado. Generando correlación contable perfecta en avance para SUNAT (F001-2) mientras el resto de contabilidad perdura sin inmutarse de los errores tipográficos.

## 4. Filtración Estricta de Accesos (Técnica: Middleware Injection)

**Problema:** Muchos sistemas cometen la falla de simplemente ocultar el botón en la barra lateral con un comando `@if($usuario == Admin)` si no quieres que el rol recepcionista vea reportes fiscales, dejándolo completamente inútil frente un atacante inyectando la ruta web manual.

**Solución Implementada:** 
- Reubicación técnica en `routes/web.php` forzando todos los endpoints sensibles y POST/PATCH de los ajustes dentro de un grupo sellado por `Route::middleware('role:admin')`. 
- **Resultado:** Se descarta el concepto "seguridad por oscuridad". A nivel profundo HTTP, cualquier petición al sistema devuelve un Error 403 (Forbidden Access) blindado antes de cruzar la conexión a la base de datos si el Token de sesión no es dueño absoluto.

## 5. Prevención de Ruptura por Parámetros Huérfanos (Técnica: Strict Null Coalescing)

**Problema:** En el afán de remover variables escritas en el código de programador (hardcode) del generador de PDF's A3 o boletas fiscales, una falla del administrador (ej. dejar el RUC en blanco) podía hacer crashear toda la solicitud de renderizados generando pantallas blancas de fallas.

**Solución Implementada:** 
- Blindaje visual mediante operadores `?? ""` en todos los puntos críticos del front, de forma que aunque el administrador desconfigure algo severamente desde el panel central de base de datos de configuraciones, la plataforma jamás generará pantallas con `Fatals`.

## 6. Lógica de Solapamiento Matemático (Técnica: Normalización Horaria Dinámica)

**Problema:** Un huésped hace Check-out el `04/04` a mediodía de la Habitación 101. Más tarde ese mismo día, un nuevo cliente quiere hacer Check-in en la Habitación 101 el `04/04`. El motor SQL básico al comparar el rango de "Fechas" asume un solapamiento (Overlap Conflict) porque para el motor `04/04 = 04/04` generando disponibilidad bloqueada todo el día.

**Solución Implementada:**
- El `AvailabilityService` (Núcleo central de disponibilidad) fue rediseñado interceptando agresivamente las fechas de las reservas puras (`Y-m-d`). En milisegundos, parsea la variable y la concatena con el "Horario de Check-in Default" que el administrador defina en los Ajustes (ej. `14:00:00`) y con el "Horario de Check-out" (ej. `12:00:00`).
- **Resultado:** El motor SQL ahora compara `04/04 12:00` (Salida antigua) > `04/04 14:00` (Entrada nueva). Esto da `Falso` para cruce de ocupación. Liberando logísticamente la habitación el mismo día manteniendo la coherencia estricta de calendarios.

## 7. Escudos Operacionales Básicos y Excepciones Categóricas

Finalmente, el backend tiene un juego de defensas arquitectónicas construidas para evitar errores humanos en la recepción de un Hostal a las 3 AM:

- **Escudo de Inventario (Throw On Negative Stock):** El controlador previene cruzar saldos negativos. Si quedan 2 gaseosas InkaCola, el sistema detiene con intercepción dura una petición `POST` de un intento de consumo por más de la capacidad mediante el controlador interceptando y rebotando.
- **Escudo de Cierre (Strict Final Balance):** En `StayService@checkout`, si `$stay->balance() > 0`, lanza `Exception`, forzando a congelar la habitación hasta que pague su deuda pendiente de Inka Colas. Evita fugas millonarias a lo largo del año.
- **Caja Ciega Enlazada:** Al vender algo `store(Request)`, si no hay un turno de `CashRegister` insertado ese día o fue cerrado, la venta se auto-anula. Permite tener certeza real de responsabilidad cajero-venta.
- **Bloqueo Físico de Check-In:** Si la habitación reservada se encuentra en estatus de `cleaning` (Limpieza) o `maintenance`, el `StayService@checkIn` rebotará intentando forzar el Check-in. Se **OBLIGA** a la Recepcionista a verificar que operarios limpiaron cuarto y marcarlo a "Disponible" manualmente antes de entregar llaves falsas al huésped.

## 8. Centralización de Historiales Abiertos (Técnica: Smart Closure Tracking)

**Problema:** Antiguamente existía un botón rápido de "Mantenimiento" que mutaba la tabla de Habitaciones (`status = maintenance`). Esto generaba estados ciegos sin motivo explicativo, y no existían para el bloqueador futuro (`AvailabilityService`) ya que escapaban del calendario y nadie sabía cuándo finalizarían. Peor aún, al reparar la habitación, apretar "Disponible" ignoraba el historial dejando un récord corrupto.

**Solución Implementada:**
- Se eliminó la mutación rápida. El mantenimiento se unificó como un modelo documental de base de datos (`RoomMaintenance`) con `start_date` obligatorio y un `end_date` estrictamente convertido a `Nullable()`.
- **Mantenimiento Indefinido:** Al crear un mantenimiento sin fecha final, el motor infiere "Infinito" y bloquea todos los calendarios perpetuamente hacia adelante mediante un condicional dinámico: `->where(fn($q) => $q->whereNull('end_date') ->orWhere(...) )`.
- **Auto-cierre:** Cuando un recepcionista detecta que la habitación ya fue aseada/reparada y pulsa "Finalizar Mantenimiento" (desde el Dashboard general), el sistema intercepta que el estado saldrá de "maintenance". En milisegundos, el controlador hace una cacería de expedientes: busca registros abiertos que carezcan de fecha final (NULL) o cuyas fechas aún estén en el futuro activo, e inyecta la fecha microscópica exacta de conclusión (`now()`). Sincronizando la realidad física con bases de datos sólidas.

## 9. Renderizado de Matrices Estáticas Extensas (Técnica: CSS Scope Containment)

**Problema:** Al intentar renderizar todo el calendario de reservas (con cruces de ocupación en base a fechas a lo largo de un mes), el motor lograba dibujar los 31 días. Sin embargo, la matriz gigante generada desbordaba o fracturaba las barras laterales (Sidebar) en pantallas chicas, haciendo inusable el software en monitores pequeños.

**Solución Implementada:**
- A nivel arquitectónico de interfaz (UI), no se debe aplastar la información; en vez de eso, se aisló el problema en una celda contenida o caja de arena.
- Se implementaron las exclusiones de renderizado estrictas: `min-width: 0`, `overflow-x: hidden` a nivel de variables anidadas altas (`.main-content`) que cortaban la propagación de rupturas, y un wrapper de `.calendar-table-container` enfocado a tener Scroll X independiente.
- **Resultado:** La columna principal ("Habitación 100, 200, 300...") quedó estática como un candado, mientras los meses son arrastrables infinitamente en horizontal en cualquier tablet/celular/computadora, sin destruir una sola molécula de la Sidebar ni componentes hermanos del Layout principal.



# Decisión Técnica 12: Sistema Preventivo de Alertas Híbrido


## Contexto
El hotel requiere un sistema robusto para evitar que el personal olvide tareas críticas o cometa fraudes omitiendo ingresos. La solución requerida no podía depender obligatoriamente de Cronjobs en el servidor, debido a configuraciones de despliegue en entornos compartidos o locales.

## Decisión
Se implementó un patrón de **Alertas Híbrido** en 2 capas:

### 1. Alertas Persistentes (Eventos Reactivos)
Alertas generadas usando `Alert::create()` que quedan guardadas en la Base de Datos hasta que el Gerente las marca como leídas.

*   **Descuadre de Caja:** Inyectado en `CashRegisterController@close`. Genera evento CRÍTICO si es faltante o WARNING si es sobrante de la caja chica de cada turno.
*   **Stock Bajo o Agotado:** Inyectado en `SaleController@store`. Verifica el stock residual después de vender un producto de la tienda y avisa inmediatamente si el stock `<= 5`. Evita redundancia comprobando si ya existe una alerta activa para ese mismo producto.
*   **Anulación de Comprobantes:** Inyectado en `ReceiptController`. Cuando alguien usa el botón de anular Boletas o Facturas, el sistema emite alerta para ser auditada por el Gerente.

### 2. Alertas Dinámicas (Bloqueantes en Tiempo Real)
Alertas que no se guardan en BD, sino que se renderizan calculando el estado del hotel en el mismo momento que se abre la pestaña de *Alertas*. No pueden descartarse ni se borran sino hasta que el recepcionista resuelva la situación obligatoriamente.

*   **Check-outs Vencidos:** Busca estadías Activas donde `estimated_checkout_at` ya pasó en el tiempo actual. Obliga a forzar un Check-out y cierre del cuarto.
*   **Limpieza Atrasada:** Busca habitaciones en estado de `limpieza` donde su hora de ingreso superó las **3 horas** (Tolerancia definida con el CEO local). Sugiere intervenir para no perder oportunidades de venta de mostrador.
*   **Reservas "No-Show" (Fantasmas):** Reservas confirmadas donde la fecha de inicio corresponde a **días pasados**. Obliga al administrador a Cancelarla forzosamente apretando un botón rojo en la misma vista de Alertas para limpiar el Calendario de cuartos.

## Consecuencias
*   **Positivas:** El administrador tiene una visión 360° en tiempo real sobre retrasos del personal u olvidos (como reservar sin que el visitante llegue). Las alertas de fraude de comprobantes cuidan la integridad financiera. 
*   **Negativas / Limitaciones:** Las Alertas Dinámicas dependen del cálculo en tiempo real, lo que requerirá de `paginate()` en escenarios extremadamente irreales (cientos de cuartos estancados). Para el volumen de un Hostal, su desempeño es sub-milisegundo.


---

