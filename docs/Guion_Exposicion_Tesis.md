# GUIÓN EXACTO DE SUSTENTACIÓN PASO A PASO (CON REFERENCIAS CRUZADAS)

Este es el libreto de tu exposición organizado lógicamente en tiempo. Adicionalmente, cada sección tiene una referencia [📌 **Revisa:**] para que sepas qué repasar si te hacen repreguntas o si necesitas recordar por qué dices esa frase.

---

## 1. Saludo y Planteamiento del Problema (Minutos 1-3)

**Qué decir en tu Expo:**
"Buenos días miembros del Jurado. Hoy presento la plataforma 'HostalApp', un Sistema Transaccional asíncrono para la Gestión Administrativa Hotelera. 
Los sistemas estándar fracasan porque dependen de 'apretar un botón' para dejar una habitación disponible, lo que genera estados ciegos o choques de reservas. Otro gran problema en la industria hotelera es la pérdida de información contable ante inflaciones o cuando se despiden empleados. HostalApp no fue construido como un 'guardador de formularios', fue construido como un motor de prevención arquitectónica que blinda la integridad financiera, previene deudas fantasma y proyecta calendarios mediante cálculo de solapamiento puro."

> [📌 **Revisa para estudiar:** `01_Arquitectura_y_Desarrollo.md` y `Sustento_Tesis_Arquitectura.md` - Capítulo 1: Introducción.]

## 2. La Capa de Negocio y Arquitectura Base (Minutos 3-5)

**Qué decir en tu Expo:**
"A nivel estructural, propongo un monolito manejado bajo el patrón Modelo-Vista-Controlador (MVC) desarrollado en Laravel. Sin embargo, no dejé la matemática atrapada dentro de los controladores. Para asegurar una alta reutilización, le incorporé una Capa de Servicios (*Service Layer*). De este modo, si en un futuro integramos una facturadora rápida en el celular o un chatbot, esas integraciones pueden invocar exactamente las mismas reglas estrictas que mi backend web porque toda la matemática fuerte ocurre independientemente en el núcleo interno."

> [📌 **Revisa para estudiar:** Tu archivo `app/Services/AvailabilityService.php` y `Sustento_Tesis_Arquitectura.md` (Capítulo 3).]

## 3. El Corazón del Sistema: La "Magia" de la Disponibilidad (Minutos 5-9)

*(Aquí puedes mostrar la diapositiva visual con el Flujograma de disponibilidad)*

**Qué decir en tu Expo:**
"A diferencia de sistemas que dependen de que un cuarto esté simplemente marcado como 'Ocupado' o 'Disponible', el corazón de mi arquitectura radica en calcular proyecciones matemáticas usando variables de tiempo y solapamiento continuo. 
Cuando evaluamos la BD, mi **AvailabilityService** hace un escaneo paralelo interceptando tres entidades: Ocupaciones reales (`Stays`), Proyecciones Futuras (`Reservations`), y Bloqueos de Aseo de obra (`RoomMaintenances`). Y no solo eso, utilicé **Normalizaciones Horarias Dinámicas**: donde la hora de salida a mediodía de un huésped no entra en conflicto o colisión SQL con otro que ingrese a las 2 de la tarde ese mismo día. A esto, le añadimos *Smart Closure Tracking* para que averías severas sin fecha de arreglo bloqueen logísticamente cuartos hasta su estampa de reparación atómica."

> [📌 **Revisa para estudiar:** `Tesis_Flujogramas_Fundamentales.md` (Punto 1 y 3) y `Tesis_Preguntas_Jurado_y_Defensa.md` (Preguntas 3 y 4).]

## 4. Inmutabilidad y Trazabilidad Transaccional del Recibo Fiduciario (Minutos 9-13)

**Qué decir en tu Expo:**
"Como el software debe responder a normas contables (SUNAT), apliqué un patrón arquitectónico llamado **Snapshotting o Inmutabilidad Financiera**. Cuando alguien ingresa, el software toma registro permanente ('en duro') del precio y de la etiqueta ('Habitación Simple Piso 1') que valía ese segundo exacto dentro del registro del huésped temporal. Así, si 8 meses después esa habitación se remodela y cuesta el triple y se le cambia el nombre a 'Suite Presidencial', la contabilidad pasada permanece intacta. 
A su vez, evito la destrucción en cascada mediante directivas SQLite referenciales de borrado nulo condicional (`NullOnDelete()`). Mi caja cuadra de forma perpetua."

> [📌 **Revisa para estudiar:** `Tesis_Diccionario_Base_Datos.md` (Punto 2) y `Sustento_Tesis_Arquitectura.md` (Capítulo 5 - Integridad Referencial).]

## 5. Prevención Operacional de Cobros y Cajas Ciegas (Minutos 13-17)

*(Muestra tu segundo flujograma)*

**Qué decir en tu Expo:**
"Para el recaudo financiero, en lugar de tablas huérfanas usé **Relaciones Polimórficas de Base de Datos**, por lo que alquilar un cuarto o comprar botellas de agua derivan el dinero sobre una única tabla cruzada de Pagos (`Payments`) y aceleran la lectura del CPU para los paneles de administración en el *Dashboard*.
Para evitar el fraude de empleados ('Me olvidé de cobrar' o cobros sin recibo), desarrollé el algoritmo de detención transaccional **Strict Final Balance Closure**: Al apretar 'Finalizar Check Out', se disparan validaciones. Si el abono del cliente versus todo lo que consumió en la tienda no da matemáticamente un Cero Perfecto, el sistema interrumpe todo forzando un Excepción (Flash error). El software inhabilita sacar a un cuarto a limpieza o publicarlo web hasta que el humano salde físicamente el balance monetario en la caja."

> [📌 **Revisa para estudiar:** `Tesis_Flujogramas_Fundamentales.md` (Punto 2: Seguridad Estricta de Check-Out) y `Tesis_Preguntas_Jurado_y_Defensa.md` (Pregunta 9: Huésped Vaciando el Minibar).]

## 6. Conclusión y Defensa Preventiva (Cierre: Minutos 18-20)

**Qué decir en tu Expo:**
"En conclusión, HostalApp no es un repositorio de registros reactivo; cuenta con un enjambre de Alertas Dinámicas por cruces matemáticos (vigilando moras) y automatizaciones en fondo mediante Cronjobs tolerantes a fallos (Eliminando reservas no pagas). Este planteamiento arquitectónico no solo digitaliza el hotel, sino que resuelve fugas pecuniarias de factor humano a nivel estricto del servidor. El software está cimentado y listo para soportar implementaciones posteriores, como APIs interconectables al Estado (SUNAT / RENIEC). Muchas gracias."

> [📌 **Revisa para estudiar:** `Sustento_Tesis_Arquitectura.md` (Capítulo 4) y tus CronJobs de limpieza en `app/Console/Commands/`.]
