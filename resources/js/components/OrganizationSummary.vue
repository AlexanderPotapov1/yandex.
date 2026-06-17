<template>
    <section class="card">
        <div class="toolbar" style="align-items:flex-start;">
            <div>
                <h2 style="margin-top: 0;">Организация</h2>
                <div class="muted">Состояние парсинга и основные показатели</div>
            </div>
            <span class="pill" :class="statusClass">{{ organization.parse_status }}</span>
        </div>

        <div class="stack" style="margin-top: 16px;">
            <div><span class="muted">Название:</span> {{ organization.title || '—' }}</div>
            <div><span class="muted">Средний рейтинг:</span> {{ organization.rating ?? '—' }}</div>
            <div><span class="muted">Количество оценок:</span> {{ organization.ratings_count ?? 0 }}</div>
            <div><span class="muted">Количество отзывов:</span> {{ organization.reviews_count ?? 0 }}</div>
            <div v-if="organization.parse_error" class="error">{{ organization.parse_error }}</div>
            <div v-if="organization.last_parsed_at" class="muted">Последний парсинг: {{ organization.last_parsed_at }}</div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    organization: {
        type: Object,
        required: true,
    },
});

const statusClass = computed(() => `status-${props.organization.parse_status}`);
</script>
