<template>
    <div class="stack">
        <div class="toolbar">
            <div>
                <h2 style="margin-top: 0;">Настройки</h2>
                <div class="muted">Сохранение ссылки, фоновой парсинг и просмотр отзывов</div>
            </div>
            <span v-if="loadingOrganization" class="pill">Загружаем данные...</span>
            <span v-if="polling" class="pill">Парсинг в процессе...</span>
        </div>

        <div class="grid-2">
            <div class="stack">
                <section class="card">
                    <OrganizationForm
                        :initial-url="organization?.yandex_url"
                        :loading="saving"
                        :disabled-submit="loadingOrganization"
                        :refreshing="refreshing"
                        :disabled-refresh="!organization?.id || saving || refreshing || loadingOrganization"
                        :error="formError"
                        @submit="handleSave"
                        @refresh="handleRefresh"
                    />
                </section>

                <OrganizationSummary v-if="organization" :organization="organization" />
            </div>

            <div class="stack">
                <ReviewsTable :reviews="reviews" :loading="reviewsLoading" :error="reviewsError" />
                <Pagination
                    :current-page="meta.current_page"
                    :last-page="meta.last_page"
                    @change="loadReviews"
                />
            </div>
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import OrganizationForm from '../components/OrganizationForm.vue';
import OrganizationSummary from '../components/OrganizationSummary.vue';
import ReviewsTable from '../components/ReviewsTable.vue';
import Pagination from '../components/Pagination.vue';
import { fetchOrganization, fetchReviews, refreshOrganization, saveOrganization } from '../services/organization';

const organization = ref(null);
const reviews = ref([]);
const meta = reactive({
    current_page: 1,
    per_page: 50,
    total: 0,
    last_page: 1,
});

const saving = ref(false);
const refreshing = ref(false);
const loadingOrganization = ref(false);
const reviewsLoading = ref(false);
const formError = ref('');
const reviewsError = ref('');
const polling = ref(false);

let pollTimer = null;
let pollInFlight = false;

function shouldPoll(value) {
    return value && ['pending', 'processing'].includes(value.parse_status);
}

async function loadOrganization() {
    loadingOrganization.value = true;
    try {
        organization.value = await fetchOrganization();
        if (!organization.value) {
            reviews.value = [];
            Object.assign(meta, { current_page: 1, per_page: 50, total: 0, last_page: 1 });
            stopPolling();
            return;
        }

        if (organization.value.parse_status === 'success') {
            stopPolling();
            await loadReviews(1);
        } else {
            startPolling();
        }
    } catch (error) {
        formError.value = error?.response?.data?.message || 'Не удалось загрузить организацию';
    } finally {
        loadingOrganization.value = false;
    }
}

async function handleSave(url) {
    saving.value = true;
    formError.value = '';

    try {
        organization.value = await saveOrganization(url);
        meta.current_page = 1;
        reviews.value = [];
        Object.assign(meta, { current_page: 1, per_page: 50, total: 0, last_page: 1 });
        await waitForStatusUpdates();
    } catch (error) {
        formError.value = error?.response?.data?.message || error?.response?.data?.errors?.url?.[0] || 'Не удалось сохранить ссылку';
    } finally {
        saving.value = false;
    }
}

async function handleRefresh() {
    if (!organization.value?.id) {
        return;
    }

    refreshing.value = true;
    formError.value = '';

    try {
        organization.value = await refreshOrganization();
        reviews.value = [];
        await waitForStatusUpdates();
    } catch (error) {
        formError.value = error?.response?.data?.message || 'Не удалось обновить данные';
    } finally {
        refreshing.value = false;
    }
}

async function loadReviews(page = 1) {
    if (!organization.value || organization.value.parse_status !== 'success') {
        return;
    }

    reviewsLoading.value = true;
    reviewsError.value = '';

    try {
        const data = await fetchReviews(page, 50);
        reviews.value = data.data;
        Object.assign(meta, data.meta);
    } catch (error) {
        reviewsError.value = error?.response?.data?.message || 'Не удалось загрузить отзывы';
    } finally {
        reviewsLoading.value = false;
    }
}

async function refreshOrganizationState() {
    const current = await fetchOrganization();
    organization.value = current;

    if (!current) {
        stopPolling();
        reviews.value = [];
        return;
    }

    if (current.parse_status === 'success') {
        stopPolling();
        await loadReviews(meta.current_page || 1);
    }

    if (current.parse_status === 'failed') {
        stopPolling();
    }
}

async function waitForStatusUpdates() {
    startPolling();
    await refreshOrganizationState();
}

function startPolling() {
    if (pollTimer) {
        return;
    }

    polling.value = true;
    pollTimer = setInterval(async () => {
        if (loadingOrganization.value || pollInFlight) {
            return;
        }

        pollInFlight = true;
        try {
            await refreshOrganizationState();
        } catch (error) {
            stopPolling();
        } finally {
            pollInFlight = false;
        }
    }, 2500);
}

function stopPolling() {
    polling.value = false;
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

watch(
    () => organization.value?.parse_status,
    (status) => {
        if (shouldPoll(organization.value)) {
            startPolling();
        } else {
            stopPolling();
        }
    }
);

onMounted(loadOrganization);
onBeforeUnmount(stopPolling);
</script>
