<script setup>
import { ref } from 'vue';
import PostList from './PostList.vue';

defineProps({ page: { type: Object, required: true } });
const imageBroken = ref(false);
</script>

<template>
    <article class="wrap article">
        <header class="page-head">
            <p class="breadcrumb"><RouterLink to="/posts">Servicios y artículos</RouterLink></p>
            <h1>{{ page.title }}</h1>
            <p class="lead">{{ page.summary }}</p>
        </header>
        <div class="article__grid">
            <div>
                <img
                    v-if="page.image && !imageBroken"
                    class="article__image"
                    :src="page.image"
                    :alt="page.imageAlt"
                    @error="imageBroken = true"
                >
                <!-- Contenido escrito por el personal en el módulo Publicaciones -->
                <div class="prose" v-html="page.content"></div>
            </div>
            <aside class="article__aside">
                <div class="article__cta">
                    <h2>{{ page.isService ? '¿Le indicaron este examen?' : '¿Tiene síntomas respiratorios?' }}</h2>
                    <p>Solicite su cita y el consultorio le confirma el día y la hora por WhatsApp.</p>
                    <RouterLink to="/#cita" class="btn btn--primary">Reservar cita</RouterLink>
                </div>
                <div v-if="page.author">
                    <h2>Escrito por</h2>
                    <p><b>{{ page.author.name }}</b><br>{{ page.author.specialty }}</p>
                    <p v-if="page.author.bio">{{ page.author.bio }}</p>
                </div>
                <div v-if="page.tags.length">
                    <h2>Temas</h2>
                    <ul class="tags">
                        <li v-for="tag in page.tags" :key="tag">
                            <RouterLink :to="{ name: 'posts', params: { tag } }">{{ tag }}</RouterLink>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </article>
    <section v-if="page.related.length" class="wrap section">
        <h2>{{ page.isService ? 'Otros exámenes' : 'Otros artículos' }}</h2>
        <PostList :items="page.related" />
    </section>
</template>
