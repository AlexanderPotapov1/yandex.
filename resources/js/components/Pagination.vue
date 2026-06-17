<template>
    <div v-if="lastPage > 1" class="pagination">
        <button :disabled="currentPage <= 1" @click="$emit('change', currentPage - 1)">Назад</button>
        <button
            v-for="page in pages"
            :key="page"
            :class="{ active: page === currentPage }"
            @click="$emit('change', page)"
        >
            {{ page }}
        </button>
        <button :disabled="currentPage >= lastPage" @click="$emit('change', currentPage + 1)">Вперёд</button>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    currentPage: Number,
    lastPage: Number,
});

defineEmits(['change']);

const pages = computed(() => {
    const total = props.lastPage || 1;
    const current = props.currentPage || 1;
    const start = Math.max(1, current - 2);
    const end = Math.min(total, start + 4);
    const result = [];
    for (let page = start; page <= end; page += 1) {
        result.push(page);
    }
    return result;
});
</script>
