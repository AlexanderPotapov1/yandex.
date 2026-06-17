import { computed, reactive } from 'vue';
import { api } from '../services/api';

const state = reactive({
    user: null,
    initialized: false,
});

async function bootstrap() {
    if (state.initialized) {
        return;
    }

    try {
        const { data } = await api.get('/user');
        state.user = data.user ?? null;
    } catch (error) {
        state.user = null;
    } finally {
        state.initialized = true;
    }
}

async function login(payload) {
    await api.get('/sanctum/csrf-cookie', { baseURL: '/' });
    await api.post('/login', payload);
    const { data } = await api.get('/user');
    state.user = data.user;
    return data.user;
}

async function logout() {
    await api.post('/logout');
    state.user = null;
}

export const auth = {
    user: computed(() => state.user),
    initialized: computed(() => state.initialized),
    bootstrap,
    login,
    logout,
};
