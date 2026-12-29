<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { SIGNER_MISSING, sendWhatsAppDocument, signerLabel, signerText } from '@/composables/useWhatsAppSend';

const props = defineProps({
    // Opciones que entrega el backend: { url, phone, configured, signer, signers }; signers solo para el administrador
    options: {
        type: Object,
        required: true,
    },
    // El documento tiene versiones A4 y A5
    withFormat: {
        type: Boolean,
        default: false,
    },
});

const open = ref(false);
const phone = ref(props.options.phone || '');
const format = ref('a5');
const signerId = ref(props.options.signer?.id ?? '');
const signer = computed(() => (props.options.signers
    ? props.options.signers.find(({ id }) => id === signerId.value)
    : props.options.signer));
const sending = ref(false);
const result = ref(null);

let unmounted = false;
onBeforeUnmount(() => { unmounted = true; });

const send = async () => {
    if (sending.value || !phone.value.trim() || !signer.value) return;
    sending.value = true;
    result.value = null;
    const response = await sendWhatsAppDocument(props.options.url, {
        telefono: phone.value,
        formato: props.withFormat ? format.value : null,
        firmante_id: props.options.signers ? signerId.value : null,
    });
    sending.value = false;
    result.value = response;
    // Si cerraron el modal durante el envío, el resultado se avisa fuera de él
    if (unmounted) window.alertNotify?.(response.success ? 'success' : 'error', response.message);
};
</script>

<template>
    <div class="border-top px-4 py-2 flex-shrink-0" data-wa-panel>
        <p v-if="!options.configured" class="small text-muted mb-0">
            <i class="bi bi-whatsapp"></i> Para enviar por WhatsApp, configure el número en Empresa &rarr; WhatsApp.
        </p>
        <p v-else-if="!options.signer && !options.signers?.length" class="small text-muted mb-0" data-wa-unsigned>
            <i class="bi bi-whatsapp"></i> {{ SIGNER_MISSING }}
        </p>
        <template v-else>
            <button
                type="button"
                class="btn btn-outline-success btn-sm"
                :aria-expanded="open"
                aria-controls="wa-detail-form"
                @click="open = !open"
            >
                <i class="bi bi-whatsapp mr-1"></i> Enviar por WhatsApp
                <i class="bi ml-1" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
            </button>

            <form v-show="open" id="wa-detail-form" class="mt-2" @submit.prevent="send">
                <div v-if="options.signers" class="form-group mb-2">
                    <label class="small font-weight-bold mb-1" for="wa-detail-signer">Especialista que firma</label>
                    <select id="wa-detail-signer" v-model="signerId" class="form-control form-control-sm" :disabled="sending">
                        <option value="">Seleccione un especialista</option>
                        <option v-for="item in options.signers" :key="item.id" :value="item.id">{{ signerLabel(item) }}</option>
                    </select>
                </div>
                <div class="input-group input-group-sm">
                    <input
                        v-model="phone"
                        type="tel"
                        class="form-control"
                        maxlength="25"
                        placeholder="Ej: 987654321"
                        autocomplete="off"
                        aria-label="Número de WhatsApp"
                        :disabled="sending"
                    >
                    <select
                        v-if="withFormat"
                        v-model="format"
                        class="form-control"
                        style="max-width: 80px"
                        aria-label="Formato"
                        :disabled="sending"
                    >
                        <option value="a5">A5</option>
                        <option value="a4">A4</option>
                    </select>
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-success" :disabled="sending || !phone.trim() || !signer">
                            <span v-if="sending" class="spinner-border spinner-border-sm mr-1"></span>
                            <i v-else class="bi bi-send mr-1"></i> {{ sending ? 'Enviando…' : 'Enviar' }}
                        </button>
                    </div>
                </div>
                <small class="form-text text-muted">
                    Es el número del paciente; puede escribir otro. Para otros países use + y código de país.
                    {{ signer ? signerText(signer) : '' }}
                </small>
                <div role="status" class="small mt-1" :class="result?.success ? 'text-success' : 'text-danger'">
                    {{ result?.message }}
                </div>
            </form>
        </template>
    </div>
</template>
