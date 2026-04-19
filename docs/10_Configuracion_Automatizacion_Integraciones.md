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

