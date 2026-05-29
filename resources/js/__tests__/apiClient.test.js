import { beforeEach, describe, expect, it, vi } from 'vitest';
import { apiRequest } from '../services/apiClient';

function jsonResponse(status, body) {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(body),
    };
}

describe('apiClient', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="old-token">';
        global.fetch = vi.fn();
    });

    it('refreshes csrf token and retries once after a 419 response', async () => {
        global.fetch
            .mockResolvedValueOnce(jsonResponse(419, {}))
            .mockResolvedValueOnce(jsonResponse(200, { user: null, csrf_token: 'fresh-token' }))
            .mockResolvedValueOnce(jsonResponse(200, { ok: true, csrf_token: 'fresh-token' }));

        await expect(apiRequest('/api/projects/1/ai/run', {
            method: 'POST',
            body: JSON.stringify({ instruction: 'hello' }),
        })).resolves.toEqual({ ok: true, csrf_token: 'fresh-token' });

        expect(global.fetch).toHaveBeenCalledTimes(3);
        expect(global.fetch.mock.calls[0][1].headers['X-CSRF-TOKEN']).toBe('old-token');
        expect(global.fetch.mock.calls[1][0]).toBe('/api/session');
        expect(global.fetch.mock.calls[2][1].headers['X-CSRF-TOKEN']).toBe('fresh-token');
        expect(document.querySelector('meta[name="csrf-token"]').content).toBe('fresh-token');
    });
});
