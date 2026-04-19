# Auditoría de Seguridad Arquitectónica: Casos Operativos Adicionales (Edge Cases)

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Casos extremos y de usabilidad que se resolvieron durante el análisis de Módulos Centrales.

## Escenario 1: El Colapso de Transacciones Grupales (Group Check-in Fallback)
**Descripción:** Un contingente reserva 5 habitaciones a la vez en Mostrador. La primera y segunda habitación pasan la verificación, pero en los 5 segundos que le tomó al recepcionista, alguien desde Booking o teléfono toma la 3ra habitación.
**Solución Arquitectónica Implementada:**
* Rollback Atómico Inmediato: El servicio de check-in grupal está envuelto en un `DB::transaction()`. Si *una sola habitación* de las 5 falla su disponibilidad o su Lock Pesimista, el insert de las otras 4 revierte a 0 de forma automática y transparente (Rollback). No existen "Registros a Medias". Todo o Nada.

## Escenario 2: Doble Clic Temerario en Emisión SUNAT (Comprobantes Duplicados)
**Descripción:** Una recepcionista con lentitud de internet le da doble clic agresivo o recarga el formulario de "Emitir Comprobante (Factura)" mientras la SUNAT demora en responder. Podría generarle al cliente dos deudas ante la entidad tributaria.
**Solución Arquitectónica Implementada:**
* Bloqueo Pre-Emisivo en Controlador: Tanto en `ReceiptController@create` como en `@store`, el sistema levanta rápidamente la bandera `$stay->receipts()->where('status', 'issued')->first()`. Si detecta tan solo uno, emite y rebota el intento con el mensaje *'Ya existe un comprobante activo'*, salvaguardando al cliente de doble facturación idéntica.

## Escenario 3: La Desviación de Husos Horarios (Timezone Shift Bug en UI)
**Descripción:** Cuando un recepcionista marca un Check-in en la noche (Ej: 11:30 PM), y le piden "Un día", el sumar 24H matemáticamente caía engañosamente en las 11:30 PM de mañana, confundiendo la política de salida de mediodía de los hostales del lado cliente. O si hay cambios de horario de verano, el DatePicker perdía 1 hora.
**Solución Arquitectónica Implementada:**
* Autocálculo de Medio Día (Midday Anchor): El Alpine.js de creación de estadías y reservas se ha reprogramado. Cada vez que detecta un cambio de "Check-in", no suma "24 horas", sino que setea el Checkout al día siguiente forzándolo al **mediodía estricto** (`T12:00:00`), bloqueando las fechas pasadas. Esto elimina confusiones logísticas del personal.

## Escenario 4: Fragmentación de Pagos en Grupos
**Descripción:** Un grupo ocupa 3 habitaciones. Pagan S/ 500 totales en un solo billete, en lugar de caja por caja.
**Solución Arquitectónica Implementada:**
* `StayService` / `ReservationService` utilizan un patrón de bucle de arrastre (*Waterfall payment*). Toma los S/ 500 de `payment_amount` y va pagando o dejando en S/ 0 cada estadía individual una por una hasta que se seca el fondo. Así el dinero sigue entrando "polimórficamente" a las entidades correctas para mantener `totalPaid` preciso para las auditorías.
