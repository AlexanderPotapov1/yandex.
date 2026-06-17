<template>
    <section class="card">
        <div class="toolbar">
            <div>
                <h2 style="margin-top: 0;">Отзывы</h2>
                <div class="muted">Показаны отзывы из локальной базы</div>
            </div>
            <div v-if="loading" class="muted">Загрузка...</div>
        </div>

        <div v-if="error" class="error" style="margin: 14px 0;">{{ error }}</div>

        <div v-else>
            <div style="overflow:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Автор</th>
                            <th>Дата</th>
                            <th>Текст</th>
                            <th>Оценка</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="review in reviews" :key="review.id">
                            <td>{{ review.author || '—' }}</td>
                            <td>{{ review.reviewed_at || '—' }}</td>
                            <td style="min-width: 280px;">{{ review.text || '—' }}</td>
                            <td>{{ review.rating ?? '—' }}</td>
                        </tr>
                        <tr v-if="!reviews.length">
                            <td colspan="4" class="muted">Отзывы пока не загружены.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>

<script setup>
defineProps({
    reviews: {
        type: Array,
        default: () => [],
    },
    loading: Boolean,
    error: String,
});
</script>
