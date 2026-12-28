<script setup>
import { computed, ref } from 'vue';

// Curvas flujo-volumen esquemáticas: [volumen en litros, flujo en litros por segundo]
const PATTERNS = [
    {
        id: 'normal',
        label: 'Normal',
        text: 'El aire sale con fuerza al inicio y el flujo baja de forma casi recta hasta vaciar los pulmones.',
        path: [[0, 0], [0.12, 6.5, 0.35, 9, 0.6, 9], [1.0, 9, 2.8, 5, 4.8, 0]],
    },
    {
        id: 'obstruccion',
        label: 'Obstrucción',
        text: 'El aire encuentra resistencia: el pico es más bajo y la curva se hunde. Es el patrón que suele verse en el asma y la EPOC.',
        path: [[0, 0], [0.1, 3.8, 0.25, 5.2, 0.45, 5.2], [0.8, 5.2, 0.9, 1.2, 4.3, 0]],
    },
    {
        id: 'restriccion',
        label: 'Restricción',
        text: 'Entra menos aire del esperado: la curva mantiene su forma, pero es más angosta. Puede verse en la fibrosis pulmonar y se confirma con otros exámenes.',
        path: [[0, 0], [0.1, 5, 0.25, 7.2, 0.45, 7.2], [0.75, 7.2, 1.6, 4.4, 2.7, 0]],
    },
];

const X = (volume) => 56 + volume * 88;
const Y = (flow) => 290 - flow * 27;

const toPath = (segments) => segments
    .map((points, i) => (i ? 'C' : 'M') + points.map((n, j) => (j % 2 ? Y(n) : X(n)).toFixed(1)).join(' '))
    .join(' ');

const active = ref('obstruccion');
const current = computed(() => PATTERNS.find((p) => p.id === active.value));
const normalPath = toPath(PATTERNS[0].path);
</script>

<template>
    <section class="spiro">
        <div class="wrap spiro__grid">
            <div>
                <h2>Qué muestra una espirometría</h2>
                <p>Usted sopla con fuerza en una boquilla y el equipo dibuja cuánto aire sale y con qué rapidez. La forma de la curva orienta al médico.</p>
                <div class="spiro__options" role="group" aria-label="Elegir un patrón de la curva">
                    <button
                        v-for="p in PATTERNS"
                        :key="p.id"
                        type="button"
                        :aria-pressed="active === p.id"
                        @click="active = p.id"
                    >{{ p.label }}</button>
                </div>
                <p class="spiro__text" aria-live="polite">{{ current.text }}</p>
                <RouterLink to="/#cita" class="btn btn--light">Reservar cita</RouterLink>
            </div>
            <figure>
                <svg viewBox="0 0 520 340" role="img" :aria-label="`Curva flujo-volumen, patrón: ${current.label}. ${current.text}`">
                    <g class="spiro__grid-lines">
                        <line v-for="f in [2, 4, 6, 8, 10]" :key="`f${f}`" :x1="X(0)" :x2="X(5)" :y1="Y(f)" :y2="Y(f)" />
                        <line v-for="v in [1, 2, 3, 4, 5]" :key="`v${v}`" :x1="X(v)" :x2="X(v)" :y1="Y(0)" :y2="Y(10)" />
                    </g>
                    <path class="spiro__axis" :d="`M${X(0)} ${Y(10)} V${Y(0)} H${X(5)}`" />
                    <g class="spiro__labels">
                        <text v-for="v in [1, 2, 3, 4, 5]" :key="v" :x="X(v)" :y="Y(0) + 18" text-anchor="middle">{{ v }}</text>
                        <text v-for="f in [2, 4, 6, 8, 10]" :key="f" :x="X(0) - 10" :y="Y(f) + 4" text-anchor="end">{{ f }}</text>
                        <text :x="X(2.5)" :y="Y(0) + 40" text-anchor="middle">Aire que sale (litros)</text>
                        <text :x="X(5)" :y="Y(10) + 18" text-anchor="end">Rapidez (litros por segundo)</text>
                    </g>
                    <path v-if="active !== 'normal'" class="spiro__reference" :d="normalPath" />
                    <path :key="active" class="spiro__curve" pathLength="1" :d="toPath(current.path)" />
                </svg>
                <figcaption>
                    <span v-if="active !== 'normal'">La línea punteada es una curva normal. </span>Esquema referencial: el diagnóstico lo hace el médico con su examen y su historia.
                </figcaption>
            </figure>
        </div>
    </section>
</template>
