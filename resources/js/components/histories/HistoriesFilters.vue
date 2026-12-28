<script setup>
import { ref, watch } from 'vue';
import { useHistoriesStore } from '@/stores/historiesStore';

const store = useHistoriesStore();
const term  = ref(store.search);
let timer   = null;

watch(term, (v) => {
    clearTimeout(timer);
    timer   = setTimeout(() => store.setSearch(v.trim()), 350);
});
</script>

<template>
    <div class="d-flex flex-wrap align-items-center">
    <div class="input-group mr-3" style="max-width: 360px;">
        <div class="input-group-prepend">
            <span class="input-group-text">
                <i class="bi bi-search"></i>
            </span>
        </div>
        <input
            v-model="term"
            type="text"
            class="form-control"
            placeholder="Buscar por DNI, nombres o apellidos..."
        >
        <div v-if="term" class="input-group-append">
            <button class="btn btn-outline-secondary" type="button" title="Limpiar búsqueda" @click="term = ''">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>
        <div class="custom-control custom-switch my-1">
            <input
                id="only-pre-registered"
                type="checkbox"
                class="custom-control-input"
                :checked="store.onlyPreRegistered"
                @change="store.setOnlyPreRegistered($event.target.checked)"
            >
            <label class="custom-control-label font-weight-normal" for="only-pre-registered">Solo pre-registros</label>
        </div>
    </div>
</template>