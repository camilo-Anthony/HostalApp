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
