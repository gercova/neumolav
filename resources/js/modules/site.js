import { createApp, markRaw } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import SiteApp from '@/components/site/SiteApp.vue';
import HomeView from '@/components/site/HomeView.vue';
import { applySeo, loadPage, seedPage } from '@/composables/useSitePage';

const { shell, page } = window.__SITE_STATE__;

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: HomeView },
        { path: '/posts/:tag?', name: 'posts', component: () => import('@/components/site/PostsView.vue') },
        { path: '/post/:url', name: 'post', component: () => import('@/components/site/PostView.vue') },
        { path: '/nosotros', name: 'about', component: () => import('@/components/site/AboutView.vue') },
        { path: '/contacto', name: 'contact', component: () => import('@/components/site/ContactView.vue') },
        { path: '/:path(.*)*', name: 'not-found', component: () => import('@/components/site/NotFoundView.vue') },
    ],
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        if (to.hash) return { el: to.hash, top: 88 };
        return to.path === from.path ? false : { top: 0 };
    },
});

router.beforeResolve(async (to, from) => {
    if (to.name === 'not-found') return true;
    try {
        to.meta.page = markRaw(await loadPage(to.path));
        return true;
    } catch (error) {
        if (error.response?.status === 404) {
            return { name: 'not-found', params: { path: to.path.slice(1).split('/') }, replace: true };
        }
        // Sin respuesta útil del servidor: se deja que el navegador cargue la página completa
        if (from.matched.length) window.location.assign(to.fullPath);
        return false;
    }
});

router.afterEach((to, from, failure) => {
    if (failure) return;
    if (to.meta.page) applySeo(to.meta.page.seo);
    else document.title = `Página no encontrada | ${shell.name}`;
});

seedPage(router.resolve(window.location.pathname).path, page);

const app = createApp(SiteApp, { shell });
app.provide('shell', shell);
app.use(router);
// Se monta con la ruta lista para reemplazar el HTML del servidor de una sola vez
router.isReady().then(() => app.mount('#site'));
