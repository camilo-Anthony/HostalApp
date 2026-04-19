# Auditoría de Seguridad Arquitectónica: Concurrencia de Red y Race Conditions (Caja Diaria)

**Fecha de Auditoría:** Abril 2026
**Objetivo:** Eliminar la vulnerabilidad a inyecciones simultáneas ("Race Conditions") donde el flujo transaccional se cruza a nivel de núcleo de base de datos antes de un cierre logístico.

---

## Escenario 1: Apertura Fantasma (Múltiples Turnos Vivos)
**Descripción:** Como la consulta "Verificar si hay caja abierta" (`CashRegister::open()->exists()`) tomaba microsegundos en evaluarse, si el hostal tiene 2 terminales y ambos dependientes hacían click al mismo instante sincronizado, ambas validaciones pasaban a la vez. Ambos request insertaban la orden, generando dos líneas de `status = 'open'` destruyendo la contabilidad porque las herramientas del sistema invocaban caprichosamente `.first()`.
**Solución Arquitectónica Implementada:**
* Candado Físico (`DB::transaction`): La rutina de Apertura (`open`) ahora engloba la operación en un bloque transaccional atómico estricto con un candado pesimista explícito `lockForUpdate()`. Obligando a que el primer milisegundo de inicio tome resguardo exclusivo a la base de datos hasta terminar, causando que la acción gemela sea repelida con certeza matemática.

## Escenario 2: Evasión de Arqueo (Venta Durante el Cierre)
**Descripción:** El administrador inicia proceso de fin de turno. La Base de datos analiza todos los movimientos y estipula la línea final base (`expected = S/1500`). Una fracción de pulso antes del que el controlador cambie el estado de la caja de Open a Closed. En otra terminal, un usuario cobra una bebida de S/5. 
El Ingreso (`registerIncome`) solía entrar a la fuerza sin hacer preguntas al ser válido. Pero el Cierre reaccionaba empujando la línea `expected` de S/1500 hacia el cierre. 
1500 pasaban al oficialismo. Los cincos soles de la bebida quedaban atrapados permanentemente en la base de datos en una cuenta cerrada no reportada, quebrando el arqueo ciegamente y pareciendo un "Sobrante Ficticio" al día siguiente.
**Solución Arquitectónica Implementada:**
* La Columna Perpendicular de Bloqueo Crud. Todo `registerIncome`, `registerRefund` o `registerExpense` exigen la retención absoluta temporal vía `lockForUpdate()` antes de empujar una moneda. Asimismo, el mecanismo `close()` expropia a la base de datos invocando el bloqueo bajo Transaction mientras extrae las sumas y las archiva. Esta técnica crea "Filas Integrales". La moneda de S/5 tiene la orden de detenerse en seco. Si Cierre agarró el semáforo antes, cierra el turno, el candado se suelta y la operación de S/5 es abortada con la confirmación estructurada: `"No se puede proceder, HostalApp acaba de clausurar la Caja"`. Totalmente inmune, sin dinero espectral perdido.

## Escenario 3: El Error Residual de Base de Datos
**Descripción:** Un cobro interviene 2 tablas a la vez. Actualizar la Estadía a pagada y meter el dinero a la Caja. Si entra el dinero, pero luego hay insuficiencia de memoria arrojando un error; la Estadía se queda debiendo en pantalla, pero en la realidad el dinero apareció en base de datos al no haber Rollback.
**Solución Arquitectónica Implementada:**
* Todo el código descansa integralmente dentro de callbacks `DB::transaction(function() {...});`. Si falla un ápice secundario interno, el dinero "desaparece" y retrocede al tiempo exacto como si nada pasó. Las cuentas contables en el sistema coinciden religiosamente con las visualizaciones en las tarjetas UI del Sistema.
