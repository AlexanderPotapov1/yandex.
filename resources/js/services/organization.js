import { api } from './api';

export async function fetchOrganization() {
    const { data } = await api.get('/organization');
    return data.organization;
}

export async function saveOrganization(url) {
    const { data } = await api.post('/organization', { url });
    return data.organization;
}

export async function refreshOrganization() {
    const { data } = await api.post('/organization/refresh');
    return data.organization;
}

export async function fetchReviews(page = 1, perPage = 50) {
    const { data } = await api.get('/organization/reviews', {
        params: { page, per_page: perPage },
    });

    return data;
}
