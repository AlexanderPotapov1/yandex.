import axios from 'axios';

export const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
});

export function installApi() {
    // Sanctum uses the XSRF-TOKEN cookie, so keep Axios on the default cookie-based flow.
}
