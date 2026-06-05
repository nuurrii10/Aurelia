const API_BASE = window.location.pathname.includes('/sites/') ? '../../backend/api' : '../backend/api';
const IMG_BASE = window.location.pathname.includes('/sites/') ? '../../backend/productpictures/' : '../backend/productpictures/';

function apiGet(endpoint, params = {}) {
    const url = new URL(`${API_BASE}/${endpoint}`, window.location.href);
    Object.entries(params).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
    });
    return $.getJSON(url.toString());
}

function apiPost(endpoint, data = {}) {
    return $.ajax({
        url: `${API_BASE}/${endpoint}`,
        method: 'POST',
        data: JSON.stringify(data),
        contentType: 'application/json',
        dataType: 'json'
    });
}

function showMessage(message, type = 'info') {
    $('#message').html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
}

function money(value) {
    return Number(value || 0).toFixed(2).replace('.', ',') + ' €';
}
