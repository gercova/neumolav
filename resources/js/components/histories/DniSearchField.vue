<script setup>
import { computed, ref, watch } from 'vue';
import { useHistoryFormStore } from '@/stores/historyFormStore';

const props     = defineProps({
    modelValue:    { type: String, default: '' },
    tipoDocumento: { type: [String, Number], default: '' },
    label:         { type: String, default: 'Documento / DNI' },
    maxlength:     { type: Number, default: 8 },
    error:         { type: String, default: '' },
    // async (dni) => boolean: false si el documento ya pertenece a una historia
    checkFn:       { type: Function, default: null },
});
const emit      = defineEmits(['update:modelValue', 'fetched']);

const store     = useHistoryFormStore();
const loading   = ref(false);
const feedback  = ref('');

// Dígitos exactos de los documentos que se pueden consultar: DNI y RUC
const LOOKUP_LENGTHS = { 1: 8, 2: 11 };
const lookupLength = computed(() => LOOKUP_LENGTHS[props.tipoDocumento] || 0);

let lastChecked = '';

const autoCheck = () => {
    const dni = String(props.modelValue || '').trim();
    if (!props.checkFn || dni.length < 6 || dni === lastChecked) return;
    lastChecked = dni;
    props.checkFn(dni);
};

watch(() => props.modelValue, (v) => {
    if (v !== lastChecked) lastChecked = '';
    feedback.value = '';
    if (lookupLength.value) {
        const clean = String(v || '').replace(/\D/g, '').slice(0, lookupLength.value);
        if (clean !== v) emit('update:modelValue', clean);
        else if (clean.length === lookupLength.value) autoCheck();
    }
});

const canSearch = () => lookupLength.value > 0 && props.modelValue.length === lookupLength.value;

const search = async () => {
    if (!canSearch() || loading.value) return;
    const documento = props.modelValue;
    loading.value = true;
    feedback.value = '';
    try {
        lastChecked = documento;
        if (props.checkFn && !(await props.checkFn(documento))) return;
        const data = await store.lookupDocument(documento);
        if (props.modelValue !== documento) return; // el usuario cambió el número mientras tanto
        emit('fetched', data);
    } catch (error) {
        if (props.modelValue !== documento) return;
        feedback.value = error.response?.data?.messages || 'Servicio de consulta no disponible.';
    } finally {
        loading.value = false;
    }
};

const onEnter = (e) => { if (e.key === 'Enter') { e.preventDefault(); search(); } };
</script>

<template>
    <div class="form-group">
        <label class="font-weight-bold">
            {{ label }} <span class="text-danger">*</span>
        </label>
        <div class="input-group">
            <input
                :value="modelValue"
                @input="emit('update:modelValue', $event.target.value)"
                @keypress="onEnter"
                @change="autoCheck"
                name="dni"
                type="text"
                class="form-control"
                :class="{ 'is-invalid': error }"
                :placeholder="lookupLength ? `${lookupLength} dígitos` : 'Número de documento'"
                :maxlength="maxlength"
                autocomplete="off"
            >
            <div class="input-group-append" v-if="lookupLength">
                <button type="button" class="btn btn-outline-primary" title="Consultar DNI / RUC" @click="search" :disabled="!canSearch() || loading">
                    <span v-if="loading" class="spinner-border spinner-border-sm"></span>
                    <i v-else class="fas fa-search"></i>
                </button>
            </div>
        </div>
        <small v-if="error" class="text-danger d-block">{{ error }}</small>
        <small v-if="feedback" class="text-danger">{{ feedback }}</small>
    </div>
</template>