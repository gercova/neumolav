import axios from 'axios';

const FORMATS = [['a5', 'A5'], ['a4', 'A4']];

const template = (withFormat, canSign) => `
    <hr>
    <div class="text-left" data-wa>
        <label class="font-weight-bold mb-1" for="wa-phone">
            <i class="bi bi-whatsapp text-success"></i> Enviar por WhatsApp
        </label>
        <div class="input-group">
            <input id="wa-phone" type="tel" class="form-control" maxlength="25" placeholder="Ej: 987654321" autocomplete="off">
            ${withFormat ? `
                <select id="wa-format" class="form-control" style="max-width: 80px" aria-label="Formato">
                    ${FORMATS.map(([value, label]) => `<option value="${value}">${label}</option>`).join('')}
                </select>` : ''}
            <div class="input-group-append">
                <button id="wa-send" type="button" class="btn btn-success">
                    <i class="bi bi-send"></i> Enviar
                </button>
            </div>
        </div>
        ${!withFormat && canSign ? `
            <div class="custom-control custom-checkbox mt-2">
                <input id="wa-sign" type="checkbox" class="custom-control-input" checked>
                <label class="custom-control-label" for="wa-sign">Incluir mi firma digital</label>
            </div>` : ''}
        <small class="form-text text-muted">Es el número del paciente; puede escribir otro. Para otros países use + y código de país.</small>
        <div id="wa-status" class="small mt-1" role="status"></div>
    </div>
`;

const NOT_CONFIGURED = `
    <hr>
    <p class="small text-muted mb-0" data-wa-off>
        <i class="bi bi-whatsapp"></i> Para enviar por WhatsApp, configure el número en Empresa &rarr; WhatsApp.
    </p>
`;

/**
 * Envía el documento. Nunca reintenta: un reintento puede duplicar el mensaje.
 *
 * @param {string} url
 * @param {{telefono: string, formato: string|null, firma: boolean}} payload
 * @returns {Promise<{success: boolean, message: string}>}
 */
export async function sendWhatsAppDocument(url, payload) {
    try {
        const { data } = await axios.post(url, payload);
        return { success: true, message: data.messages };
    } catch (error) {
        const data = error.response?.data;
        return {
            success: false,
            message: data?.errors?.telefono?.[0] || data?.messages
                || 'No se pudo confirmar el envío. Revise el chat antes de reenviar.',
        };
    }
}

/**
 * Opciones de SweetAlert para ofrecer el envío del documento recién guardado.
 *
 * @param {{url: string, phone: string, configured: boolean, can_sign: boolean}|undefined} whatsapp
 * @param {{withFormat?: boolean}} options  withFormat: el documento tiene versiones A4 y A5
 * @returns {{html: string, options: object}} `html` va al final del contenido de la alerta
 */
export function whatsAppSection(whatsapp, { withFormat = false } = {}) {
    if (!whatsapp) return { html: '', options: {} };
    if (!whatsapp.configured) return { html: NOT_CONFIGURED, options: {} };

    const didOpen = (popup) => {
        const find = (id) => popup.querySelector(`#${id}`);
        const phone = find('wa-phone');
        const button = find('wa-send');
        const status = find('wa-status');
        phone.value = whatsapp.phone || '';

        const show = (text, type) => {
            status.className = `small mt-1 text-${type}`;
            status.textContent = text;
        };

        const send = async () => {
            if (button.disabled) return;
            const confirm = window.Swal.getConfirmButton();
            button.disabled = true;
            confirm.disabled = true;
            show('Enviando documento…', 'muted');
            const { success, message } = await sendWhatsAppDocument(whatsapp.url, {
                telefono: phone.value,
                formato: find('wa-format')?.value ?? null,
                firma: find('wa-sign')?.checked ?? false,
            });
            show(message, success ? 'success' : 'danger');
            button.disabled = false;
            confirm.disabled = false;
        };

        button.addEventListener('click', send);
        phone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); send(); }
        });
    };

    // Sin cierre accidental: al cerrar la alerta se sale de la página
    return { html: template(withFormat, whatsapp.can_sign), options: { didOpen, allowOutsideClick: false, allowEscapeKey: false } };
}
