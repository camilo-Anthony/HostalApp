# Auditoría de Seguridad Arquitectónica: Módulo de Estadías y Facturación Financiera

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Análisis de escenarios críticos, condiciones de carrera y salvaguardas estructurales.

## Escenario 1: La "Cárcel" de Deudas e Inflación Global
**Descripción:** Un huésped se aloja por 10 días pagando S/ 50. Al día 5, el gobierno sube los impuestos y el hotelero cambia el precio matriz de la habitación base a S/ 80. Las noches futuras a cobrar mutan para el huésped, creándole deuda fantasma.
**Solución Arquitectónica Implementada:**
* **Instantánea Fija Económica (`price_per_night` Snapshotting):** El módulo no invoca la relación dinámica `Stay->room->price_per_night`. Al nacer, toma una foto del catálogo de compra (`price_per_night` aislado nativo en `stays`). Con esto, las deudas se asilan ante impactos inflacionarios de mitad de mes. El contrato se respeta tal como se ofreció de origen.

## Escenario 2: Parada Mortal Transaccional (La trampa contable del Checkout Temprano)
**Descripción:** El huésped pre-paga todo 10 días. Sufre una emergencia el día 3. Pide reducir días e irse. El sistema recalcula la deuda y muestra **Excedente S/ -350 a su favor**. El Checkout es un muro de validación que dice `balance == 0`. Como el balance es negativo, la recepción no puede darle de alta el Check-out, atrapando al cuarto en modo 'Occupied' ad eternum.
**Solución Arquitectónica Implementada:**
* **Escape Seguro de Reembolsos Reales (RegisterRefund):** Se construyó una infraestructura profunda donde al detectar Excedentes Dinámicos, el formulario invierte lógicas. Obliga al recepcionista a desembolsar un billete a favor del cliente procesando un `$cashService->registerRefund()`. Al ser un tipo de dato `expense / refund`, extrae el dinero del `cash_register_total`, cuadra la caja física del usuario para que nadie pierda, resetea el `$stay->balance()` a monto 0 estricto y desbloquea limpiamente la compuerta de Checkout.

## Escenario 3: La Púa Temporal Abierta en Modificaciones
**Descripción:** Un huésped extiende sus días en la habitación, pisándole las fechas a otra reserva que iba a entrar más tarde ese mismo fin de semana.
**Solución Arquitectónica Implementada:**
* Validado de Motor Transversal: `StayService@extendStay` no aplica un update a ciegas. Obliga a someter la nueva fecha a examen con `AvailabilityService->isAvailable()`. Actuará preventivamente y cerrará la calle en banda si la prolongación interfiere sobre reservas existentes. Todo quedará trackeado inmutablemente por control en la tabla `stay_extensions`.
