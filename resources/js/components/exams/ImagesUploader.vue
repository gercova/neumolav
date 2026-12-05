<script setup>
import { ref } from 'vue';
import { useExamFormStore } from '@/stores/examFormStore';
import ExamImageModal from './ExamImageModal.vue';

const store = useExamFormStore();
const fileInput = ref(null);
const modalVisible = ref(false);
const selectedImage = ref(null);

const trigger = () => fileInput.value?.click();

const onFiles = (e) => {
    Array.from(e.target.files || []).forEach(f => store.addImage(f));
    e.target.value = '';
};

const openModal = (img) => {
    selectedImage.value = img;
    modalVisible.value = true;
};

const closeModal = () => {
    modalVisible.value = false;
    selectedImage.value = null;
};

const canShowThumbnail = (img) => {
    return Boolean(img?.preview) && img?.exists !== false && !img?.loadError;
};

const onImageError = (img) => {
    img.loadError = true;
};

const onRemoveImage = async (i) => {
    const img = store.images[i];
    const r = await window.Swal.fire({
        icon: 'warning',
        title: '¿Eliminar imagen?',
        text: img?.id ? 'Esta acción no se puede deshacer.' : '',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d33',
    });
    if (!r.isConfirmed) return;
    try {
        if (img?.id) {
            const data = await store.deleteExistingImage(i);
            window.alertNotify?.('success', data?.messages || 'Imagen eliminada');
        } else {
            store.removeImage(i);
        }
    } catch {
        window.Swal.fire('Error', 'No se pudo eliminar la imagen.', 'error');
    }
};
</script>

<template>
    <div class="card card-info">
        <div class="card-header"><h5 class="card-title">Exámenes radiológicos</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-4 mb-3">
                    <button type="button" class="btn btn-primary btn-block" @click="trigger">
                        <i class="bi bi-plus-circle"></i> Agregar imagen
                    </button>
                    <input ref="fileInput" type="file" multiple accept="image/*" class="d-none" @change="onFiles">
                </div>
                <div class="col-12">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="width: 160px;">Imagen</th>
                                <th>Fecha del examen</th>
                                <th class="text-center" style="width: 170px;">Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!store.images.length">
                                <td colspan="3" class="text-muted text-center py-3">Sin imágenes adjuntas</td>
                            </tr>
                            <tr v-for="(img, i) in store.images" :key="img.id || `new-${i}`">
                                <td class="align-middle">
                                    <button
                                        v-if="canShowThumbnail(img)"
                                        type="button"
                                        class="btn btn-link p-0 border-0 d-inline-block"
                                        title="Clic para ver imagen y detalles"
                                        @click.prevent.stop="openModal(img)"
                                    >
                                        <img
                                            :src="img.preview"
                                            :alt="img.fileName || 'Radiografía'"
                                            style="height: 60px; width: 84px; object-fit: cover;"
                                            class="border rounded shadow-sm"
                                            @error="onImageError(img)"
                                        >
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="btn btn-light border rounded d-inline-flex flex-column align-items-center justify-content-center text-muted p-1"
                                        style="height: 60px; width: 84px; font-size: 0.72rem;"
                                        title="Archivo no disponible — clic para ver detalles"
                                        @click.prevent.stop="openModal(img)"
                                    >
                                        <i class="bi bi-image-alt" style="font-size: 1.15rem;"></i>
                                        <span class="text-truncate w-100">Sin archivo</span>
                                    </button>
                                </td>
                                <td class="align-middle">
                                    <input
                                        v-model="img.date"
                                        type="date"
                                        class="form-control form-control-sm"
                                        :readonly="!img.isNew"
                                        :class="{ 'bg-light': !img.isNew }"
                                    >
                                    <small v-if="img.fileName" class="text-muted d-block mt-1">
                                        <i class="bi bi-file-earmark-image mr-1"></i>{{ img.fileName }}
                                    </small>
                                </td>
                                <td class="text-center align-middle">
                                    <button
                                        type="button"
                                        class="btn btn-info btn-xs mr-1"
                                        title="Ver imagen y detalles"
                                        @click.prevent.stop="openModal(img)"
                                    >
                                        <i class="bi bi-eye"></i> Ver
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-xs"
                                        title="Eliminar imagen"
                                        @click.prevent.stop="onRemoveImage(i)"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <ExamImageModal
        :visible="modalVisible"
        :image="selectedImage"
        :patient-dni="store.meta.patient.dni"
        :patient-nombres="store.meta.patient.nombres"
        @close="closeModal"
    />
</template>
