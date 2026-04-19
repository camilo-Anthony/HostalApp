# GUÍA DE EXPOSICIÓN: FLUJOGRAMAS ALGORÍTMICOS FUNDAMENTALES

En tu sustentación, el jurado no querrá ver el código completo línea por línea. Querrán que expliques (utilizando diagramas de flujo) "la magia" detrás de los problemas complejos. 
Toma los siguientes 3 textos explicativos y pásalos a diagramas gráficos en tus diapositivas:

## 1. Algoritmo Fundamental: Cálculo Transaccional de Disponibilidad (`AvailabilityService`)

*(El objetivo principal del negocio: Determinar matemáticamente qué cuartos están libres)*

**Algoritmo secuencial paso a paso:**
1.  **Entrada (Request):** El Recepcionista solicita cuartos desde Fecha A (`$from`) a Fecha B (`$to`).
2.  **Paso 1 (Normalización Temporal):** El algoritmo transforma las fechas estáticas a *Timestamps completos*. El Día A se le asocia la hora de "Check-in General" (ej: `14:00:00`) y al Día B la hora de "Check-out General" (ej. `12:00:00`).
3.  **Paso 2 (Escaneo de Operaciones Centrales):** El sistema escanea en la tabla de `Stays` (Huéspedes adentro) y `Reservations` (Proyecciones).
4.  **Paso 3 (Validación de Sobre-Alojamiento Temporal):** La fórmula mágica SQL de validación busca: *¿Existe algún registro cuyo ingreso sea numéricamente inferior a la salida del Solicitante, Y cuya salida sea numéricamente superior al Ingreso del Solicitante?*
5.  **Paso 4 (Escáner de Obra Civil):** Revisa el historial de `RoomMaintenances`. Busca si existe obra civil cruzada o peor aún, expedientes con `end_date = NULL` (bloqueo infinito) que empiecen antes de la Fecha B que pide el Recepcionista.
6.  **Salida (Response):** Si los Pasos 3 y 4 devuelven registros (`Count() > 0`), se declara ocupada o se oculta del frontend. Si devuelven CERO colisiones, se declara Disponible para Venta.

## 2. Flujograma: Seguridad Estricta de Check-Out y Saldo de Ceros

*(El objetivo operativo: Impedir que huéspedes se vayan sin pagar sus consumos misceláneos)*

**Algoritmo de Fuga (Check-out Gate):**
1.  **Entrada:** Recepcionista pulsa el botón "Check-out" y envía el ID de Estadía (`stay_id`).
2.  **Evaluación A (Búsqueda Inicial):** El controlador consulta estadía en la BD. Si está borrada, cancelada, o ya fue cerrada, revira Error HTTP 404.
3.  **Evaluación B (Sumatoria de Cargos):** Algoritmo suma (`PricePerNight` * Noches transcurridas) + Compras ligadas en `Tienda Interna` a esa cuenta.
4.  **Evaluación C (Análisis Polimórfico de Abonos):** Algoritmo revisa `Payments` y suma el total del flujo de dinero ingresado en partes perteneciente a ese huesped.
5.  **Punto Crítico (Excepción Strict Final Balance):** Si (Cargos - Pagos) `> 0`. El controlador detiene abruptamente de mutar la tabla de Cuartos. Se renderiza un Flash Message indicando "Existe Deuda: Pagar".
6.  **Transacción de Cierre (Output):** Si (Cargos - Pagos = 0), el sistema actualiza *Status* de cuarto a "Cleaning" (Limpieza), estampa campo `checkout_real` con un *CarbonTimestamp de este segundo exacto*, emite la estampa oficial (Recibo). 

## 3. Flujograma Analítico: Smart Closure Tracking (Finalización Lógica)

*(Objetivo Preventivo: Cancelar una avería de cuarto sin arruinar historiales)*

**Algoritmo Correctivo de Aseo/Mecánica:**
1.  **Entrada:** Operario indica desde el Dashboard "Finalizar Mantenimiento" (Habitación lista).
2.  **Verificación Previa:** El sistema cruza y valida que el estatus actual de esa habitación esté marcado internamente en BD como estanco (`maintenance`).
3.  **Cacería de Expedientes Huérfanos:** El controlador (en vez de hacer un Update ciego) interroga el modelo: *«Buscar todos mis expedientes de obras mecánicas ('RoomMaintenance') para esta habitación donde "Fecha Cierre" (end_date) sea NULL (Estatus Indefinido).»*
4.  **Aplicación Temporal de Sello Estático:** Localizado el expediente, inyecta la función `now()` (reloj atómico del servidor) reemplazando la columna NULL.
5.  **Liberación Material:** Al cerrarse contablemente la tabla, la habitación cambia en el nivel superficial de la recepción a `'available'` para su renta inmediata, archivando históricamente qué empleado la habilitó y en qué milisegundo exacto la avería fue neutralizada.
