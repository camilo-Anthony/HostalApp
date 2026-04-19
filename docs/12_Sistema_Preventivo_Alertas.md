# Decisión Técnica 12: Sistema Preventivo de Alertas Híbrido

**Fecha:** 2026-04-04
**Módulo:** Alertas y Cajas

## Contexto
El hotel requiere un sistema robusto para evitar que el personal olvide tareas críticas o cometa fraudes omitiendo ingresos. La solución requerida no podía depender obligatoriamente de Cronjobs en el servidor, debido a configuraciones de despliegue en entornos compartidos o locales.

## Decisión
Se implementó un patrón de **Alertas Híbrido** en 2 capas:

### 1. Alertas Persistentes (Eventos Reactivos)
Alertas generadas usando `Alert::create()` que quedan guardadas en la Base de Datos hasta que el Gerente las marca como leídas.

*   **Descuadre de Caja:** Inyectado en `CashRegisterController@close`. Genera evento CRÍTICO si es faltante o WARNING si es sobrante de la caja chica de cada turno.
*   **Stock Bajo o Agotado:** Inyectado en `SaleController@store`. Verifica el stock residual después de vender un producto de la tienda y avisa inmediatamente si el stock `<= 5`. Evita redundancia comprobando si ya existe una alerta activa para ese mismo producto.
*   **Anulación de Comprobantes:** Inyectado en `ReceiptController`. Cuando alguien usa el botón de anular Boletas o Facturas, el sistema emite alerta para ser auditada por el Gerente.

### 2. Alertas Dinámicas (Bloqueantes en Tiempo Real)
Alertas que no se guardan en BD, sino que se renderizan calculando el estado del hotel en el mismo momento que se abre la pestaña de *Alertas*. No pueden descartarse ni se borran sino hasta que el recepcionista resuelva la situación obligatoriamente.

*   **Check-outs Vencidos:** Busca estadías Activas donde `estimated_checkout_at` ya pasó en el tiempo actual. Obliga a forzar un Check-out y cierre del cuarto.
*   **Limpieza Atrasada:** Busca habitaciones en estado de `limpieza` donde su hora de ingreso superó las **3 horas** (Tolerancia definida con el CEO local). Sugiere intervenir para no perder oportunidades de venta de mostrador.
*   **Reservas "No-Show" (Fantasmas):** Reservas confirmadas donde la fecha de inicio corresponde a **días pasados**. Obliga al administrador a Cancelarla forzosamente apretando un botón rojo en la misma vista de Alertas para limpiar el Calendario de cuartos.

## Consecuencias
*   **Positivas:** El administrador tiene una visión 360° en tiempo real sobre retrasos del personal u olvidos (como reservar sin que el visitante llegue). Las alertas de fraude de comprobantes cuidan la integridad financiera. 
*   **Negativas / Limitaciones:** Las Alertas Dinámicas dependen del cálculo en tiempo real, lo que requerirá de `paginate()` en escenarios extremadamente irreales (cientos de cuartos estancados). Para el volumen de un Hostal, su desempeño es sub-milisegundo.
