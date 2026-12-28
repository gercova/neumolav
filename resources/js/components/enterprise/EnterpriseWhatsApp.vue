<script setup>
import { computed, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useEnterpriseStore } from '@/stores/enterpriseStore';

const store = useEnterpriseStore();
const { enterprise, savingWhatsApp, testingWhatsApp, permissions } = storeToRefs(store);

const phone = ref('');
const testPhone = ref('');
const errors = ref({});

watch(() => enterprise.value.whatsapp, (v) => { phone.value = v || ''; }, { immediate: true });

const changed = computed(() => phone.value.trim() !== (enterprise.value.whatsapp || ''));

const save = async () => {
    errors.value = {};
    const result = await store.saveWhatsApp(phone.value);
    if (!result.success) errors.value.phone = result.message;
};

const test = async () => {
    errors.value = {};
    const result = await store.testWhatsApp(testPhone.value);
    if (!result.success) errors.value.test = result.message;
};
</script>

<template>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-7">
            <h5><i class="bi bi-whatsapp text-success mr-1"></i> Envío de documentos por WhatsApp</h5>
            <p class="text-muted small">
                Recetas e informes se envían a los pacientes desde este número. Debe ser el mismo que está
                vinculado en el panel de Apachiy; aquí solo se indica cuál usar.
            </p>

            <form @submit.prevent="save">
                <div class="form-group">
                    <label class="font-weight-bold" for="enterprise-whatsapp">Número de WhatsApp de la empresa</label>
                    <div class="input-group">
                        <input id="enterprise-whatsapp" v-model="phone" type="tel" class="form-control" maxlength="25"
                               :class="{ 'is-invalid': errors.phone }" placeholder="Ej: 987654321"
                               :disabled="!permissions.update">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary"
                                    :disabled="!permissions.update || savingWhatsApp || !phone.trim() || !changed">
                                <span v-if="savingWhatsApp" class="spinner-border spinner-border-sm mr-1"></span>
                                <i v-else class="bi bi-save mr-1"></i> Guardar
                            </button>
                        </div>
                    </div>
                    <small v-if="errors.phone" class="text-danger d-block">{{ errors.phone }}</small>
                    <small v-if="!enterprise.whatsapp" class="text-warning d-block" data-wa-missing>
                        Sin número configurado: el envío por WhatsApp está desactivado.
                    </small>
                </div>
            </form>

            <form v-if="permissions.update && enterprise.whatsapp" @submit.prevent="test">
                <hr>
                <div class="form-group">
                    <label class="font-weight-bold" for="enterprise-whatsapp-test">Probar el envío</label>
                    <div class="input-group">
                        <input id="enterprise-whatsapp-test" v-model="testPhone" type="tel" class="form-control" maxlength="25"
                               :class="{ 'is-invalid': errors.test }" placeholder="Celular que recibirá la prueba">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-outline-success"
                                    :disabled="testingWhatsApp || changed || !testPhone.trim()">
                                <span v-if="testingWhatsApp" class="spinner-border spinner-border-sm mr-1"></span>
                                <i v-else class="bi bi-send mr-1"></i> Enviar prueba
                            </button>
                        </div>
                    </div>
                    <small v-if="errors.test" class="text-danger d-block">{{ errors.test }}</small>
                    <small class="text-muted">Envía un mensaje real y descuenta uno de su cupo.</small>
                </div>
            </form>
        </div>
    </div>
</template>
