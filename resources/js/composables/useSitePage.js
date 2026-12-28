import axios from 'axios';

const cache = new Map();

/** Guarda la vista que Laravel ya envió con el HTML para no pedirla otra vez. */
export const seedPage = (path, page) => cache.set(path, page);

/** Devuelve { name, seo, data } de una ruta pública. */
export const loadPage = async (path) => {
    if (!cache.has(path)) {
        const { data } = await axios.get(`/sitio/datos${path === '/' ? '' : path}`);
        cache.set(path, data);
    }
    return cache.get(path);
};

const setMeta = (selector, value) => {
    document.head.querySelector(selector)?.setAttribute('content', value);
};

export const applySeo = (seo) => {
    document.title = seo.title;
    setMeta('meta[name="description"]', seo.description);
    setMeta('meta[name="robots"]', seo.robots);
    setMeta('meta[property="og:type"]', seo.type);
    setMeta('meta[property="og:title"]', seo.title);
    setMeta('meta[property="og:description"]', seo.description);
    setMeta('meta[property="og:url"]', seo.canonical);
    setMeta('meta[property="og:image"]', seo.image);
    document.head.querySelector('link[rel="canonical"]')?.setAttribute('href', seo.canonical);
    const schema = document.getElementById('site-schema');
    if (schema) schema.textContent = JSON.stringify(seo.schema);
};
