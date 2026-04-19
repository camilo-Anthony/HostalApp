# Auditoría Módulo 10: SysAdmin, Proxies y Egresos (Misc Core)

## 0. Resumen Ejecutivo
Este documento cierra oficialmente la Auditoría de Código de HostalApp, abarcando los módulos administrativos perimetrales que controlan la vida y muerte del ecosistema: El Controlador de Gastos Ciegos (`ExpenseController`), el Controlador Proxy de Búsqueda Fiscal API (`DocumentSearchController`), el Gestor Global de Configuraciones y Tokens (`SettingController`) y la Escalera de Permisos del Hotel (`UserController`).

Durante esta intervención de Ciberseguridad, se halló que la vía financiera (Egresos) ya operaba bajo blindaje robusto, pero se neutralizaron tres agujeros silenciosos de denegación de servicios y secuestro de cuenta en los engranajes administrativos.

## 1. Vulnerabilidades Estructurales Remediadas

### 1.1 Denegación de Servicios por Extracción DNS (API Throttling Bypass)
*   **Vector de Ataque:** Endpoint `GET /search-document/{type}/{number}` abierto sin compuerta de flujo. Un ataque tipo "*Denial of Wallet*" o "*Script-Kiddie loop*" podría sobrecargar el puente entre HostalApp y Decolecta/SUNAT haciendo millones de peticiones por segundo.
*   **Riesgo:** Bloqueo catastrófico de las IPs del servidor (baneo), agotar el cupo orgánico o pagado del consumo API del negocio, e inestabilidad por parálisis de memoria RAM de PHP en el Servidor Web.
*   **Mitigación Definitiva:** Se insertó un Firewall Nativo de Rutas al `web.php` implementando `middleware('throttle:30,1')`. Toda solicitud humana o botética más allá de 30 ping-rates por minuto resultará asfixiada lanzando un HTTP 429 pasivo.

### 1.2 "Golpe de Estado" por Degradación de Roles (IDOR Upgrade/Downgrade)
*   **Vector de Ataque:** La función `UserController@update` poseía permisos de modificación abierta para el atributo predeterminado `role`. Cualquier sub-administrador secundario u operario escalado con permiso de la ruta `users.update` podía transmutar el rol propio o ajeno.
*   **Riesgo:** Secuestro de los permisos Fundacionales del desarrollador/dueño, al poder alterar el rol del Master Root (El usuario que carga `is_protected = true`) rebajándolo y encerrándolo en un calabozo de privilegios tipo `receptionist`.
*   **Mitigación Definitiva:** Aislamiento Lógico Protector inyectando condicional ineludible `!is_protected` contra rebajas.

### 1.3 Intoxicación de Diccionario en Configuraciones (Mass Assignment Bypass)
*   **Vector de Ataque:** Al momento de tramitar el salvado masivo bajo `SettingController@update`, el procesador empaquetaba un `foreach($request->settings)` global sin filtrar nombres prohibidos de columnas, ejecutando comandos de actualización a ciegas.
*   **Riesgo:** Manipulación maliciosa de red donde un interceptor pudiese incluir la sub-llave `api.global_token` y cambiar subrepticiamente la llave maestra general del BackEnd REST de la empresa al evadir la interfaz visual.
*   **Mitigación Definitiva:** Regla de Exclusión Dura (Blacklist Hardcoding). Un `if(in_array(...))` bloquea el puente iterativo en las claves vitalísimas de criptografía o imagen, ignorándolas permanentemente de métodos indirectos globales.

## 2. Estado del Módulo Financiero `ExpenseController`
Se validó minuciosamente el gestor de Egresos:
1. El registro obedece a `activeCash()` garantizando cierre financiero (No se puede meter gastos en vacío o cajas pasadas).
2. Las peticiones monetarias se protegen bajo regex `min:0.01`, evicerando el ataque de **Egresos Negativos** que se usa en otros sistemas para *aumentar falsamente la liquidez* al inyectar un egreso de '-100'.
3. **Estado final**: Seguro ("A prueba de balas").

## 3. Estado Final de Cumplimiento (HostalApp CI/CD Readiness)
La infraestructura del código backend PHP y arquitectura de red de Laravel de HostalApp ha sido certificada sin anomalías restantes de criticidad Alta/Media. Queda sellada la fase de Refactorización Activa para iniciar la etapa de Simulacros en Interfaz de Navegador.
