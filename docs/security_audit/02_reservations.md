# Auditoría de Seguridad Arquitectónica: Módulo de Reservas

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Análisis de escenarios críticos, condiciones de carrera y salvaguardas estructurales.

## Escenario 1: Concurrencia Destructiva ("Double-Booking / Overbooking Race Condition")
**Descripción:** Dos clientes llaman a dos recepcionistas diferentes al mismo tiempo. Los dos recepcionistas seleccionan la "Suite 401" para las mismas fechas y hacen clic en "Guardar y Confirmar" exactamente en el mismo milisegundo temporal.
**Solución Arquitectónica Implementada:**
* **Candados Pesimistas de Base de Datos:** Dentro del ciclo `createReservations()`, el comando nativo `Room::lockForUpdate()->findOrFail()` ha sido ejecutado envolviendo la Transacción. Cuando el recepcionista "A" inicia la escritura, el recepcionista "B" quedará en un limbo congelado por milisegundos. Cuando "A" termina de reclamar libremente, al tocarle el turno a "B" el motor gritará que las fechas ya no coinciden. 0% de probabilidades de vender el mismo cuarto dos veces.

## Escenario 2: "Fuga de Anticipos" (Robo Silencioso)
**Descripción:** Un huésped abona S/ 150 para asegurar su reserva. Luego, un integrante malintencionado del staff cancela la reserva y la desaparece alegando "el usuario no vino", pero nadie audita dónde quedaron los 150 Soles registrados.
**Solución Arquitectónica Implementada:**
* Prevención Lógica: `ReservationService@cancelReservation` corre el evaluador `$reservation->totalPaid() > 0`. Si se intenta cancelar una reserva con billetes adjudicados en la caja registradora virtual, la API arroja una Excepción que paraliza el panel visual con un rojo punzante. Te obligará operativamente a ejecutar una Devolución (*Refund*) para sacar el dinero antes de permitirte cancelar.

## Escenario 3: Transferencia Contable "Drift"
**Descripción:** Cuando el huésped llega de forma presencial (Check-in), convertimos su "Reserva Virtual" a una "Estadía Física". El huésped había adelantado dinero a la cuenta "Reserva", pero ahora facturaremos sobre la cuenta "Estadía", duplicando o ignorando los balances pasados.
**Solución Arquitectónica Implementada:**
* Metamorfosis Polimórfica Ciega: Al dispararse el `convertToStay`, el sistema no emite nuevos billetes fúnebres ni dobles copias. Apunta directamente a los registros de `CashMovement` pertenecientes a la Reserva ID antigua, y cambia su dueñidad (`payable_type => App\Models\Stay::class`, `payable_id => nuevo ID`). El dinero salta de cuenta en el aire limpiamente. Mantenimiento de contabilidad exacta y neta.
