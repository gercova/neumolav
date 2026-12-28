<script setup>
import { inject } from 'vue';

defineProps({ page: { type: Object, required: true } });
const shell = inject('shell');
</script>

<template>
    <article class="wrap article">
        <header class="page-head"><h1>{{ page.title }}</h1></header>
        <div class="article__grid">
            <div class="prose" v-html="page.content"></div>
            <figure class="hero__photo">
                <img :src="shell.images.office" width="900" height="960" alt="Médico neumólogo junto al equipo de función pulmonar del consultorio">
                <figcaption v-if="shell.doctor">{{ shell.doctor }}, médico neumólogo</figcaption>
            </figure>
        </div>
        <p><RouterLink to="/#cita" class="btn btn--primary">Reservar cita</RouterLink></p>
    </article>
</template>
