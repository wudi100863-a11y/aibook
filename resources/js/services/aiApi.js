import { apiRequest, jsonBody } from './apiClient';

export function runAi(projectId, payload) {
    return apiRequest(`/api/projects/${projectId}/ai/run`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function fetchMessages(projectId) {
    return apiRequest(`/api/projects/${projectId}/ai/messages`);
}

export function fetchAiJob(jobId) {
    return apiRequest(`/api/ai-jobs/${jobId}`);
}

export function listSelectableModels() {
    return apiRequest('/api/ai-models/selectable');
}

export function acceptCandidate(projectId, candidateId, mode = 'append') {
    return apiRequest(`/api/projects/${projectId}/draft-candidates/${candidateId}/accept`, {
        method: 'POST',
        body: jsonBody({ mode }),
    });
}

export function discardCandidate(projectId, candidateId) {
    return apiRequest(`/api/projects/${projectId}/draft-candidates/${candidateId}/discard`, {
        method: 'POST',
        body: jsonBody({}),
    });
}
