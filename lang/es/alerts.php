<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Diccionario de Alertas y Confirmaciones
    |--------------------------------------------------------------------------
    |
    | Aquí se centralizan todos los títulos y mensajes de confirmación del sistema
    | para asegurar una interfaz coherente, profesional y fácil de mantener.
    |
    */

    'common' => [
        'confirm_title' => 'Confirmar Acción',
        'cancel_btn' => 'Cancelar',
        'continue_btn' => 'Confirmar',
    ],

    'checkout' => [
        'title' => 'Confirmar Check-out',
        'debt' => 'Cargos Totales: S/ :expected | Abonado: S/ :paid.\nDEUDA PENDIENTE: S/ :amount.',
        'refund' => 'Cargos Totales: S/ :expected | Abonado: S/ :paid.\nSALDO A REEMBOLSAR: S/ :amount.',
        'success' => 'Hab. :room no registra deudas (S/ 0.00). ¿Proceder con el check-out?',
        'early_notice' => 'SALIDA ANTICIPADA (:actual/:reserved noches).',
        'group_title' => 'Check-out Grupal',
        'group_message' => 'Se realizará el check-out de :count habitaciones.',
        'group_extend_title' => 'Extensión Grupal',
        'group_extend_message' => 'Se extenderán :count habitaciones hasta la nueva fecha. El costo adicional se calculará según la tarifa de cada habitación.',
    ],

    'cash_register' => [
        'close_title' => 'Cierre de Caja',
        'close_message' => '¿Está seguro de cerrar el turno actual? Asegúrese de que el dinero físico coincida con los reportes del sistema.',
    ],

    'receipt' => [
        'annul_title' => 'Anular Comprobante',
        'annul_message' => '¿Está seguro de anular este comprobante? Esta acción notificará la comunicación de baja directamente a la SUNAT y es irreversible.',
        'annul_note_message' => '¿Desea anular esta Nota de Venta? Esta acción eliminará el registro de los reportes internos.',
    ],

    'reservation' => [
        'cancel_title' => 'Cancelar Reserva',
        'cancel_message' => '¿Está seguro de cancelar esta reserva? La habitación será liberada y volverá a estar disponible para esas fechas.',
        'group_convert_title' => 'Check-in Grupal',
        'group_convert_message' => 'Se realizará el check-in de :count habitaciones simultáneamente. Se creará un grupo de estadías vinculado.',
        'group_cancel_title' => 'Cancelar Grupo de Reservas',
        'group_cancel_message' => 'Se cancelarán todas las :count reservas activas del grupo. Las habitaciones quedarán libres.',
    ],

    'room' => [
        'delete_title' => 'Eliminar Habitación',
        'delete_message' => 'ATENCIÓN: ¿Está seguro de eliminar esta habitación del sistema? Esta acción no se puede deshacer.',
        'maintenance_delete_title' => 'Finalizar Mantenimiento',
        'maintenance_delete_message' => '¿Desea dar por concluido el mantenimiento? La habitación volverá al estado DISPONIBLE.',
    ],

    'product' => [
        'toggle_title' => 'Cambiar Estado de Producto',
        'toggle_message' => '¿Desea :action este producto? Afectará su visibilidad en el punto de venta.',
        'activate' => 'activar',
        'deactivate' => 'desactivar',
    ],

    'settings' => [
        'logo_delete_title' => 'Eliminar Logotipo',
        'logo_delete_message' => '¿Desea quitar el logotipo de la empresa? Se usará el nombre en texto por defecto.',
        'room_type_delete_title' => 'Eliminar Tipo de Habitación',
        'room_type_delete_message' => '¿Desea eliminar la categoría \':label\'? Asegúrese de que no haya habitaciones usándola.',
        'token_regenerate_title' => 'Regenerar Token API',
        'token_regenerate_message' => 'PELIGRO: Al generar un nuevo token, todas las aplicaciones externas perderán conexión instantáneamente. ¿Continuar?',
    ],
];
