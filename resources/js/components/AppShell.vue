<template>
    <div class="app-shell">
        <div class="panel">
            <header class="panel-header toolbar">
                <div>
                    <div class="pill">Yandex Maps parsing prototype</div>
                    <h1 style="margin: 12px 0 6px;">Организация и отзывы</h1>
                    <div class="muted">Laravel API + Vue 3 SPA + queue-driven parser</div>
                </div>
                <button v-if="auth.user" class="btn secondary" @click="onLogout" :disabled="logoutLoading">
                    {{ logoutLoading ? 'Выход...' : 'Выйти' }}
                </button>
            </header>
            <main class="panel-body">
                <router-view />
            </main>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { auth } from '../stores/auth';

const router = useRouter();
const logoutLoading = ref(false);

async function onLogout() {
    logoutLoading.value = true;
    try {
        await auth.logout();
        await router.push('/login');
    } finally {
        logoutLoading.value = false;
    }
}
</script>
