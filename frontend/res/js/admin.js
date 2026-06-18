/**
 * admin.js
 * ----------------------------------------------------------------------------
 * Frontend-Logik für die Admin-Bereiche:
 *  - Produkte: anlegen, BEARBEITEN, löschen
 *  - Kunden: auflisten, aktiv/inaktiv schalten
 *  - Bestellungen: auflisten, Details ansehen, Status ändern, Positionen entfernen
 *  - Gutscheine: anlegen, auflisten
 *
 * Welche Funktionen geladen werden, hängt davon ab, welche Elemente auf der
 * jeweiligen Seite vorhanden sind (geprüft per $('#id').length).
 */

// Zwischenspeicher der zuletzt geladenen Admin-Produkte, damit der
// "Bearbeiten"-Button das Formular ohne erneuten Server-Aufruf befüllen kann.
let adminProductsCache = [];

$(document).ready(function () {
    if ($('#adminProducts').length) { loadAdminProducts(); loadCategoriesForAdmin(); }
    if ($('#customersList').length) loadCustomers();
    if ($('#adminOrders').length) loadAdminOrders();
    if ($('#voucherList').length) loadVouchers();
});

/* =========================================================================
 *  PRODUKTE
 * ========================================================================= */

// Kategorien in die Auswahlbox des Produktformulars laden.
function loadCategoriesForAdmin() {
    apiGet('products.php', { action: 'categories' }).done(res => {
        $('#categoryId').html(res.categories.map(c => `<option value="${c.id}">${c.name}</option>`).join(''));
    });
}

// Produktliste laden und mit Bearbeiten-/Löschen-Buttons darstellen.
function loadAdminProducts() {
    apiGet('admin.php', { action: 'products' }).done(res => {
        adminProductsCache = res.products; // für das Bearbeiten merken
        let html = '<table class="table bg-white align-middle"><tr><th>ID</th><th>Name</th><th>Preis</th><th>Status</th><th></th></tr>';
        res.products.forEach(p => {
            html += `<tr>
                <td>${p.id}</td>
                <td>${p.name}</td>
                <td>${money(p.price)}</td>
                <td>${p.is_active == 1 ? 'aktiv' : 'inaktiv'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-dark editProduct me-1" data-id="${p.id}">Bearbeiten</button>
                    <button class="btn btn-sm btn-danger delProduct" data-id="${p.id}">Löschen</button>
                </td>
            </tr>`;
        });
        $('#adminProducts').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}

// Produkt anlegen ODER aktualisieren (FormData wegen optionalem Datei-Upload).
$('#productForm').on('submit', function (e) {
    e.preventDefault();
    $.ajax({
        url: `${API_BASE}/admin.php?action=saveProduct`,
        method: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(res => {
        showMessage(res.message, 'success');
        resetProductForm();      // zurück in den "Anlegen"-Modus
        loadAdminProducts();
    }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Produkt konnte nicht gespeichert werden.', 'danger'));
});

// "Bearbeiten" geklickt: Produktdaten aus dem Cache ins Formular füllen.
$(document).on('click', '.editProduct', function () {
    const id = $(this).data('id');
    const p = adminProductsCache.find(x => x.id == id);
    if (!p) return;

    $('#productId').val(p.id);              // versteckte id -> Backend macht UPDATE
    $('#oldImage').val(p.image_path);       // bisheriges Bild behalten, wenn kein neues hochgeladen wird
    $('#prodName').val(p.name);
    $('#categoryId').val(p.category_id);
    $('#prodRating').val(p.rating);
    $('#prodPrice').val(p.price);
    $('#prodDescription').val(p.description);

    // Formular in den Bearbeiten-Modus umschalten.
    $('#formTitle').text('Produkt bearbeiten (ID ' + p.id + ')');
    $('#saveBtn').text('Aktualisieren');
    $('#cancelEdit').removeClass('d-none');

    // Zum Formular nach oben scrollen.
    $('html, body').animate({ scrollTop: $('#productForm').offset().top - 80 }, 200);
});

// "Abbrechen" im Bearbeiten-Modus: Formular leeren und zurück auf "Anlegen".
$(document).on('click', '#cancelEdit', function () {
    resetProductForm();
});

// Setzt das Produktformular in den Ausgangszustand (Anlegen) zurück.
function resetProductForm() {
    const form = document.getElementById('productForm');
    if (form) form.reset();
    $('#productId').val('');
    $('#oldImage').val('');
    $('#formTitle').text('Produkt hinzufügen');
    $('#saveBtn').text('Speichern');
    $('#cancelEdit').addClass('d-none');
}

// Produkt löschen (Soft-Delete im Backend).
$(document).on('click', '.delProduct', function () {
    apiPost('admin.php?action=deleteProduct', { id: $(this).data('id') }).done(() => loadAdminProducts());
});

/* =========================================================================
 *  KUNDEN
 * ========================================================================= */

// Kundenliste laden und mit Aktiv/Inaktiv-Button darstellen.
function loadCustomers() {
    apiGet('admin.php', { action: 'customers' }).done(res => {
        let html = '<table class="table bg-white align-middle"><tr><th>Name</th><th>E-Mail</th><th>Status</th><th></th></tr>';
        res.customers.forEach(c => {
            html += `<tr>
                <td>${c.firstname} ${c.lastname}</td>
                <td>${c.email}</td>
                <td>${c.is_active == 1 ? 'aktiv' : 'inaktiv'}</td>
                <td><button class="btn btn-sm btn-outline-dark customerStatus" data-id="${c.id}" data-active="${c.is_active == 1 ? 0 : 1}">${c.is_active == 1 ? 'Deaktivieren' : 'Aktivieren'}</button></td>
            </tr>`;
        });
        $('#customersList').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}

// Kunde aktiv/inaktiv schalten.
$(document).on('click', '.customerStatus', function () {
    apiPost('admin.php?action=setCustomerActive', { id: $(this).data('id'), is_active: $(this).data('active') }).done(loadCustomers);
});

/* =========================================================================
 *  BESTELLUNGEN (auflisten, Details, Status, Positionen entfernen)
 * ========================================================================= */

// Alle Bestellungen mit Kundenname und "Details"-Button auflisten.
function loadAdminOrders() {
    apiGet('admin.php', { action: 'orders' }).done(res => {
        let html = '<table class="table bg-white align-middle"><tr><th>ID</th><th>Kunde</th><th>Datum</th><th>Status</th><th>Summe</th><th></th></tr>';
        res.orders.forEach(o => {
            html += `<tr>
                <td>${o.id}</td>
                <td>${o.customer_name}</td>
                <td>${o.order_date}</td>
                <td>${o.status}</td>
                <td>${money(o.total_amount)}</td>
                <td><button class="btn btn-sm btn-outline-dark orderDetailsBtn" data-id="${o.id}">Details</button></td>
            </tr>`;
        });
        $('#adminOrders').html(html + '</table>');
    });
}

// "Details" einer Bestellung laden und im Panel #orderDetails anzeigen.
$(document).on('click', '.orderDetailsBtn', function () {
    showOrderDetails($(this).data('id'));
});

function showOrderDetails(orderId) {
    apiGet('admin.php', { action: 'orderDetails', id: orderId }).done(res => {
        const o = res.order;

        // Status-Auswahl (löst bei Änderung sofort setOrderStatus aus).
        const statuses = ['offen', 'bezahlt', 'versendet', 'storniert'];
        const statusOptions = statuses.map(s => `<option value="${s}" ${s === o.status ? 'selected' : ''}>${s}</option>`).join('');

        // Positionen-Tabelle mit "Entfernen"-Button je Position.
        let rows = res.items.map(i => `
            <tr>
                <td>${i.product_name}</td>
                <td>${i.quantity}</td>
                <td>${money(i.product_price)}</td>
                <td>${money(i.product_price * i.quantity)}</td>
                <td><button class="btn btn-sm btn-outline-danger removeItemBtn" data-item="${i.id}" data-order="${o.id}">Entfernen</button></td>
            </tr>`).join('');

        if (!rows) rows = '<tr><td colspan="5">Keine (sichtbaren) Positionen.</td></tr>';

        const html = `
            <div class="card p-3 mb-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">Bestellung #${o.id}</h4>
                        <div class="text-muted small">${o.customer_name} · ${o.email}<br>${o.address}, ${o.zip} ${o.city}<br>${o.order_date}</div>
                    </div>
                    <div>
                        <label class="form-label mb-1">Status</label>
                        <select class="form-select orderStatusSelect" data-order="${o.id}">${statusOptions}</select>
                    </div>
                </div>
                <table class="table bg-white mt-3 mb-2">
                    <tr><th>Produkt</th><th>Menge</th><th>Preis</th><th>Summe</th><th></th></tr>
                    ${rows}
                </table>
                <h5 class="text-end">Gesamt: ${money(o.total_amount)}</h5>
            </div>`;
        $('#orderDetails').html(html);
        $('html, body').animate({ scrollTop: $('#orderDetails').offset().top - 80 }, 200);
    }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Details konnten nicht geladen werden.', 'danger'));
}

// Bestellstatus ändern.
$(document).on('change', '.orderStatusSelect', function () {
    const orderId = $(this).data('order');
    apiPost('admin.php?action=setOrderStatus', { id: orderId, status: $(this).val() }).done(() => {
        showMessage('Bestellstatus geändert.', 'success');
        loadAdminOrders();      // Übersicht aktualisieren
    });
});

// Einzelne Position aus der Bestellung entfernen, dann Details neu laden.
$(document).on('click', '.removeItemBtn', function () {
    const itemId = $(this).data('item');
    const orderId = $(this).data('order');
    apiPost('admin.php?action=removeOrderItem', { id: itemId }).done(() => {
        showMessage('Position entfernt.', 'success');
        showOrderDetails(orderId);
    });
});

/* =========================================================================
 *  GUTSCHEINE
 * ========================================================================= */

// Neuen Gutschein anlegen.
$('#voucherForm').on('submit', function (e) {
    e.preventDefault();
    apiPost('vouchers.php?action=create', Object.fromEntries(new FormData(this).entries()))
        .done(res => { showMessage(`${res.message} Code: ${res.code}`, 'success'); loadVouchers(); this.reset(); })
        .fail(xhr => showMessage(xhr.responseJSON?.message || 'Gutschein konnte nicht erstellt werden.', 'danger'));
});

// Alle Gutscheine inkl. Status auflisten.
function loadVouchers() {
    apiGet('vouchers.php', { action: 'adminList' }).done(res => {
        let html = '<table class="table bg-white"><tr><th>Code</th><th>Wert</th><th>Restwert</th><th>Ablaufdatum</th><th>Status</th></tr>';
        res.vouchers.forEach(v => html += `<tr><td><b>${v.code}</b></td><td>${money(v.value)}</td><td>${money(v.remaining_value)}</td><td>${v.valid_until}</td><td>${v.status}</td></tr>`);
        $('#voucherList').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}