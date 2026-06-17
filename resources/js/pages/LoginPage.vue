<template>
    <div class="grid-2">
        <section class="card">
            <div class="stack">
                <div>
                    <h2 style="margin-top: 0;">Вход</h2>
                    <p class="muted">Используйте demo-аккаунт из сидов.</p>
                </div>

                <form class="stack" @submit.prevent="submit">
                    <label class="field">
                        <span class="label">Email</span>
                        <input v-model.trim="form.email" class="input" type="email" autocomplete="email" />
                    </label>

                    <label class="field">
                        <span class="label">Password</span>
                        <input v-model="form.password" class="input" type="password" autocomplete="current-password" />
                    </label>

                    <p v-if="error" class="error">{{ error }}</p>

                    <button class="btn" :disabled="loading">
                        {{ loading ? 'Входим...' : 'Войти' }}
                    </button>
                </form>
            </div>
        </section>

        <aside class="card">
            <h3 style="margin-top: 0;">Демо-доступ</h3>
            <div class="stack">
                <div><span class="muted">Email</span><div>test@example.com</div></div>
                <div><span class="muted">Password</span><div>password</div></div>
                <div class="muted">После входа откроются настройки и управление парсингом организации.</div>
            </div>
        </aside>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { auth } from '../stores/auth';

const router = useRouter();
const loading = ref(false);
const error = ref('');
const form = reactive({
    email: 'test@example.com',
    password: 'password',
});

async function submit() {
    loading.value = true;
    error.value = '';

    try {
        await auth.login({ ...form });
        await router.push('/settings');
    } catch (e) {
        error.value = e?.response?.data?.message || e?.response?.data?.errors?.email?.[0] || 'Не удалось войти';
    } finally {
        loading.value = false;
    }
}
</script>
