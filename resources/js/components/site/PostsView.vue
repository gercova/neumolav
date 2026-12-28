<script setup>
import PostList from './PostList.vue';

defineProps({ page: { type: Object, required: true } });
</script>

<template>
    <div class="wrap page-head">
        <h1>{{ page.tag || 'Servicios de neumología' }}</h1>
        <p v-if="page.tag"><RouterLink to="/posts">Ver todos los servicios y artículos</RouterLink></p>
        <p v-else class="lead">Exámenes y procedimientos que realizamos, y artículos para entender sus resultados.</p>
    </div>
    <section v-if="page.services.length" class="wrap section section--tight">
        <h2>Exámenes y procedimientos</h2>
        <PostList :items="page.services" />
    </section>
    <section v-if="page.articles.length" class="wrap section">
        <h2>Artículos</h2>
        <PostList :items="page.articles" />
    </section>
    <p v-if="!page.services.length && !page.articles.length" class="wrap section">
        Todavía no hay publicaciones aquí. <RouterLink to="/contacto">Consúltenos directamente</RouterLink>.
    </p>
</template>
