import { apiRequest, jsonBody } from './apiClient';

export function fetchTenChapterGuide(projectId) {
    return apiRequest(`/api/projects/${projectId}/ten-chapter-guide`);
}

export function runTenChapterGuideAction(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}/ten-chapter-guide/actions`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}
