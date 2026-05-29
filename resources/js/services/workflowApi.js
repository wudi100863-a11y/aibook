import { apiRequest, jsonBody } from './apiClient';

export function getWorkflow(projectId, chapterId) {
    return apiRequest(`/api/projects/${projectId}/chapters/${chapterId}/workflow`);
}

export function updateWorkflowStep(projectId, chapterId, stepKey, payload) {
    return apiRequest(`/api/projects/${projectId}/chapters/${chapterId}/workflow/${stepKey}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function runWorkflowStepAi(projectId, chapterId, stepKey, payload = {}) {
    return apiRequest(`/api/projects/${projectId}/chapters/${chapterId}/workflow/${stepKey}/run-ai`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}
