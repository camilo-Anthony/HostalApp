# Anular comprobantes electrónicos

## Anular documento

Este método debe ser utilizado para anular un documento (boleta, factura, nota) y enviarlo a los servidores de SUNAT para su procesamiento.

## POST /voided

> Void a document

```json
{"openapi":"3.0.2","info":{"title":"AURORA API","version":"1.0"},"tags":[{"name":"void"}],"servers":[{"url":"https://aurora.net.pe/api/v1"}],"security":[{"bearerAuth":[]}],"components":{"securitySchemes":{"bearerAuth":{"type":"http","scheme":"bearer"}},"schemas":{"Voided":{"type":"object","properties":{"tipo_de_comprobante":{"type":"string","enum":["01","03","07","08"]},"serie":{"type":"string"},"numero":{"type":"number"},"motivo":{"type":"string"}},"required":["tipo_de_comprobante","serie","numero","motivo"]},"VoidedPostResponse":{"type":"object","properties":{"id":{"type":"string"},"numero":{"type":"number"},"sunat_ticket_numero":{"type":"string"},"aceptada_por_sunat":{"type":"boolean"},"sunat_descripcion":{"type":"string"},"sunat_nota":{"type":"string","nullable":true},"sunat_codigo_respuesta":{"type":"string"},"sunat_error_soap":{"type":"string","nullable":true},"enlace_xml":{"type":"string"},"enlace_cdr":{"type":"string"}}},"ForbiddenResponse":{"type":"object","properties":{"message":{"type":"string"}}},"NotFoundResponse":{"type":"object","properties":{"message":{"type":"string"}}},"UnprocessableResponse":{"type":"object","properties":{"id":{"type":"string"},"tipo_de_comprobante":{"type":"string"},"serie":{"type":"string"},"numero":{"type":"number"},"sunat_codigo_respuesta":{"type":"string"},"sunat_error_soap":{"type":"string"}}}}},"paths":{"/voided":{"post":{"summary":"Void a document","tags":["void"],"requestBody":{"required":true,"content":{"application/json":{"schema":{"$ref":"#/components/schemas/Voided"}}}},"responses":{"201":{"description":"Created","content":{"application/json":{"schema":{"$ref":"#/components/schemas/VoidedPostResponse"}}}},"403":{"description":"Forbidden","content":{"application/json":{"schema":{"$ref":"#/components/schemas/ForbiddenResponse"}}}},"404":{"description":"Not Found","content":{"application/json":{"schema":{"$ref":"#/components/schemas/NotFoundResponse"}}}},"422":{"description":"Unprocessable Entity","content":{"application/json":{"schema":{"$ref":"#/components/schemas/UnprocessableResponse"}}}}}}}}}
```

## Enviar anulación pendiente

Este método debe ser utilizado para enviar una anulación previamente generada que no recibió respuesta de los servidores de SUNAT. Esto puede ocurrir debido a problemas de conectividad o mantenimientos programados en los servicios de SUNAT.

## GET /voided/send

> Send pending void

```json
{"openapi":"3.0.2","info":{"title":"AURORA API","version":"1.0"},"tags":[{"name":"void"}],"servers":[{"url":"https://aurora.net.pe/api/v1"}],"security":[{"bearerAuth":[]}],"components":{"securitySchemes":{"bearerAuth":{"type":"http","scheme":"bearer"}},"schemas":{"VoidedPostResponse":{"type":"object","properties":{"id":{"type":"string"},"numero":{"type":"number"},"sunat_ticket_numero":{"type":"string"},"aceptada_por_sunat":{"type":"boolean"},"sunat_descripcion":{"type":"string"},"sunat_nota":{"type":"string","nullable":true},"sunat_codigo_respuesta":{"type":"string"},"sunat_error_soap":{"type":"string","nullable":true},"enlace_xml":{"type":"string"},"enlace_cdr":{"type":"string"}}},"ForbiddenResponse":{"type":"object","properties":{"message":{"type":"string"}}},"NotFoundResponse":{"type":"object","properties":{"message":{"type":"string"}}},"UnprocessableResponse":{"type":"object","properties":{"id":{"type":"string"},"tipo_de_comprobante":{"type":"string"},"serie":{"type":"string"},"numero":{"type":"number"},"sunat_codigo_respuesta":{"type":"string"},"sunat_error_soap":{"type":"string"}}}}},"paths":{"/voided/send":{"get":{"summary":"Send pending void","tags":["void"],"parameters":[{"name":"tipo_de_comprobante","in":"query","required":true,"schema":{"type":"string","enum":["01","03","07","08"]}},{"name":"serie","in":"query","required":true,"schema":{"type":"string"}},{"name":"numero","in":"query","required":true,"schema":{"type":"number"}}],"responses":{"200":{"description":"OK","content":{"application/json":{"schema":{"$ref":"#/components/schemas/VoidedPostResponse"}}}},"403":{"description":"Forbidden","content":{"application/json":{"schema":{"$ref":"#/components/schemas/ForbiddenResponse"}}}},"404":{"description":"Not Found","content":{"application/json":{"schema":{"$ref":"#/components/schemas/NotFoundResponse"}}}},"422":{"description":"Unprocessable Entity","content":{"application/json":{"schema":{"$ref":"#/components/schemas/UnprocessableResponse"}}}}}}}}}
```

## Consultar anulación

Este método debe ser utilizado para consultar el estado de una anulación previamente generada y enviada a los servidores de SUNAT. 

## GET /voided

> Get void

```json
{"openapi":"3.0.2","info":{"title":"AURORA API","version":"1.0"},"tags":[{"name":"void"}],"servers":[{"url":"https://aurora.net.pe/api/v1"}],"security":[{"bearerAuth":[]}],"components":{"securitySchemes":{"bearerAuth":{"type":"http","scheme":"bearer"}},"schemas":{"VoidedGetResponse":{"type":"object","properties":{"id":{"type":"string"},"numero":{"type":"number"},"sunat_ticket_numero":{"type":"string"},"aceptada_por_sunat":{"type":"boolean"},"sunat_descripcion":{"type":"string"},"sunat_nota":{"type":"string","nullable":true},"sunat_codigo_respuesta":{"type":"string"},"sunat_error_soap":{"type":"string","nullable":true},"enlace_xml":{"type":"string"},"enlace_cdr":{"type":"string"}}},"ForbiddenResponse":{"type":"object","properties":{"message":{"type":"string"}}},"NotFoundResponse":{"type":"object","properties":{"message":{"type":"string"}}}}},"paths":{"/voided":{"get":{"summary":"Get void","tags":["void"],"parameters":[{"name":"tipo_de_comprobante","in":"query","required":true,"schema":{"type":"string","enum":["01","03","07","08"]}},{"name":"serie","in":"query","required":true,"schema":{"type":"string"}},{"name":"numero","in":"query","required":true,"schema":{"type":"number"}}],"responses":{"200":{"description":"OK","content":{"application/json":{"schema":{"$ref":"#/components/schemas/VoidedGetResponse"}}}},"403":{"description":"Forbidden","content":{"application/json":{"schema":{"$ref":"#/components/schemas/ForbiddenResponse"}}}},"404":{"description":"Not Found","content":{"application/json":{"schema":{"$ref":"#/components/schemas/NotFoundResponse"}}}}}}}}}
```

> Anulación debe tener un número de ticket asignado.

# Códigos de respuesta API HTTP

## Respuestas exitosas

* Todas las respuestas exitosas retornan un código de estado HTTP 200 (OK) o 201 (Created). 
* El cuerpo de la respuesta se proporciona en formato JSON con el contenido esperado según la operación realizada.

| Código | Mensaje | Ejemplo |
| :--- | :--- | :--- |
| 200 | OK | `{"id": "9de7f6f3-5c31-4f23-a7cd-6960d6fc4d56", "tipo_de_comprobante": "01", "serie": "FFF1", "numero": 1, "aceptada_por_sunat": true, "sunat_description": "La Factura numero FFF1-1, ha sido aceptada", "anulado": false, "codigo_hash": "X2dkUlvo/gSmdWk0zcT289ErP8U=", "enlace_pdf": "...", "enlace_xml": "...", "enlace_cdr": "..." }` |
| 201 | Created | `{"id": "9de7f6f3-5c31-4f23-a7cd-6960d6fc4d56", "tipo_de_comprobante": "01", "serie": "FFF1", "numero": 1, "aceptada_por_sunat": true, "sunat_description": "La Factura numero FFF1-1, ha sido aceptada", "anulado": false, "codigo_hash": "X2dkUlvo/gSmdWk0zcT289ErP8U=", "enlace_pdf": "...", "enlace_xml": "...", "enlace_cdr": "..." }` |

## Respuestas de error

* Las respuestas de error retornan códigos de estado HTTP dentro de los rangos **4xx** (errores del cliente) o **5xx** (errores del servidor).
* El cuerpo de la respuesta se proporciona en formato JSON e incluye un mensaje que describe el error y, opcionalmente, detalles adicionales.

| Código | Mensaje | Ejemplo |
| :--- | :--- | :--- |
| 401 | Unauthorized | `{"message": "Unauthenticated."}` |
| 403 | Forbidden | `{"message": "No se encontró una suscripción o prueba gratuita activa."}` |
| 404 | Not Found | `{"message": "El recurso solicitado no existe."}` |
| 422 | Unprocessable Content | `{"message": "El campo fecha de emision debe ser una fecha igual a 01-01-2025.", "errors": {"fecha_de_emision": ["El campo fecha de emision debe ser una fecha igual a 01-01-2025."]}}` |
| 500 | Internal Server Error | `{"message": "Ocurrió un error. Por favor, inténtalo de nuevo más tarde."}` |
