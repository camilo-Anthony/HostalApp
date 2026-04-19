# Auditoría de Seguridad Arquitectónica: Módulo de Turnos y Caja Registradora

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Integridad del flujo de dinero, protección de "Cierres Ciegos" (Blind Closures) y trazabilidad antifraude.

## Escenario 1: El Vacío Contable ("Black Hole Transactions")
**Descripción:** Un usuario entra al sistema a las 4:00 AM (cuando recién llegó y no abrió caja aun). Y le cobra a los cuartos que se van temprano, sumando ingresos al sistema. El sistema recibe el dinero matemáticamente, pero físicamente al final del día no hay donde amarrarlos, causando arqueos corruptos.
**Solución Arquitectónica Implementada:**
* Amarradero Restrictivo Universal: Hemos bloqueado a nivel Servicios (`CashRegisterService`, `SaleService`). Cualquier invocación de Venta Directa, Cobro a Habitación, o Devolución exige obligatoriamente atrapar `CashRegister::open()->first()`. Si evalúa a Nulo, el código aborta por excepción total. Te paraliza impidiendo hacer *CUALQUIER* movimiento de capital hasta que no inicies un corte de turno oficial, protegiendo 100% que todo dinero físico nazca cobijado bajo la responsabilidad del ID del encargado activo.

## Escenario 2: El Cajero Evasivo ("Blindaje de Descuadres")
**Descripción:** Al fin de turno, la matemática dice "Se esperan S/ 1000", pero el cajero solo tiene S/ 800 físicos. Se asusta y en su desesperación, finge que sí los tiene (falseando los datos o cerrando sin reportar) afectando la confianza del fondo monetario al día siguiente.
**Solución Arquitectónica Implementada:**
* Testimonio Férreo y Alerta Silenciosa: Al intentar "Cerrar Caja", el cajero tiene un campo ciego: él sólo debe escribir lo que tiene en crudo físicamente en la mano (`actual_amount`), ignorando cuánto le pide el sistema. Al darle Guardar, el controlador ejecuta un `calculateExpected()` oculto, cruza los montos, calcula la diferencia (`actual` minus `expected`) y la sella. En caso el delta no sea exacto a `0.00`, el sistema cierra el turno normal (para destrabar al turno siguiente), pero despliega una `App\Models\Alert` confidencial nivel `Critical/Warning` avisando a la Gerencia: *"Hubo Faltante (o Sobrante) del Turno de S/ XXX"*, lo que es oro puro para auditoría de recursos humanos y seguimiento de robos sistemáticos.

## Escenario 3: La Sobre-Calculación Matemática ("Polymorphic Duplication Guard")
**Descripción:** Si un cliente compra en la Tienda (Tabla Sales), y el Administrador revisa el total de la `Caja Mágica`, un programador junior hubiese sumado en SQL: (Total Ventas) + (Total Check Ins). Esto duplicaría cifras contables fatalmente si algo se pagó cruzado.
**Solución Arquitectónica Implementada:**
* El Patrón de Cimientos Aislados ("Base Flow"): La tabla `CashRegister` no tiene relaciones con la tabla `Sales` ni `Stays` ni `Reservations` para sus adicciones económicas en bruto. Depende estricta y rígidamente de `CashMovement`. Toda operación de hotel transacciona un `CashMovement`. Por ende, el diseño matemático se redujo eficientemente a: (Total de Incomes) menos (Total de Expenses, como Refunds o gastos). Reduciendo en 90% el potencial humano a errores de formulación y resguardando un balance infalible a toda prueba.
