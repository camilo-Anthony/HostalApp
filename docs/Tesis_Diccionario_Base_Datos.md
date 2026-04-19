# GUÍA DE EXPOSICIÓN: ESTRUCTURA Y DICCIONARIO DE BASE DE DATOS (MODELO RELACIONAL)

Esta guía explica conceptualmente las decisiones estructurales del modelo Entidad-Relación (ER) para sustentar frente al jurado. Enfócate en demostrar cómo los vínculos previenen inconsistencias lógicas.

## 1. Núcleo Físico (Entidades Inmutables vs Mutables)

El motor de base de datos discrimina elementos permanentes de elementos transaccionales.

*   `users`: Tabla central de Autenticación y Autorización (RBAC). Todo movimiento financiero requiere rastrear a qué ID de usuario (Auditor) pertenece.
*   `rooms`: Entidad estructural primaria del inmueble. 
    *   **Punto clave para el jurado:** El campo `status` (*available, maintenance, cleaning, occupied*) no es el "dueño absoluto" de la verdad, sino un **proxy superficial estático** para el estado del cuarto "este segundo exacto". La disponibilidad del software en el futuro NO mira esta columna, evalúa mediante joins las tablas de ocupación futura.

## 2. Bloques Operativos Longitudinales (Transacciones en el Tiempo)

Estas entidades manejan "períodos de tiempo". Aquí rige la regla de **Normalización de Solapamiento Temporal** e **Inmutabilidad Financiera (Snapshotting)**.

*   `reservations`: Intenciones de alquiler futuras. 
    *   Campos Clave: `start_date`, `end_date`, `room_number_snapshot` (Si la habitación 101 se remodela y ahora se llama "Suite A", el recibo antiguo permanece como 101), `price_per_night` (capturado al segundo exacto de la inserción, bloqueando la inflación).
    *   **Restricción Estructural:** Su ForeignKey `room_id` fue instruida con la directiva `NullOnDelete()` para no destruir en cascada reservas si se da de baja una habitación a nivel SQL.
*   `stays`: Estadías (huéspedes que ya ingresaron). 
    *   Campos Diferenciales Claves: `actual_checkin_at`, `estimated_checkout_at`, y `actual_checkout_at`. La divergencia entre tiempo "estimado" y "real" permite al sistema operar Alertas de Check-Outs vencidos bloqueando el cuarto si el huésped se queda dormido más allá de su límite.
*   `room_maintenances`: Historial formal de bloqueos mecánicos del recinto. 
    *   Implementa cierre preventivo indefinido. Su columna `end_date` soporta `NULL`. Cuando es nula, el sistema computa (hace un Join) hacia "el infinito temporal", bloqueando a la habitación de aparecer en listas hasta que la administración envíe la estampa de tiempo resolutiva.

## 3. Bloques Fiduciarios y Polimorfismo

El sistema económico está disociado del modelo de camas para garantizar la conciliación fiscal con la "Caja Diaria".

*   `payments`: Eje monetario transaccional. En lugar de tablas dedicadas (`stay_payments`, `reserva_payments`, `tienda_payments`), utiliza un modelo **RELACIONAL POLIMÓRFICO**.
    *   Campos: `payable_id` (El ID correspondiente de lo que se paga), `payable_type` (Clase de objeto que solicita el pago, ej: `App\Models\Stay`).
    *   **Justificación para Jurado:** Este modelo ahorra escaneos a múltiples sub-tablas reduciendo carga al procesador. El Dashboard solo ejecuta `SUM(amount)` para obtener la ganancia bruta del turno actual independientemente de si proviene de vender botellas de agua o alquilar suites presidenciales.
*   `cash_registers` (Caja Diaria): Opera como una barrera restrictiva (Gate). Ningún registro en `payments` es válido o guardado en el sistema a nivel controlador si no existe un `CashRegister` abierto en estatus *"Active"*. Proporciona absoluta certeza contable al final del turno cruzando saldos esperados vs reales.
*   `expenses`: Control independiente de pasivos y salidas fiduciarias, que restan el balance neto de la Caja Diaria para un cálculo utilitario bruto preciso al cierre corporativo.
