/**
 * account.js
 * ----------------------------------------------------------------------------
 * Frontend-Logik für "Mein Konto":
 *  - Stammdaten anzeigen/bearbeiten
 *  - Zahlungsmethoden anzeigen/hinzufügen (Karte oder PayPal)
 *  - Bestellhistorie anzeigen und Rechnung drucken
 */

$(document).ready(function () {
    loadProfile();
    loadPayments();
    loadOrders();
    togglePaymentFields(); // initialen Zustand der Kartenfelder setzen

    // Stammdaten speichern (Passwort zur Bestätigung wird mitgeschickt).
    $('#profileForm').on('submit', function (e) {
        e.preventDefault();
        apiPost('account.php?action=updateProfile', Object.fromEntries(new FormData(this).entries()))
            .done(res => showMessage(res.message, 'success'))
            .fail(xhr => showMessage(xhr.responseJSON?.message || 'Speichern fehlgeschlagen.', 'danger'));
    });

    // Neue Zahlungsmethode hinzufügen.
    $('#paymentForm').on('submit', function (e) {
        e.preventDefault();
        apiPost('account.php?action=addPayment', Object.fromEntries(new FormData(this).entries()))
            .done(res => { showMessage(res.message, 'success'); loadPayments(); this.reset(); togglePaymentFields(); })
            .fail(xhr => showMessage(xhr.responseJSON?.message || 'Zahlungsmethode fehlgeschlagen.', 'danger'));
    });

    // Bei Wechsel der Zahlungsart die Kartenfelder ein-/ausblenden.
    $('#accPaymentType').on('change', togglePaymentFields);
});

/**
 * Blendet die Kartennummer aus, wenn PayPal gewählt ist (PayPal hat keine
 * Kartennummer), und entfernt dann auch die HTML5-Pflicht für das Feld.
 */
function togglePaymentFields() {
    const isPaypal = $('#accPaymentType').val() === 'PayPal';
    $('#accCardNumberWrap').toggle(!isPaypal);
    $('#accCardNumber').prop('required', !isPaypal);
    if (isPaypal) $('#accCardNumber').val('');
}

// Stammdaten laden und ins Formular eintragen (Feldname = Spaltenname).
function loadProfile() {
    apiGet('account.php', { action: 'profile' }).done(function (res) {
        Object.entries(res.profile).forEach(([key, value]) => $(`[name="${key}"]`).val(value));
    }).fail(() => window.location.href = 'login.html');
}

// Vorhandene Zahlungsmethoden auflisten (sensible Daten sind maskiert).
function loadPayments() {
    apiGet('account.php', { action: 'payments' }).done(function (res) {
        $('#paymentList').html(res.payments.map(p => `<li>${p.payment_type}: ${p.masked_card} (${p.card_holder})</li>`).join('') || '<li>Keine Zahlungsmethoden.</li>');
    });
}

// Bestellhistorie laden (nach Datum aufsteigend) inkl. Rechnungs-Button.
function loadOrders() {
    apiGet('orders.php', { action: 'myOrders' }).done(function (res) {
        let html = '<table class="table bg-white"><tr><th>Nr.</th><th>Datum</th><th>Status</th><th>Summe</th><th></th></tr>';
        res.orders.forEach(o => html += `<tr><td>${o.id}</td><td>${o.order_date}</td><td>${o.status}</td><td>${money(o.total_amount)}</td><td><button class="btn btn-sm btn-outline-secondary me-1 orderDetailsBtn" data-id="${o.id}">Details</button><button class="btn btn-sm btn-outline-dark invoiceBtn" data-id="${o.id}">Rechnung</button></td></tr>`);
        html += '</table>';
        $('#ordersList').html(html);
    });
}

// "Details" einer eigenen Bestellung anzeigen (Positionen, Datum, Summe inkl. Rabatt).
$(document).on('click', '.orderDetailsBtn', function () {
    apiGet('orders.php', { action: 'details', id: $(this).data('id') }).done(function (res) {
        const o = res.order;
        // Zwischensumme aus den sichtbaren Positionen; Rabatt = Differenz zur Bestellsumme.
        const gross = res.items.reduce((s, i) => s + Number(i.product_price) * Number(i.quantity), 0);
        const discount = gross - Number(o.total_amount);
        let rows = res.items.map(i => `<tr><td>${i.product_name}</td><td>${i.quantity}</td><td>${money(i.product_price)}</td><td>${money(i.product_price * i.quantity)}</td></tr>`).join('');
        if (!rows) rows = '<tr><td colspan="4">Keine sichtbaren Positionen.</td></tr>';
        let totals = `<tr><th colspan="3" class="text-end">Zwischensumme</th><th>${money(gross)}</th></tr>`;
        if (discount > 0.005) totals += `<tr><th colspan="3" class="text-end">Gutschein/Rabatt</th><th>-${money(discount)}</th></tr>`;
        totals += `<tr><th colspan="3" class="text-end">Gesamt</th><th>${money(o.total_amount)}</th></tr>`;
        $('#customerOrderDetails').html(`
            <div class="card p-3">
                <h4 class="mb-1">Bestellung #${o.id}</h4>
                <p class="text-muted">Datum: ${o.order_date} &middot; Status: ${o.status}</p>
                <table class="table bg-white mb-0">
                    <tr><th>Produkt</th><th>Menge</th><th>Preis</th><th>Summe</th></tr>
                    ${rows}${totals}
                </table>
            </div>`);
        $('html, body').animate({ scrollTop: $('#customerOrderDetails').offset().top - 80 }, 200);
    }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Details konnten nicht geladen werden.', 'danger'));
});

// Rechnung erzeugen/abrufen und in einem neuen Fenster zum Drucken anzeigen.
$(document).on('click', '.invoiceBtn', function () {
    apiGet('orders.php', { action: 'invoice', id: $(this).data('id') }).done(function (res) {
        const o = res.order;
        // Zwischensumme + evtl. Gutscheinrabatt nachvollziehbar darstellen.
        const gross = res.items.reduce((s, i) => s + Number(i.product_price) * Number(i.quantity), 0);
        const discount = gross - Number(o.total_amount);
        let rows = res.items.map(i => `<tr><td>${i.product_name}</td><td>${i.quantity}</td><td>${money(i.product_price)}</td><td>${money(i.product_price * i.quantity)}</td></tr>`).join('');
        let totals = `<tr><td colspan="3" style="text-align:right"><b>Zwischensumme</b></td><td>${money(gross)}</td></tr>`;
        if (discount > 0.005) totals += `<tr><td colspan="3" style="text-align:right"><b>Gutschein/Rabatt</b></td><td>-${money(discount)}</td></tr>`;
        totals += `<tr><td colspan="3" style="text-align:right"><b>Gesamt</b></td><td><b>${money(o.total_amount)}</b></td></tr>`;
        const win = window.open('', '_blank');
        win.document.write(`<html><head><title>Rechnung ${o.invoice_number}</title><style>body{font-family:Arial;margin:40px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:8px}</style></head><body>
        <h1>Aurelia Rechnung</h1><p><b>Rechnungsnummer:</b> ${o.invoice_number}<br><b>Datum:</b> ${o.order_date}</p><p>${o.firstname} ${o.lastname}<br>${o.address}<br>${o.zip} ${o.city}</p>
        <table><tr><th>Produkt</th><th>Menge</th><th>Preis</th><th>Summe</th></tr>${rows}${totals}</table><button onclick="window.print()">Drucken</button></body></html>`);
        win.document.close();
    });
});