<template>
    <form class="stack" @submit.prevent="$emit('submit', url)">
        <label class="field">
            <span class="label">Ссылка на карточку организации в Яндекс.Картах</span>
            <input
                v-model.trim="url"
                class="input"
                type="url"
                placeholder="https://yandex.ru/maps/org/..."
            />
        </label>
        <p v-if="error" class="error">{{ error }}</p>
        <div class="toolbar">
            <button class="btn" :disabled="loading || disabledSubmit">
                {{ loading ? 'Сохраняем...' : 'Сохранить и запустить парсинг' }}
            </button>
            <button type="button" class="btn secondary" @click="$emit('refresh')" :disabled="refreshing || disabledRefresh">
                {{ refreshing ? 'Обновляем...' : 'Обновить данные' }}
            </button>
        </div>
    </form>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    loading: Boolean,
    disabledSubmit: Boolean,
    refreshing: Boolean,
    disabledRefresh: Boolean,
    error: String,
    initialUrl: String,
});

defineEmits(['submit', 'refresh']);

const url = ref(props.initialUrl || '');

watch(
    () => props.initialUrl,
    (value) => {
        url.value = value || '';
    }
);
</script>
