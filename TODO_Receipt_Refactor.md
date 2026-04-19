# TODO: Receipt Refactor

## Pendientes
- [ ] Migrar lógica de emisión SUNAT a Service dedicado
- [ ] Separar validación de datos fiscales del controller
- [ ] Implementar cola de reintentos para comprobantes rechazados
- [ ] Agregar endpoint API para consulta de estado SUNAT
- [ ] Crear command artisan para reenvío masivo de pendientes

## Notas
- El modelo Receipt ya tiene los campos `sunat_status`, `sunat_ticket`, `sunat_errors`
- La integración actual es síncrona, considerar hacerla asíncrona con Jobs
- Priorizar boletas sobre facturas para el MVP
