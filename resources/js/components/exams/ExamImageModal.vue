<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false,
    },
    image: {
        type: Object,
        default: null,
    },
    patientDni: {
        type: String,
        default: '',
    },
    patientNombres: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const loading = ref(false);
const fetchError = ref(null);
const remoteData = ref(null);
const imgError = ref(false);
const zoomed = ref(false);

const apiBase = () => window.API_BASE_URL || '/admin';

const formatExamDate = (dateStr) => {
    if (!dateStr) return '--';
    const raw = String(dateStr).trim();
    const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (match) {
        return `${match[3]}/${match[2]}/${match[1]}`;
    }
    return raw;
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '--';
    const d = new Date(String(dateStr).replace(' ', 'T'));
    if (isNaN(d.getTime())) return String(dateStr);
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

const formatBytes = (bytes) => {
    if (!bytes && bytes !== 0) return '--';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const imageUrl = computed(() => {
    if (remoteData.value) {
        return remoteData.value.exists ? remoteData.value.imagen : null;
    }
    return props.image?.exists !== false ? props.image?.preview || null : null;
});

const canShowImage = computed(() => Boolean(imageUrl.value) && !imgError.value);

const dni = computed(() => remoteData.value?.dni || props.image?.dni || props.patientDni || '--');
const examDate = computed(() => formatExamDate(remoteData.value?.fecha_examen || props.image?.date));
const createdAt = computed(() => formatDateTime(remoteData.value?.created_at || props.image?.createdAt));
const fileName = computed(() => remoteData.value?.file_name || remoteData.value?.nombre_archivo || props.image?.fileName || '--');
const isPendingSave = computed(() => Boolean(props.image?.isNew));

const modalTitle = computed(() => {
    const idPart = remoteData.value?.id || props.image?.id;
    return idPart ? `Detalle de Imagen Radiológica #${idPart}` : 'Vista Previa de Imagen Radiológica';
});

const fetchImageDetails = async (imageId) => {
    if (!imageId) return;
    loading.value = true;
    fetchError.value = null;
    try {
        const { data } = await axios.get(`${apiBase()}/exams/viewImg/${imageId}`);
        remoteData.value = data?.data || data || null;
    } catch (err) {
        console.error('Error al cargar detalles de la imagen radiológica:', err);
        fetchError.value = 'No se pudieron consultar los detalles completos desde el servidor.';
    } finally {
        loading.value = false;
    }
};

watch(
    () => [props.visible, props.image],
    ([isVisible, newImg]) => {
        imgError.value = false;
        zoomed.value = false;
        remoteData.value = null;
        fetchError.value = null;

        if (isVisible && newImg) {
            document.body.classList.add('modal-open');
            if (newImg.id && !newImg.isNew) {
                fetchImageDetails(newImg.id);
            }
        } else {
            setTimeout(() => {
                if (!document.querySelector('.modal.show')) {
                    document.body.classList.remove('modal-open');
                }
            }, 50);
        }
    }
);

const onKeydown = (e) => {
    if (e.key === 'Escape' && props.visible) {
        emit('close');
    }
};

if (typeof window !== 'undefined') {
    window.addEventListener('keydown', onKeydown);
}

onBeforeUnmount(() => {
    setTimeout(() => {
        if (!document.querySelector('.modal.show')) {
            document.body.classList.remove('modal-open');
        }
    }, 50);
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', onKeydown);
    }
});

const onBackdrop = (e) => {
    if (e.target.classList.contains('modal')) {
        emit('close');
    }
};
</script>

<template>
    <Teleport to="body">
        <div
            v-if="visible"
            class="modal fade show d-block"
            tabindex="-1"
            style="background: rgba(0, 0, 0, 0.55); z-index: 1060;"
            @click="onBackdrop"
        >
            <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 8px;">
                    <!-- HEADER -->
                    <div class="modal-header py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-file-earmark-image text-info mr-2" style="font-size: 1.25rem;"></i>
                            <h5 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 1.1rem;">
                                {{ modalTitle }}
                            </h5>
                            <span v-if="isPendingSave" class="badge badge-warning ml-2">
                                Pendiente de guardar
                            </span>
                        </div>
                        <button
                            type="button"
                            class="close text-muted"
                            aria-label="Cerrar"
                            style="font-size: 1.5rem; outline: none;"
                            @click="emit('close')"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <!-- BODY -->
                    <div class="modal-body p-4">
                        <div v-if="loading" class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="text-muted small mt-2 mb-0">Cargando detalles de la imagen...</p>
                        </div>

                        <div v-else>
                            <div v-if="fetchError" class="alert alert-warning small py-2 mb-3">
                                <i class="bi bi-exclamation-circle mr-1"></i> {{ fetchError }}
                            </div>

                            <!-- Info bar -->
                            <div class="border-top border-bottom py-2 mb-3">
                                <div class="row text-dark" style="font-size: 0.92rem;">
                                    <div class="col-sm-4 font-weight-bold">
                                        DNI: <span class="font-weight-normal">{{ dni }}</span>
                                    </div>
                                    <div class="col-sm-4 font-weight-bold text-sm-center mt-1 mt-sm-0">
                                        Fecha del examen: <span class="font-weight-normal">{{ examDate }}</span>
                                    </div>
                                    <div class="col-sm-4 font-weight-bold text-sm-right mt-1 mt-sm-0">
                                        Archivo: <span class="font-weight-normal">{{ fileName }}</span>
                                    </div>
                                </div>
                            </div>

                            <p v-if="patientNombres" class="text-uppercase mb-3 font-weight-bold text-dark" style="font-size: 0.9rem;">
                                PACIENTE: <span class="font-weight-normal">{{ patientNombres }}</span>
                            </p>

                            <!-- Image viewer -->
                            <div class="mb-3 text-center">
                                <div
                                    v-if="canShowImage"
                                    class="border rounded p-2 bg-dark position-relative"
                                    style="overflow: auto; max-height: 460px;"
                                >
                                    <img
                                        :src="imageUrl"
                                        :alt="fileName"
                                        class="img-fluid rounded mx-auto d-block"
                                        :style="zoomed ? 'max-width: none; width: 150%; cursor: zoom-out;' : 'max-height: 420px; cursor: zoom-in;'"
                                        @click="zoomed = !zoomed"
                                        @error="imgError = true"
                                    >
                                    <small class="d-block text-light opacity-75 mt-2" style="font-size: 0.78rem;">
                                        <i class="bi" :class="zoomed ? 'bi-zoom-out' : 'bi-zoom-in'"></i>
                                        Clic en la imagen para {{ zoomed ? 'ajustar al contenedor' : 'ampliar' }}
                                    </small>
                                </div>

                                <div
                                    v-else
                                    class="border rounded bg-light text-center py-5 px-3"
                                >
                                    <i class="bi bi-image-alt text-muted" style="font-size: 2.5rem;"></i>
                                    <p class="font-weight-bold text-dark mt-2 mb-1">
                                        Archivo de imagen no disponible en el servidor
                                    </p>
                                    <p class="text-muted small mb-0">
                                        El registro existe en la base de datos ({{ fileName }}), pero el archivo físico no se encontró en el almacenamiento público.
                                    </p>
                                </div>
                            </div>

                            <!-- Metadata details -->
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.92rem;">Detalles del registro:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size: 0.88rem;">
                                    <tbody>
                                        <tr>
                                            <th class="bg-light text-dark" style="width: 35%;">Registro</th>
                                            <td>{{ remoteData?.id || image?.id ? `#${remoteData?.id || image?.id}` : 'Nuevo (sin guardar)' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light text-dark">Fecha del examen</th>
                                            <td>{{ examDate }}</td>
                                        </tr>
                                        <tr v-if="!isPendingSave">
                                            <th class="bg-light text-dark">Fecha de carga</th>
                                            <td>{{ createdAt }}</td>
                                        </tr>
                                        <tr v-else>
                                            <th class="bg-light text-dark">Tamaño del archivo</th>
                                            <td>{{ formatBytes(image?.fileSize) }}</td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light text-dark">Estado de archivo</th>
                                            <td>
                                                <span v-if="canShowImage" class="badge badge-success">
                                                    <i class="bi bi-check-circle mr-1"></i> Disponible
                                                </span>
                                                <span v-else class="badge badge-danger">
                                                    <i class="bi bi-exclamation-triangle mr-1"></i> No encontrado en disco
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER -->
                    <div class="modal-footer py-2 px-4 border-top d-flex justify-content-between align-items-center">
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm d-inline-flex align-items-center px-3"
                            @click="emit('close')"
                        >
                            <i class="bi bi-x-lg mr-1"></i> Cerrar
                        </button>

                        <a
                            v-if="canShowImage"
                            :href="imageUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-primary btn-sm d-inline-flex align-items-center px-3"
                        >
                            <i class="bi bi-box-arrow-up-right mr-1"></i> Abrir en pestaña nueva
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
