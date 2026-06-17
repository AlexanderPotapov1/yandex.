import { createRouter, createWebHistory } from 'vue-router';
import { auth } from '../stores/auth';
import LoginPage from '../pages/LoginPage.vue';
import SettingsPage from '../pages/SettingsPage.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/settings' },
        { path: '/login', component: LoginPage, meta: { guestOnly: true } },
        { path: '/settings', component: SettingsPage, meta: { requiresAuth: true } },
    ],
});

router.beforeEach(async (to) => {
    if (!auth.initialized.value) {
        await auth.bootstrap();
    }

    if (to.meta.requiresAuth && !auth.user.value) {
        return '/login';
    }

    if (to.meta.guestOnly && auth.user.value) {
        return '/settings';
    }

    return true;
});

export default router;
