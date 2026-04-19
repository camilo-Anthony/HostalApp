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

