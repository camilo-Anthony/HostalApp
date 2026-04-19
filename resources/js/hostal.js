/**
 * Hostal - Utilidades Frontend
 * ============================
 * Este módulo NO contiene lógica de negocio.
 * Toda la lógica (cálculo de noches, sugerencia de checkout) vive
 * exclusivamente en el Backend (Stay::calculateOperativeNights).
 *
 * Este archivo solo contiene helpers de UI y wrappers para las
 * llamadas al backend.
 */

const Hostal = {

    /**
     * Consulta al backend el cálculo de noches operativas.
     * La lógica vive SOLO en Stay::calculateOperativeNights() (PHP).
     *
     * @param {string} checkIn  - valor del input datetime-local de entrada
     * @param {string} checkOut - valor del input datetime-local de salida
     * @returns {Promise<{nights: number, suggested_checkout: string}>}
     */
    async calculateNights(checkIn, checkOut) {
        if (!checkIn || !checkOut) return { nights: 1, suggested_checkout: null };

        try {
            const res = await fetch(`/api/stays/calculate-nights?check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`);
            if (res.ok) {
                return await res.json();
            }
        } catch (e) {
            console.error('[Hostal] Error consultando noches:', e);
        }
        return { nights: 1, suggested_checkout: null };
    },

    /**
     * Consulta al backend la fecha de checkout sugerida dado un check-in.
     *
     * @param {string} checkIn - valor del input datetime-local de entrada
     * @returns {Promise<string>} fecha formateada para datetime-local
     */
    async suggestCheckout(checkIn) {
        if (!checkIn) return '';

        try {
            const res = await fetch(`/api/stays/suggest-checkout?check_in=${encodeURIComponent(checkIn)}`);
            if (res.ok) {
                const data = await res.json();
                return data.suggested_checkout || '';
            }
        } catch (e) {
            console.error('[Hostal] Error consultando checkout sugerido:', e);
        }
        return '';
    },
};

// Exponer globalmente
window.Hostal = Hostal;
