/**
 * api.js
 * ----------------------------------------------------------------------------
 * Gemeinsame Hilfsfunktionen für alle Seiten: zentrale AJAX-Aufrufe ans
 * PHP-Backend (Kommunikation per JSON) sowie kleine Helfer für Meldungen
 * und Preisformatierung.
 */

// Pfade zum Backend relativ bestimmen: Seiten in /sites/ liegen eine Ebene
// tiefer als index.html, daher der ".."-Unterschied.
const API_BASE = window.location.pathname.includes('/sites/') ? '../../backend/api' : '../backend/api';
const IMG_BASE = window.location.pathname.includes('/sites/') ? '../../backend/productpictures/' : '../backend/productpictures/';

/**
 * GET-Anfrage ans Backend. params werden als Query-String angehängt
 * (leere Werte werden weggelassen). Gibt ein jQuery-Promise mit JSON zurück.
 */
function apiGet(endpoint, params = {}) {
    const url = new URL(`${API_BASE}/${endpoint}`, window.location.href);
    Object.entries(params).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
    });
    return $.getJSON(url.toString());
}

/**
 * POST-Anfrage ans Backend. Daten werden als JSON-Body gesendet.
 */
function apiPost(endpoint, data = {}) {
    return $.ajax({
        url: `${API_BASE}/${endpoint}`,
        method: 'POST',
        data: JSON.stringify(data),
        contentType: 'application/json',
        dataType: 'json'
    });
}

/** Zeigt eine Bootstrap-Hinweismeldung im Element #message an. */
function showMessage(message, type = 'info') {
    $('#message').html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
}

/** Formatiert einen Betrag als deutschen Euro-Preis (z. B. "199,90 €"). */
function money(value) {
    return Number(value || 0).toFixed(2).replace('.', ',') + ' €';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}