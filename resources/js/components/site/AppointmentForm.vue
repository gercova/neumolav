<script setup>
import { computed, inject, nextTick, reactive, ref } from 'vue';
import axios from 'axios';

const shell = inject('shell');

const isoDate = (offsetDays = 0) => {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
};

const emptyForm = () => ({
    id_td: 1,
    dni: '',
    nombres: '',
    fecha_nacimiento: '',
    id_sexo: '',
    telefono: '',
    email: '',
    fecha_cita: '',
    motivo: '',
    consentimiento: false,
    referencia_web: '', // Campo trampa: solo lo llenan los robots
});

const form = reactive(emptyForm());
const errors = ref({});
const failure = ref('');
const sending = ref(false);
const sent = ref(null); // { whatsapp_url }
const root = ref(null);
const isDni = computed(() => form.id_td === 1);

const post = async () => {
    try {
        return await axios.post('/reservar-cita', form);
    } catch (error) {
        if (error.response?.status !== 419) throw error;
        // La sesión venció con la página abierta: cualquier GET renueva el token y se reintenta una vez
        await axios.get('/sitio/datos/contacto');
        return axios.post('/reservar-cita', form);
    }
};

const FAILURES = {
    429: 'Hizo varios envíos seguidos. Espere un minuto e intente de nuevo.',
    419: 'La página estuvo abierta mucho tiempo. Recárguela e intente de nuevo.',
};

const submit = async () => {
    if (sending.value) return;
    sending.value = true;
    errors.value = {};
    failure.value = '';
    try {
        const { data } = await post();
        sent.value = data;
        Object.assign(form, emptyForm());
        // Si el navegador bloquea la ventana, queda el botón de la confirmación
        if (data.whatsapp_url) {
            const chat = window.open(data.whatsapp_url, '_blank');
            if (chat) chat.opener = null;
        }
        await nextTick();
        root.value?.querySelector('h3')?.focus();
    } catch (error) {
        const { status, data } = error.response ?? {};
        if (status === 422) {
            errors.value = Object.fromEntries(Object.entries(data.errors).map(([key, list]) => [key, list[0]]));
            failure.value = errors.value.referencia_web ?? '';
            await nextTick();
            root.value?.querySelector('[aria-invalid="true"]')?.focus();
        } else {
            failure.value = FAILURES[status]
                ?? `No se pudo enviar la solicitud. Revise su conexión e intente de nuevo, o llame al ${shell.phone}.`;
        }
    } finally {
        sending.value = false;
    }
};

const field = (name) => ({
    id: `cita-${name}`,
    name,
    'aria-invalid': errors.value[name] ? 'true' : undefined,
    'aria-describedby': errors.value[name] ? `cita-${name}-error` : undefined,
});
</script>

<template>
    <div ref="root" class="form-panel">
        <div v-if="sent" class="form-done">
            <span class="label">Pre-registro</span>
            <template v-if="sent.whatsapp_url">
                <h3 tabindex="-1">Falta un paso: envíe el mensaje de WhatsApp</h3>
                <p>Sus datos ya están guardados. Abra el chat, donde su solicitud ya está escrita, y toque Enviar. El consultorio le responderá para confirmar el día y la hora.</p>
                <a :href="sent.whatsapp_url" target="_blank" rel="noopener" class="btn btn--primary">Abrir WhatsApp</a>
            </template>
            <template v-else>
                <h3 tabindex="-1">Recibimos su solicitud</h3>
                <p>Sus datos ya están guardados. El consultorio lo llamará para confirmar el día y la hora.</p>
            </template>
            <button type="button" class="btn btn--quiet" @click="sent = null">Registrar a otra persona</button>
        </div>

        <form v-else @submit.prevent="submit">
            <p class="form-head"><span class="label">Pre-registro</span> Datos del paciente</p>

            <div class="form-grid">
                <div class="form-field">
                    <label for="cita-id_td">Documento</label>
                    <select v-bind="field('id_td')" v-model.number="form.id_td">
                        <option :value="1">DNI</option>
                        <option :value="3">Carné de extranjería</option>
                        <option :value="4">Pasaporte</option>
                    </select>
                    <p v-if="errors.id_td" id="cita-id_td-error" class="form-error">{{ errors.id_td }}</p>
                </div>
                <div class="form-field">
                    <label for="cita-dni">Número de documento</label>
                    <input v-bind="field('dni')" v-model.trim="form.dni" type="text" :inputmode="isDni ? 'numeric' : 'text'" :maxlength="isDni ? 8 : 11" autocomplete="off" required>
                    <p v-if="errors.dni" id="cita-dni-error" class="form-error">{{ errors.dni }}</p>
                </div>
                <div class="form-field form-field--full">
                    <label for="cita-nombres">Nombres y apellidos</label>
                    <input v-bind="field('nombres')" v-model="form.nombres" type="text" maxlength="150" autocomplete="name" required>
                    <p v-if="errors.nombres" id="cita-nombres-error" class="form-error">{{ errors.nombres }}</p>
                </div>
                <div class="form-field">
                    <label for="cita-fecha_nacimiento">Fecha de nacimiento</label>
                    <input v-bind="field('fecha_nacimiento')" v-model="form.fecha_nacimiento" type="date" min="1900-01-02" :max="isoDate()" autocomplete="bday" required>
                    <p v-if="errors.fecha_nacimiento" id="cita-fecha_nacimiento-error" class="form-error">{{ errors.fecha_nacimiento }}</p>
                </div>
                <div class="form-field">
                    <label for="cita-id_sexo">Sexo</label>
                    <select v-bind="field('id_sexo')" v-model="form.id_sexo" required>
                        <option value="" disabled>Elegir</option>
                        <option value="F">Femenino</option>
                        <option value="M">Masculino</option>
                    </select>
                    <p v-if="errors.id_sexo" id="cita-id_sexo-error" class="form-error">{{ errors.id_sexo }}</p>
                </div>
                <div class="form-field">
                    <label for="cita-telefono">Celular</label>
                    <input v-bind="field('telefono')" v-model="form.telefono" type="tel" maxlength="18" autocomplete="tel" required>
                    <p v-if="errors.telefono" id="cita-telefono-error" class="form-error">{{ errors.telefono }}</p>
                </div>
                <div class="form-field">
                    <label for="cita-email">Correo (opcional)</label>
                    <input v-bind="field('email')" v-model.trim="form.email" type="email" maxlength="100" autocomplete="email">
                    <p v-if="errors.email" id="cita-email-error" class="form-error">{{ errors.email }}</p>
                </div>
                <div class="form-field form-field--full">
                    <label for="cita-fecha_cita">Día en que desea atenderse</label>
                    <input v-bind="field('fecha_cita')" v-model="form.fecha_cita" type="date" :min="isoDate()" :max="isoDate(shell.bookingMaxDays)" required>
                    <p v-if="errors.fecha_cita" id="cita-fecha_cita-error" class="form-error">{{ errors.fecha_cita }}</p>
                    <p v-else class="form-hint">Lunes a sábado, por la tarde.</p>
                </div>
                <div class="form-field form-field--full">
                    <label for="cita-motivo">Motivo de la consulta (opcional)</label>
                    <textarea v-bind="field('motivo')" v-model="form.motivo" rows="3" maxlength="500"></textarea>
                    <p v-if="errors.motivo" id="cita-motivo-error" class="form-error">{{ errors.motivo }}</p>
                </div>
            </div>

            <div class="form-trap" aria-hidden="true">
                <label>No llenar <input v-model="form.referencia_web" type="text" name="referencia_web" tabindex="-1" autocomplete="off"></label>
            </div>

            <label class="form-check">
                <input v-bind="field('consentimiento')" v-model="form.consentimiento" type="checkbox" required>
                <span>Autorizo a {{ shell.name }} a usar estos datos, incluidos los de salud, para gestionar mi cita y abrir mi pre-registro de historia clínica (Ley N.° 29733).</span>
            </label>
            <p v-if="errors.consentimiento" id="cita-consentimiento-error" class="form-error">{{ errors.consentimiento }}</p>

            <p v-if="failure" class="form-error" role="alert">{{ failure }}</p>
            <button type="submit" class="btn btn--primary btn--block" :disabled="sending">
                {{ sending ? 'Guardando…' : 'Guardar y continuar en WhatsApp' }}
            </button>
        </form>
    </div>
</template>
