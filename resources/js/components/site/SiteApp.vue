<script setup>
import { nextTick, ref, watch } from 'vue';
import { useRoute } from 'vue-router';

defineProps({ shell: { type: Object, required: true } });

const route = useRoute();
const menuOpen = ref(false);

// Al cambiar de vista, el lector de pantalla y el teclado empiezan en el título nuevo
watch(() => route.path, async () => {
    menuOpen.value = false;
    await nextTick();
    if (route.hash) return;
    const heading = document.querySelector('main h1');
    heading?.setAttribute('tabindex', '-1');
    heading?.focus({ preventScroll: true });
});
watch(() => route.hash, () => { menuOpen.value = false; });

// vue-router ignora un enlace a la ruta actual: si ya está en #cita, se vuelve a bajar al formulario
const goToBooking = () => {
    menuOpen.value = false;
    if (route.hash === '#cita') document.getElementById('cita')?.scrollIntoView();
};
</script>

<template>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <div class="wrap site-header__row">
            <RouterLink to="/" class="site-header__logo">
                <img :src="shell.images.logo" width="400" height="79" :alt="`${shell.name}, ir al inicio`">
            </RouterLink>
            <button
                type="button"
                class="site-header__toggle"
                :aria-expanded="menuOpen"
                aria-controls="site-nav"
                @click="menuOpen = !menuOpen"
            >{{ menuOpen ? 'Cerrar' : 'Menú' }}</button>
            <nav id="site-nav" class="site-nav" :class="{ 'is-open': menuOpen }" aria-label="Principal">
                <RouterLink to="/posts" :class="{ 'is-current': ['posts', 'post'].includes(route.name) }">Servicios</RouterLink>
                <RouterLink to="/nosotros">Nosotros</RouterLink>
                <RouterLink to="/contacto">Contacto</RouterLink>
            </nav>
            <RouterLink to="/#cita" class="btn btn--primary site-header__cta" @click="goToBooking">Reservar cita</RouterLink>
        </div>
    </header>

    <main id="contenido">
        <RouterView v-slot="{ Component, route: current }">
            <component :is="Component" :key="current.path" v-bind="current.meta.page ? { page: current.meta.page.data } : {}" />
        </RouterView>
    </main>

    <footer class="site-footer">
        <div class="wrap site-footer__grid">
            <div>
                <h2>{{ shell.name }}</h2>
                <p>Consultorio de neumología en {{ shell.city }}, {{ shell.region }}.</p>
            </div>
            <div>
                <h3>Atención</h3>
                <p v-for="day in shell.hours" :key="day.days">{{ day.days }}: {{ day.label }}</p>
            </div>
            <div>
                <h3>Contacto</h3>
                <p>{{ shell.address }}, {{ shell.city }}</p>
                <p><a :href="shell.phoneHref">{{ shell.phone }}</a></p>
                <p v-if="shell.whatsAppUrl"><a :href="shell.whatsAppUrl" target="_blank" rel="noopener">Escribir por WhatsApp</a></p>
                <p><a :href="shell.facebook" target="_blank" rel="noopener">Facebook</a></p>
            </div>
        </div>
        <p class="wrap site-footer__legal">© {{ shell.year }} {{ shell.name }}. Diseñado por Tamayiyo.</p>
    </footer>
</template>
