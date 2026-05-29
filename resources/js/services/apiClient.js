function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function syncCsrfToken(token) {
    if (!token) return;

    let meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta) {
        meta = document.createElement('meta');
        meta.setAttribute('name', 'csrf-token');
        document.head.appendChild(meta);
    }

    meta.setAttribute('content', token);
}

export async function apiRequest(path, options = {}) {
    const response = await request(path, options);
    const data = await response.json().catch(() => ({}));
    syncCsrfToken(data.csrf_token);

    if (response.status === 419 && await refreshCsrfToken()) {
        const retryResponse = await request(path, options);
        const retryData = await retryResponse.json().catch(() => ({}));
        syncCsrfToken(retryData.csrf_token);
        return handleResponse(retryResponse, retryData);
    }

    return handleResponse(response, data);
}

function request(path, options = {}) {
    return fetch(path, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.headers || {}),
        },
        ...options,
    });
}

async function refreshCsrfToken() {
    const response = await request('/api/session', { method: 'GET' });
    const data = await response.json().catch(() => ({}));
    syncCsrfToken(data.csrf_token);

    return response.ok && Boolean(data.csrf_token);
}

function handleResponse(response, data) {
    if (!response.ok) {
        const validationMessage = Object.values(data.errors || {})[0]?.[0];
        throw new Error(validationMessage || data.message || '请求失败，请稍后重试');
    }

    return data;
}

export function jsonBody(payload) {
    return JSON.stringify(payload ?? {});
}
