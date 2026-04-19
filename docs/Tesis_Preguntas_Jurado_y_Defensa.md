# PREGUNTAS DEL JURADO Y RESPUESTAS (SISTEMA COMPLETO Y EXPLICADO)

Este documento abarca **TODO EL SISTEMA**, módulo por módulo. Está redactado para que tú (el tesista) puedas entender profundamente el "por qué" de cada decisión técnica, y se lo expliques al jurado con palabras sólidas, fáciles de entender, pero con un nivel de ingeniería avanzado.

---

## MÓDULO 1: AUTENTICACIÓN, SEGURIDAD Y USUARIOS

### 1. "¿Cómo garantizas la seguridad de las rutas y por qué usas sesiones en lugar de JWT (JSON Web Tokens)?"
**Cómo entenderlo:** JWT es más para aplicaciones móviles (APIs desvinculadas). Con sesiones, el servidor manda en tu navegador.
**Respuesta al jurado:** "Elegí basar el sistema en sesiones nativas protegidas por cookies HTTP-Only porque esta plataforma está diseñada, en su núcleo original, como una aplicación monolítica web. Este enfoque previene ataques XSS (robo de tokens en Javascript). La seguridad se blinda aún más utilizando validación de *Middlewares* por roles, donde si un Recepcionista intenta siquiera escribir la URL del panel de Administradores, el servidor intercepta la petición a bajo nivel y devuelve un Error 403 antes de consultar la Base de Datos, desechando la 'seguridad por oscuridad' (solo esconder botones)."

### 2. "Si despides a un empleado (recepcionista), ¿lo eliminas de la base de datos?"
**Cómo entenderlo:** Eliminar empleados borra la evidencia de quién cobró el dinero en el pasado.
**Respuesta al jurado:** "No. Aplicando reglas de trazabilidad (Soft Deletes / Desactivación), los usuarios jamás se eliminan físicamente (DELETE FROM users). Se les cambia el atributo de estado a inactivo. El sistema debe mantener quién es el autor histórico de un recibo emitido hace 2 años; si eliminara al usuario, rompería la relación de auditoría y descuadraría la responsabilidad contable. Con esto, el empleado pierde el acceso hoy, pero la evidencia de sus acciones pasadas perdura."

---

## MÓDULO 2: HABITACIONES Y CÁLCULO DE DISPONIBILIDAD

### 3. "¿Explícame exactamente cómo sabe tu código si la habitación está disponible o no?"
**Cómo entenderlo:** No te fijas en la palabra "Disponible" o "Ocupada", sino que buscas en el calendario si hay cruces.
**Respuesta al jurado:** "El sistema no confía ciegamente en el estado físico del cuarto ('Available' u 'Occupied'). Para saber si un cuarto se puede alquilar, el `AvailabilityService` realiza una ecuación matemática de solapamiento en la Base de Datos. Pide 3 cosas a la BD: 1) ¿Hay reservas confirmadas en esta fecha? 2) ¿Hay huéspedes que aún no se van en esta fecha? 3) ¿Hay obras de mantenimiento bloqueando estas fechas? Si y sólo si el resultado arrojado por SQL sobre esos 3 factores es CERO (0 colisiones), el sistema deduce que la habitación está verdaderamente libre. Todo esto usando normalización de fechas, donde el Check-out de las 12:00 PM no choca con el Check-in de las 14:00 PM del mismo día."

### 4. "¿Por qué un simple mantenimiento de pintura necesita guardar fecha y hora obligatoria obligatoria en lugar de solo cambiar su estatus a 'maintenance'?"
**Respuesta al jurado:** "Para evitar que el inventario se congele por descuido humano. Antiguamente los softwares sufrían de estados ciegos; alguien apretaba 'Mantenimiento' por una bombilla mala, se iba a casa, y la habitación desaparecía del software. En HostalApp construí el **Smart Closure Tracking**. Un mantenimiento exige ser documentado en un historial. Si indican que será 'Indefinido', el sistema la saca de circulación para ventas futuras, pero obliga penalmente en auditoría a registrar qué individuo pulsó el botón 'Finalizar Mantenimiento' guardando el milisegundo atómico de la reparación."

---

## MÓDULO 3 Y 4: RESERVAS VS HUÉSPEDES (ESTADÍAS ACTIVAS)

### 5. "¿Cuál es la diferencia arquitectónica de cómo tratas una Reserva temporal vs un Cliente que ya entró (Huésped)?"
**Cómo entenderlo:** Las reservas son promesas visuales. Los huéspedes son uso material de los recursos.
**Respuesta al jurado:** "A nivel datos, están estrictamente separadas. Una Reserva (`Reservation`) es una promesa que bloquea la disponibilidad temporal, con lógica orientada a penalidades o caducidad. Una Estadía (`Stay`) es la ejecución física del alojamiento. Cuando el huésped llega, la reserva no muta, sino que transfiere sus parámetros y se 'cierra' logísticamente, dando nacimiento a registros en la tabla de `Stays`. Esta separación me permitió que si una reserva involucra a grupos (3 habitaciones alquiladas), éstas se gestionen como 3 estadías totalmente independientes a nivel físico, pero unidas lógicamente por un `Grupo` financiero."

### 6. "¿Qué ocurre si dentro de 5 años cambian el número y precio de la habitación presidencial, se corrompe el reporte del año 1?"
**Respuesta al jurado:** "No. Aquí apliqué el patrón de diseño **Inmutabilidad Financiera o Snapshotting**. En la base de datos, cuando se origina una reserva o check-in, la BD captura literalmente el nombre de la habitación ('Suite Presidencial') y su ('Precio base de hoy') pegándolo de forma inamovible (Hardcodeado) dentro del registro de la transacción. Al independizarse del molde de la base central, tu historia contable y tus comprobantes quedan impermeables a la inflación o reestructuraciones futuras."

---

## MÓDULO 5: CAJA DIARIA, EGRESOS Y FINANZAS A PRUEBA DE ROBOS

### 7. "¿Cómo garantizas que el recepcionista no intente cobrar sin abrir su turno de caja?"
**Cómo entenderlo:** El sistema obliga a abrir la puerta (Turno) antes de que entre el agua (Ventas).
**Respuesta al jurado:** "Implementé un modelo de **Caja Ciega Enlazada**. A nivel de capa Controlador, si un empleado envía la petición POST para cobrar una noche o comprar una Inka Cola (`Payments`), el servidor intercepta la operación y valida en la Base de Datos si ese empleado tiene un `CashRegister` insertado en estatus 'Activo'. Si la búsqueda da falso, aborta la transacción y muestra un error severo. Es imposible evadir la rendición de cuentas."

### 8. "¿Si vendes una botella de agua y una noche de hotel en el mismo instante, por qué no hay tablas separadas de 'pagos de hotel' y 'pagos de agua'?"
**Respuesta al jurado:** "Para maximizar el rendimiento y disminuir los JOINs lentos (Cuellos de botella) apliqué **Relaciones Polimórficas**. Desarrollé una única tabla llamada `Payments`. Usando los campos `payable_id` y `payable_type`, el pago apunta dinámicamente o a una Estadía, o a una Reserva, o a una Consolidación de Tienda. Al sumarizar los de la Caja Diaria, el Dashboard realiza un único `SUM()` a una tabla que procesa velozmente cientos de cobros cruzados."

---

## MÓDULO 6 Y 7: TIENDA, COMPROBANTES Y CONTROL DE DEUDAS

### 9. "¿Qué te impide dejar ir a un cliente (Check-Out) si este vació el minibar y no ha pagado?"
**Cómo entenderlo:** Bloqueo de sistema automático si las deudas no están en 0.
**Respuesta al jurado:** "Implementé lo que llamo **Escudo de Balance Estricto**. Cuando un Huésped carga cosas a su cuarto ('Post-Paid' en la Tienda Interna) o extiende sus noches, sus cargos totales crecen. Cuando el Recepcionista intenta apretar 'Finalizar Check-out', un algoritmo resta los 'Cargos Totales' menos sus 'Abonos Realizados'. Si la diferencia matemática es mayor a 0, lanza una Excepción y le prohíbe logísticamente liberar la habitación, congelando la recepción y bloqueándole el software hasta que asiente un ticket de pago."

### 10. "¿Qué ocurre si hay un error de digitación en la razón social de una factura Electrónica que envían a SUNAT?"
**Respuesta al jurado:** "Para no romper las reglas de las estadísticas, independicé el comprobante fiscal (`Receipts`) de la verdadera operación (`Stay`). Si arruinan la factura, la bloquean (Status: Annulled) y emiten una factura nueva llenando los datos limpios. El cliente viaja asegurado y SUNAT cuadra sin tocar absolutamente nada de las estadísticas pasadas de alojamientos, asegurando coherencia temporal."

---

## MÓDULO 8 Y 9: SISTEMA PREVENTIVO (ALERTAS Y CRONJOBS)

### 11. "¿Qué automatizaciones ejecuta el servidor sin pedir permiso al humano?"
**Requisitos del sistema:**
**Respuesta al jurado:** "Para aligerar la saturación manual, el sistema usa `Event Schedulers` (Cronjobs) en el backend. Su tarea crítica es ejecutar comandos proactivos: Localiza reservaciones que lleven estancadas en Estado 'Pendiente' cuya fecha de caducidad superó las 24 hrs y que carezcan de abonados (TotalPaid <= 0). Si coinciden, las revienta (Cancela) automáticamente devolviendo ese cuarto al mostrador público de disponibilidad. Adicionalmente, escanea diariamente en busca de check-outs vencidos."

### 12. "¿Si un huésped debió irse a las 12 PM y son las 5 PM con la computadora apagada, el Cronjob ejecuta el Check-Out obligatoriamente?"
**Cómo entenderlo:** Ningún software echa a la calle a las personas automáticamente. Se avisa al guardia / recepcionista.
**Respuesta al jurado:** "No, porque a nivel funcional de hotelería, no puedes desahuciar algoritmicamente a una persona física si este no devolvió las llaves (sus pertenencias siguen adentro de la pieza temporalmente). Empleé un **Sistema Mixto de Alertas Dinámicas**. En tiempo real, el sistema ilumina en rojo el estado del huésped indicando retraso operativo y paraliza parcialmente la habitación frente a futuros ingresos. El humano está obligado físicamente a ir, arreglar el saldo excedente por mora con el huésped, y pulsar Check-Out manualmente a través de los *Escudos de Balance*."

---

## MÓDULO 10: AUDITORÍA (QUIÉN HIZO QUÉ)

### 13. "¿Si detectas fraude en caja, tienes forma sistemática de reconstruir lo sucedido sin usar logs de archivos .txt?"
**Respuesta al jurado:** "Es correcto. Para el análisis forense del Hostal, acoplé un modelo relacional estricto. Cada movimiento sub-rutinario de valor (Crear boleta fiscal, abonos atípicos, cancelar reservaciones confirmadas, apertura de caja) se inserta obligatoriamente con el Token del Usuario dueño del `Request` (Petición Web). Dado que implementé la eliminación nula en base de datos (`NullOnDelete`), inclusive si un cuarto explota y es derribado del software, toda la auditoría transaccional perdura asociada al cajero que emitió los eventos. Trazabilidad garantizada."

---

*Nota para ti (Estudiante): Aprende a mencionar los conceptos en negrita al jurado (*Caja Ciega, Inmutabilidad, Relaciones Polimórficas, Escudo de Balance, Middlewares*). El jurado no duda de que funcione, a ellos les interesa comprobar de que tú entiendes la lógica teórica que existe detrás de cada botón de tu plataforma.*
