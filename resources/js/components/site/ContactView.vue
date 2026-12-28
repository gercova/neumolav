<script setup>
import ClinicInfo from './ClinicInfo.vue';

defineProps({ page: { type: [Object, Array], default: () => ({}) } });
</script>

<template>
    <div class="wrap page-head">
        <h1>Contacto y horario</h1>
        <p class="lead">Para atenderse, solicite primero su cita. <RouterLink to="/#cita">Reservar cita</RouterLink></p>
    </div>
    <section class="wrap section section--tight"><ClinicInfo /></section>
</template>
