# Auditoría de Seguridad Arquitectónica: Insecure Direct Object Reference (IDOR) & State Transition Bypass

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Análisis de vulnerabilidades de Capa de Transporte (HTTP) y Bypass de Lógica de Estados en Controladores.

## Escenario Crítico: Resurrección de Estadías Muertas (IDOR en StayController)
**Descripción:** La capa visual (UI) ocultaba inteligentemente los botones de "Agregar Pago" o "Extender" para estadías que ya habían finalizado. Sin embargo, un atacante interno o un cajero usando herramientas como Postman podría enviar una petición HTTP POST directa a `/stays/14/extend` (donde la Estadía #14 finalizó hace un año). Si el controlador procesaba esto a ciegas, el atacante podía alterar fechas históricas o adjuntar pagos ilegítimos en el turno actual vinculándolos a clientes del pasado (lavado de caja chica).
**Solución Arquitectónica Implementada:**
* **Firewall de Estado Activo:** Se acopló una validación estricta al inicio de los métodos críticos `extend` y `addPayment` en `StayController`:
```php
if ($stay->status !== 'active') {
    return back()->with('error', 'Acción denegada: La estadía no se encuentra activa.');
}
```
Con este seguro, cualquier inyección de orden extemporánea choca contra una pared matemática y es rebotada automáticamente, protegiendo la inmutabilidad de la historia contable.

## Escenario Crítico: Inyección de Deudas Póstumas (IDOR en SaleController)
**Descripción:** Al intentar cargar el pago de un refresco a una habitación (`room_charge`), el validador original se conformaba con saber que la ID de la estadía provista en el combo-box existía en la base de datos (`exists:stays,id`). Si un usuario malintencionado inyectaba mediante HTML el ID de una estadía cerrada hace meses, el sistema procesaba exitosamente la venta e inyectaba misteriosamente S/ 5 de deuda al histórico de un pasajero antiguo.
**Solución Arquitectónica Implementada:**
* **Validación Compuesta de Base de Datos (Rule::exists):** El Request de Laravel fue elevado de nivel. Se insertó una directiva condicional profunda en la validación que, al contrastar la base de datos, exige que simultáneamente la estadía exista AND (`where`) tenga `status = 'active'`.
```php
'stay_id' => [
    'nullable',
    'required_if:type,room_charge',
    \Illuminate\Validation\Rule::exists('stays', 'id')->where(function ($query) {
        $query->where('status', 'active');
    }),
],
```
Esto asegura en la puerta de entrada (antes incluso de tocar el `SaleService`) que cualquier transacción de Kiosko a Cuentas Antiguas sea purgada estructuralmente del flujo.
