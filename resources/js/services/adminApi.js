import { apiRequest, jsonBody } from './apiClient';

export function dashboard() {
    return apiRequest('/api/admin/dashboard');
}

export function createInvitation(payload) {
    return apiRequest('/api/admin/invitations', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function createModelConfig(payload) {
    return apiRequest('/api/admin/model-configs', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateModelConfig(configId, payload) {
    return apiRequest(`/api/admin/model-configs/${configId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function deleteModelConfig(configId) {
    return apiRequest(`/api/admin/model-configs/${configId}`, {
        method: 'DELETE',
        body: jsonBody({}),
    });
}

export function createAnnouncement(payload) {
    return apiRequest('/api/admin/announcements', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function auditProject(projectId, payload) {
    return apiRequest(`/api/admin/projects/${projectId}/audit`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateSkill(skillId, payload) {
    return apiRequest(`/api/admin/skills/${skillId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function createBillingPlan(payload) {
    return apiRequest('/api/admin/billing-plans', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updateBillingPlan(planId, payload) {
    return apiRequest(`/api/admin/billing-plans/${planId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function deleteBillingPlan(planId) {
    return apiRequest(`/api/admin/billing-plans/${planId}`, {
        method: 'DELETE',
        body: jsonBody({}),
    });
}

export function updateBillingSettings(payload) {
    return apiRequest('/api/admin/billing-settings', {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function updatePaymentGateway(channel, payload) {
    return apiRequest(`/api/admin/payment-gateways/${channel}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}

export function markPaymentOrderPaid(orderId) {
    return apiRequest(`/api/admin/payment-orders/${orderId}/mark-paid`, {
        method: 'POST',
        body: jsonBody({}),
    });
}

export function adjustUserQuota(userId, payload) {
    return apiRequest(`/api/admin/users/${userId}/quota-adjustments`, {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function updatePayoutRequest(payoutId, payload) {
    return apiRequest(`/api/admin/payout-requests/${payoutId}`, {
        method: 'PATCH',
        body: jsonBody(payload),
    });
}
