import { apiRequest, jsonBody } from './apiClient';

export function fetchSession() {
    return apiRequest('/api/session');
}

export function login(payload) {
    return apiRequest('/api/login', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function register(payload) {
    return apiRequest('/api/register', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function logout() {
    return apiRequest('/api/logout', {
        method: 'POST',
        body: jsonBody({}),
    });
}
