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
        'confirm_title' => 'Confirmación',
        'cancel_btn' => 'Cancelar',
        'continue_btn' => 'Continuar',
    ],

    'checkout' => [
        'title' => 'Confirmar Salida',
        'debt' => 'Consumo: S/ :expected | Pagado: S/ :paid. SALDO DEUDOR: S/ :amount.',
        'refund' => 'Consumo: S/ :expected | Pagado: S/ :paid. SALDO A FAVOR: S/ :amount.',
        'success' => 'Hab. :room al día (S/ 0.00). ¿Confirmar salida?',
        'early_notice' => 'SALIDA ANTICIPADA (:actual/:reserved noches).',
    ],

    'cash_register' => [
        'close_title' => 'Cierre de Caja',
        'close_message' => '¿Está seguro de emitir el cierre de este turno? Verifique billetes y referencias antes de continuar.',
    ],

    'receipt' => [
        'annul_title' => 'Anular Comprobante',
        'annul_message' => '¿Anular este comprobante? Esta acción notificará la baja inmediata ante SUNAT.',
        'annul_note_message' => '¿Anular esta Nota de Venta? Esta acción es solo para control interno.',
    ],

    'reservation' => [
        'cancel_title' => 'Cancelar Reserva',
        'cancel_message' => '¿Está seguro de cancelar esta reserva? La habitación volverá a estar disponible.',
    ],

    'room' => [
        'delete_title' => 'Eliminar Habitación',
        'delete_message' => '¿Está totalmente seguro de eliminar permanentemente esta habitación?',
        'maintenance_delete_title' => 'Quitar Mantenimiento',
        'maintenance_delete_message' => '¿Desea eliminar este registro de mantenimiento?',
    ],

    'product' => [
        'toggle_title' => 'Cambio de Estado',
        'toggle_message' => '¿Desea :action este producto en el catálogo de ventas?',
        'activate' => 'activar',
        'deactivate' => 'desactivar',
    ],

    'settings' => [
        'logo_delete_title' => 'Eliminar Logotipo',
        'logo_delete_message' => '¿Desea eliminar el logotipo actual de la empresa?',
        'room_type_delete_title' => 'Eliminar Tipo de Hab.',
        'room_type_delete_message' => '¿Desea eliminar el tipo \':label\' definitivamente?',
        'token_regenerate_title' => 'Regenerar Token API',
        'token_regenerate_message' => 'ATENCIÓN: Esto desconectará todas las aplicaciones externas de inmediato. ¿Continuar?',
    ],
];
