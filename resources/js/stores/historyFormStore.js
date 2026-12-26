import { defineStore } from 'pinia';
import axios from 'axios';

const API = () => window.API_BASE_URL;

// Campos base del formulario (los que no tienen valor por defecto)
const defaultForm = () => ({
    // Filiación
    id: null,
    id_td: '',
    dni: '',
    nombres: '',
    fecha_nacimiento: '',     // ISO yyyy-mm-dd
    id_sexo: '',
    telefono: '',
    email: '',
    lugar_residencia: '',
    id_gs: '',
    id_tipo_atencion: 1,
    // Ubicación
    isForeign: false,
    ubigeo_nacimiento: '',
    ubigeo_extranjero: '',
    ubigeo_residencia: '',
    // Socio
    id_gi: '',
    id_ocupacion: '',
    id_estado: '',
    // Antecedentes clínicos
    cirugias: '', 
    transfusiones: '', 
    traumatismos: '',
    hospitalizaciones: '', 
    drogas: '', 
    antecedentes: '',
    estadobasal: '', 
    medicacion: '', 
    animales: '', 
    otros: '',
    // Enfermedades respiratorias
    asmabronquial: '', 
    epoc: '', 
    epid: '', 
    tuberculosis: '',
    cancerpulmon: '', 
    efusionpleural: '', 
    neumonias: '',
    // Tabaquismo
    tabaquismo: '', 
    id_ct: '', 
    cig: 0, 
    aniosfum: 0, 
    result: 0,
    contactotbc: '', 
    exposicionbiomasa: '',
    // Relato
    motivoconsulta: '', 
    sintomascardinales: '',
    te: '', 
    fi: '', 
    c: '', 
    relatocronologico: '',
});

export const useHistoryFormStore = defineStore('historyForm', {
    state: () => ({
        form: defaultForm(),
        autofilled: {},           // { field: valor } cargado por la última consulta de documento
        errors: {},               // { field: [messages] }
        submitting: false,
        isEdit: false,

        // Catálogos (vienen desde Blade)
        catalog: {
            documentTypes:      [],
            sexes:              [],
            bloodGroups:        [],
            degrees:            [],
            maritalStatuses:    [],
            smokingTypes:       [],
            tipoAtencion:       [],
        },

        // Permisos de rol
        canSeeClinical: false,    // @role('administrador|especialista')
    }),

    getters: {
        // IPA (Índice Paquete-Año) calculado reactivamente
        ipa: (s) => {
            const cig = parseFloat(s.form.cig) || 0;
            const af = parseFloat(s.form.aniosfum) || 0;
            if (cig <= 0 || af <= 0) return 0;
            return +((cig * af) / 20).toFixed(2);
        },

        // Edad calculada a partir de fecha_nacimiento (ISO yyyy-mm-dd)
        calculatedAge: (s) => {
            const dob = s.form.fecha_nacimiento;
            if (!dob) return null;
            const [y, m, d] = dob.split('-').map(Number);
            if (!y || !m || !d) return null;
            const today = new Date();
            let age = today.getFullYear() - y;
            const notYetHadBirthday =
                today.getMonth() + 1 < m ||
                (today.getMonth() + 1 === m && today.getDate() < d);
            if (notYetHadBirthday) age--;
            return age >= 0 ? age : null;
        },

        isNew: (s) => !s.form.id,
    },

    actions: {
        hydrate(payload) {
            // payload: { form?, catalog, isEdit, canSeeClinical }
            if (payload.form) {
                Object.assign(this.form, payload.form);
                this.isEdit = !!payload.form.id;
                if (this.form.lugar_residencia === '--') this.form.lugar_residencia = '';
                this.autofilled = {};
                this.form.isForeign = !!payload.form.ubigeo_extranjero;
            }
            if (payload.catalog) Object.assign(this.catalog, payload.catalog);
            if (typeof payload.canSeeClinical === 'boolean') {
                this.canSeeClinical = payload.canSeeClinical;
            }
        },

        setField(name, value) {
            this.form[name] = value;
            // Limpia error del campo al escribir
            if (this.errors[name]) delete this.errors[name];
        },

        clearErrors() { this.errors = {}; },

        async submit() {
            this.submitting = true;
            this.clearErrors();
            try {
                // Aseguramos que result del IPA esté actualizado
                this.form.result = this.ipa;

                const { data } = await axios.post(`${API()}/histories/store`, this.form);

                if (data.status) {
                    return { ok: true, route: data.route, messages: data.messages };
                }
                return { ok: false, messages: data.messages };
            } catch (error) {
                if (error.response?.status === 422 && error.response.data.errors) {
                    this.errors = error.response.data.errors;
                    return { ok: false, validation: true };
                }
                return {
                    ok: false,
                    messages: error.response?.data?.messages || 'Error del servidor.',
                };
            } finally {
                this.submitting = false;
            }
        },

        // Búsquedas AJAX (buscador select2 ligero)
        async searchUbigeo(query) {
            const { data } = await axios.post(`${API()}/histories/location`, { q: query });
            return (data || []).slice(0, 5).map(item => ({
                id: item.id ?? item.ubigeo,
                value: item.ubigeo,
                label: item.ubigeo,
            }));
        },

        async searchOccupation(query) {
            const { data } = await axios.post(`${API()}/histories/occupation`, { q: query });
            return (data || []).slice(0, 5).map(item => ({
                id: item.id ?? item.ocupacion,
                value: item.ocupacion,
                label: item.ocupacion,
            }));
        },

        // Consulta DNI/RUC en Apachiy: { form: {campo: valor|null}, detail }
        async lookupDocument(documento) {
            const { data } = await axios.post(`${API()}/histories/lookup`, { documento });
            return data;
        },

        // Campos escritos por el usuario (o ya guardados) que difieren de lo consultado
        lookupConflicts(values) {
            const same = (a, b) => String(a).trim().toUpperCase() === String(b).trim().toUpperCase();
            return Object.keys(values).filter(key =>
                values[key] && this.form[key]
                && this.form[key] !== this.autofilled[key]
                && !same(this.form[key], values[key])
            );
        },

        // Completa campos vacíos; `replace` indica cuáles sobrescribir. Lo que dejó una consulta
        // anterior se reemplaza o se vacía, para no mezclar datos de dos personas.
        applyLookup(values, replace = []) {
            Object.entries(values).forEach(([key, value]) => {
                const current = this.form[key];
                const fromLookup = !!current && current === this.autofilled[key];
                if (value && (!current || fromLookup || replace.includes(key))) {
                    this.setField(key, value);
                    this.autofilled[key] = value;
                } else if (!value && fromLookup) {
                    this.setField(key, '');
                    delete this.autofilled[key];
                }
            });
        },

        // Vacía los campos que siguen tal como los dejó la última consulta
        clearLookup() {
            Object.entries(this.autofilled).forEach(([key, value]) => {
                if (this.form[key] === value) this.setField(key, '');
            });
            this.autofilled = {};
        },

        async checkDni(dni) {
            const { data } = await axios.post(`${API()}/histories/check-dni`, { dni });
            return data;
        },

        // Reactiva la historia y carga sus datos en el formulario
        async reactivate(id) {
            const { data } = await axios.post(`${API()}/histories/${id}/reactivate`);
            this.clearErrors();
            this.hydrate({ form: data.form });
            return data;
        },

        async createOccupation(descripcion) {
            const { data } = await axios.post(`${API()}/occupations/store`, {
                descripcion: descripcion.toUpperCase(),
                id: null,
            });
            return data;
        },
    },
});