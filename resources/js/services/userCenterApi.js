import { apiRequest, jsonBody } from './apiClient';

export function fetchUserCenter() {
    return apiRequest('/api/user/center');
}

export function listSkills(params = {}) {
    const search = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            search.set(key, value);
        }
    });

    const query = search.toString();
    return apiRequest(`/api/skills${query ? `?${query}` : ''}`);
}

export function submitSkill(payload) {
    return apiRequest('/api/skills', {
        method: 'POST',
        body: jsonBody(payload),
    });
}

export function toggleSkillFavorite(skillId) {
    return apiRequest(`/api/skills/${skillId}/favorite`, {
        method: 'POST',
        body: jsonBody({}),
    });
}

export function createSkillPurchaseOrder(skillId, channel) {
    return apiRequest(`/api/skills/${skillId}/purchase-orders`, {
        method: 'POST',
        body: jsonBody({ channel }),
    });
}

export function fetchBillingSummary() {
    return apiRequest('/api/billing/summary');
}

export function fetchBillingPlans() {
    return apiRequest('/api/billing/plans');
}

export function fetchBillingLedger() {
    return apiRequest('/api/billing/ledger');
}

export function createMembershipOrder(planId, channel = 'wechat') {
    return apiRequest('/api/billing/membership-orders', {
        method: 'POST',
        body: jsonBody({ plan_id: planId, channel }),
    });
}

export function createQuotaPackOrder(planId, channel = 'wechat') {
    return apiRequest('/api/billing/quota-pack-orders', {
        method: 'POST',
        body: jsonBody({ plan_id: planId, channel }),
    });
}

export function fetchPaymentOrder(orderId) {
    return apiRequest(`/api/payment-orders/${orderId}`);
}

export function submitPayoutRequest(payload) {
    return apiRequest('/api/payout-requests', {
        method: 'POST',
        body: jsonBody(payload),
    });
}
