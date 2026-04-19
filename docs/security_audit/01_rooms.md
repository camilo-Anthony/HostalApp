# Auditoría de Seguridad Arquitectónica: Módulo de Habitaciones

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Análisis de escenarios críticos, condiciones de carrera y salvaguardas estructurales.

## Escenario 1: Borrado Destructivo ("The Cascade Delete Trap")
**Descripción:** Un administrador o ataque malintencionado intenta eliminar físicamente una habitación (ej. "Hab 304") que tiene un historial de hace dos años. En sistemas frágiles, esto causaría un *Cascade Delete* barriendo con pagos, recibos de SUNAT y auditorías vinculadas a esa ID.
**Solución Arquitectónica Implementada:**
1. **Prevención de UX:** Inexistencia de botones "Eliminar" en el flujo visual regular.
2. **Prevención Operativa:** El método `destroy()` de la API ejecuta `$room->hasActiveOperations()`, rechazando la orden si la habitación está con clientes o reservada.
3. **Cuerda de Vida Financiera:** Si una inyección SQL/Directa fuerza el borrado de la ID, la migración tiene la regla `onDelete('set null')`. Los recibos pasados no se autodestruyen y la factura sobrevive gracias a la dependencia del campo inmutable `room_number_snapshot` anclado históricamente en `stays`.

## Escenario 2: Sobre-escritura Operativa (Alteración Ilegal de Estados)
**Descripción:** Un recepcionista selecciona manualmente la habitación y fuerza el cambio de estado de "Ocupada" a "Limpieza" a través del panel de edición de cuartos saltándose el proceso de Check-Out contable.
**Solución Arquitectónica Implementada:**
* Bloqueo Duro en Controlador: En `RoomController@updateStatus`, si `$old === 'occupied'`, el sistema rechaza la interrupción manual (`back()->with('error', 'No puede alterar...')`). Obligamos a que el único mecanismo lícito para desocupar la habitación sea cuadrar las finanzas cerrándolas en $0 en el módulo de Estadías.

## Escenario 3: Intersección Fantasma por Mantenimiento
**Descripción:** Se programa un mantenimiento (ej. Cortocircuito de fontanería) en fechas donde ya hay un huésped futuro confirmado en la agenda.
**Solución Arquitectónica Implementada:**
* Escaneo Predictivo de Futuros: `RoomController@storeMaintenance` consulta profundamente a la única fuente de verdad (`AvailabilityService`). Si hay choque de placas tectónicas entre el Mantenimiento y una Reserva Confirmada a futuro, el sistema abortará el guardado del mantenimiento obligando al encargado a re-acomodar logísticamente al cliente futuro.
