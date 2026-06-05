$(document).ready(function () {
    if ($('#adminProducts').length) { loadAdminProducts(); loadCategoriesForAdmin(); }
    if ($('#customersList').length) loadCustomers();
    if ($('#adminOrders').length) loadAdminOrders();
    if ($('#voucherList').length) loadVouchers();
});

function loadCategoriesForAdmin() {
    apiGet('products.php', { action: 'categories' }).done(res => {
        $('#categoryId').html(res.categories.map(c => `<option value="${c.id}">${c.name}</option>`).join(''));
    });
}

function loadAdminProducts() {
    apiGet('admin.php', { action: 'products' }).done(res => {
        let html = '<table class="table bg-white"><tr><th>ID</th><th>Name</th><th>Preis</th><th>Status</th><th></th></tr>';
        res.products.forEach(p => html += `<tr><td>${p.id}</td><td>${p.name}</td><td>${money(p.price)}</td><td>${p.is_active == 1 ? 'aktiv' : 'inaktiv'}</td><td><button class="btn btn-sm btn-danger delProduct" data-id="${p.id}">Löschen</button></td></tr>`);
        $('#adminProducts').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}

$('#productForm').on('submit', function (e) {
    e.preventDefault();
    $.ajax({
        url: `${API_BASE}/admin.php?action=saveProduct`, method: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json'
    }).done(res => { showMessage(res.message, 'success'); loadAdminProducts(); this.reset(); })
      .fail(xhr => showMessage(xhr.responseJSON?.message || 'Produkt konnte nicht gespeichert werden.', 'danger'));
});

$(document).on('click', '.delProduct', function () {
    apiPost('admin.php?action=deleteProduct', { id: $(this).data('id') }).done(() => loadAdminProducts());
});

function loadCustomers() {
    apiGet('admin.php', { action: 'customers' }).done(res => {
        let html = '<table class="table bg-white"><tr><th>Name</th><th>E-Mail</th><th>Status</th><th></th></tr>';
        res.customers.forEach(c => html += `<tr><td>${c.firstname} ${c.lastname}</td><td>${c.email}</td><td>${c.is_active == 1 ? 'aktiv' : 'inaktiv'}</td><td><button class="btn btn-sm btn-outline-dark customerStatus" data-id="${c.id}" data-active="${c.is_active == 1 ? 0 : 1}">${c.is_active == 1 ? 'Deaktivieren' : 'Aktivieren'}</button></td></tr>`);
        $('#customersList').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}

$(document).on('click', '.customerStatus', function () {
    apiPost('admin.php?action=setCustomerActive', { id: $(this).data('id'), is_active: $(this).data('active') }).done(loadCustomers);
});

function loadAdminOrders() {
    apiGet('admin.php', { action: 'orders' }).done(res => {
        let html = '<table class="table bg-white"><tr><th>ID</th><th>Kunde</th><th>Datum</th><th>Status</th><th>Summe</th></tr>';
        res.orders.forEach(o => html += `<tr><td>${o.id}</td><td>${o.customer_name}</td><td>${o.order_date}</td><td>${o.status}</td><td>${money(o.total_amount)}</td></tr>`);
        $('#adminOrders').html(html + '</table>');
    });
}

$('#voucherForm').on('submit', function(e) {
    e.preventDefault();
    apiPost('vouchers.php?action=create', Object.fromEntries(new FormData(this).entries()))
        .done(res => { showMessage(`${res.message} Code: ${res.code}`, 'success'); loadVouchers(); this.reset(); })
        .fail(xhr => showMessage(xhr.responseJSON?.message || 'Gutschein konnte nicht erstellt werden.', 'danger'));
});

function loadVouchers() {
    apiGet('vouchers.php', { action: 'adminList' }).done(res => {
        let html = '<table class="table bg-white"><tr><th>Code</th><th>Wert</th><th>Restwert</th><th>Ablaufdatum</th><th>Status</th></tr>';
        res.vouchers.forEach(v => html += `<tr><td><b>${v.code}</b></td><td>${money(v.value)}</td><td>${money(v.remaining_value)}</td><td>${v.valid_until}</td><td>${v.status}</td></tr>`);
        $('#voucherList').html(html + '</table>');
    }).fail(() => window.location.href = 'login.html');
}
