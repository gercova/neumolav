<script setup>
import { inject } from 'vue';

const shell = inject('shell');
</script>

<template>
    <div class="clinic">
        <dl class="clinic__data">
            <div>
                <dt>Dirección</dt>
                <dd>{{ shell.address }}<br>{{ shell.city }}, {{ shell.region }}</dd>
            </div>
            <div>
                <dt>Horario</dt>
                <dd v-for="day in shell.hours" :key="day.days" class="clinic__hours"><span>{{ day.days }}</span> <span>{{ day.label }}</span></dd>
            </div>
            <div>
                <dt>Teléfono y WhatsApp</dt>
                <dd><a :href="shell.phoneHref">{{ shell.phone }}</a></dd>
                <dd v-if="shell.whatsAppUrl"><a :href="shell.whatsAppUrl" target="_blank" rel="noopener">Escribir por WhatsApp</a></dd>
            </div>
            <div>
                <dt>Correo</dt>
                <dd><a :href="`mailto:${shell.email}`">{{ shell.email }}</a></dd>
            </div>
        </dl>
        <iframe
            v-if="shell.mapUrl"
            class="clinic__map"
            :src="shell.mapUrl"
            :title="`Mapa de ${shell.name} en ${shell.city}`"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen
        ></iframe>
    </div>
</template>
