<script setup>
import { inject } from 'vue';
import AppointmentForm from './AppointmentForm.vue';
import ClinicInfo from './ClinicInfo.vue';
import PostList from './PostList.vue';
import SpirometryChart from './SpirometryChart.vue';

defineProps({ page: { type: Object, required: true } });
const shell = inject('shell');
</script>

<template>
    <section class="hero wrap">
        <div class="hero__text">
            <h1>Neumología en {{ shell.city }}, con los exámenes en el mismo consultorio</h1>
            <p class="lead">Diagnóstico, tratamiento y control de asma, EPOC, tos crónica, falta de aire y otras enfermedades respiratorias.</p>
            <div class="hero__actions">
                <RouterLink to="/#cita" class="btn btn--primary">Reservar cita</RouterLink>
                <RouterLink to="/posts" class="btn btn--quiet">Ver servicios</RouterLink>
            </div>
        </div>
        <figure class="hero__photo">
            <img
                :src="shell.images.office"
                width="900"
                height="960"
                alt="Médico neumólogo junto al equipo de función pulmonar del consultorio"
                fetchpriority="high"
            >
            <figcaption v-if="shell.doctor">{{ shell.doctor }}, médico neumólogo</figcaption>
        </figure>
    </section>

    <section v-if="page.services.length" class="wrap section">
        <div class="section__head">
            <h2>Exámenes y procedimientos</h2>
            <p>Conozca en qué consiste cada uno antes de venir.</p>
        </div>
        <PostList :items="page.services" />
    </section>

    <SpirometryChart />

    <section id="cita" class="booking">
        <div class="wrap booking__grid">
            <div class="booking__intro">
                <h2>Reserve su cita</h2>
                <p>Complete el formulario y lo atendemos por WhatsApp.</p>
                <ol class="steps">
                    <li><b>Llene sus datos.</b> Guardamos un pre-registro de su historia clínica.</li>
                    <li><b>Envíe el mensaje.</b> Se abre WhatsApp con la solicitud ya escrita.</li>
                    <li><b>Espere la confirmación.</b> El consultorio le responde con el día y la hora.</li>
                </ol>
                <p class="booking__urgent">Este formulario no es para emergencias. Si le falta el aire en reposo o tiene los labios morados, acuda a emergencias o llame al 106.</p>
            </div>
            <AppointmentForm />
        </div>
    </section>

    <section v-if="page.articles.length" class="wrap section">
        <div class="section__head"><h2>Para entender su diagnóstico</h2></div>
        <PostList :items="page.articles" />
    </section>

    <section class="wrap section">
        <div class="section__head"><h2>Cómo llegar</h2></div>
        <ClinicInfo />
    </section>
</template>
