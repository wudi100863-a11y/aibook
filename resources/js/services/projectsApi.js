import { apiRequest, jsonBody } from './apiClient';

export function listProjects() {
    return apiRequest('/api/projects');
}

export function getProject(projectId) {
    return apiRequest(`/api/projects/${projectId}`);
}

export function createProject(payload) {
    return apiRequest('/api/projects', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateProject(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function deleteProject(projectId) {
    return apiRequest(`/api/projects/${projectId}`, {
        method: 'DELETE',
        body: jsonBody({}),
    });
}

export function createWorldItem(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}/world-items`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateWorldItem(projectId, itemId, payload) {
    return apiRequest(`/api/projects/${projectId}/world-items/${itemId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function deleteWorldItem(projectId, itemId) {
    return apiRequest(`/api/projects/${projectId}/world-items/${itemId}`, {
        method: 'DELETE',
        body: jsonBody({}),
    });
}

export function createStoryNode(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}/story-nodes`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function createChapter(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}/chapters`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateChapter(projectId, chapterId, payload) {
    return apiRequest(`/api/projects/${projectId}/chapters/${chapterId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}
