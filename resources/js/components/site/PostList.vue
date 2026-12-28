<script setup>
import { ref } from 'vue';

defineProps({
    items: { type: Array, required: true },
    level: { type: String, default: 'h3' },
});

const broken = ref({});
</script>

<template>
    <ul class="post-list">
        <li v-for="item in items" :key="item.href" class="post-list__item">
            <img
                v-if="item.image && !broken[item.href]"
                class="post-list__image"
                :src="item.image"
                :alt="item.alt"
                width="320"
                height="240"
                loading="lazy"
                decoding="async"
                @error="broken[item.href] = true"
            >
            <div>
                <component :is="level" class="post-list__title">
                    <RouterLink :to="item.href">{{ item.title }}</RouterLink>
                </component>
                <p>{{ item.summary }}</p>
            </div>
        </li>
    </ul>
</template>
