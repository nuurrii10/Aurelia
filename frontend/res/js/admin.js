/*
 * Aurelia Adminbereich
 *
 * Diese Datei verwaltet:
 * - Produkte anlegen, bearbeiten und deaktivieren
 * - Kunden aktivieren und deaktivieren
 * - Kundenbestellungen anzeigen
 * - Bestellstatus ändern
 * - Einzelne Bestellpositionen entfernen
 * - Gutscheine erstellen und anzeigen
 */

let adminProductsById = new Map();
let currentCustomerId = 0;
let currentOrderId = 0;

$(document).ready(function () {
    // Nur jene Funktionen laden, die auf der aktuellen Seite benötigt werden.
    if ($('#adminProducts').length) {
        loadCategoriesForAdmin();
        loadAdminProducts();
        bindProductForm();
    }

    if ($('#customersList').length) {
        loadCustomers();
        loadAdminOrders();
        bindOrderButtons();
    }

    if ($('#voucherList').length) {
        loadVouchers();
        bindVoucherForm();
    }
});

/**
 * Lädt alle verfügbaren Produktkategorien.
 */
function loadCategoriesForAdmin() {
    apiGet('products.php', {
        action: 'categories'
    }).done(function (response) {
        const options = response.categories.map(function (category) {
            return `
                <option value="${category.id}">
                    ${escapeHtml(category.name)}
                </option>
            `;
        }).join('');

        $('#categoryId').html(options);
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Kategorien konnten nicht geladen werden.',
            'danger'
        );
    });
}

/**
 * Lädt alle Produkte für den Adminbereich.
 * Die Produkte werden zusätzlich lokal gespeichert,
 * damit sie in das Bearbeitungsformular geladen werden können.
 */
function loadAdminProducts() {
    apiGet('admin.php', {
        action: 'products'
    }).done(function (response) {
        adminProductsById = new Map(
            response.products.map(function (product) {
                return [Number(product.id), product];
            })
        );

        let html = `
            <div class="table-responsive">
                <table class="table bg-white align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Kategorie</th>
                            <th>Preis</th>
                            <th>Status</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        response.products.forEach(function (product) {
            const active = Number(product.is_active) === 1;

            html += `
                <tr>
                    <td>${product.id}</td>

                    <td>
                        ${escapeHtml(product.name)}
                    </td>

                    <td>
                        ${escapeHtml(product.category_name)}
                    </td>

                    <td>
                        ${money(product.price)}
                    </td>

                    <td>
                        ${active ? 'aktiv' : 'inaktiv'}
                    </td>

                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary editProduct"
                                    data-id="${product.id}">
                                Bearbeiten
                            </button>

                            <button type="button"
                                    class="btn btn-sm btn-outline-danger delProduct"
                                    data-id="${product.id}"
                                    ${active ? '' : 'disabled'}>
                                Löschen
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        $('#adminProducts').html(html);
    }).fail(function () {
        window.location.href = 'login.html';
    });
}

/**
 * Registriert das Produktformular.
 * FormData wird verwendet, da auch Bilder übertragen werden können.
 */
function bindProductForm() {
    $('#productForm').on('submit', function (event) {
        event.preventDefault();

        $.ajax({
            url: `${API_BASE}/admin.php?action=saveProduct`,
            method: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (response) {
            showMessage(response.message, 'success');
            resetProductForm();
            loadAdminProducts();
        }).fail(function (xhr) {
            showMessage(
                xhr.responseJSON?.message ||
                'Produkt konnte nicht gespeichert werden.',
                'danger'
            );
        });
    });

    $('#cancelEditBtn').on('click', function () {
        resetProductForm();
    });
}

/**
 * Lädt das ausgewählte Produkt in das Formular.
 */
$(document).on('click', '.editProduct', function () {
    const productId = Number($(this).data('id'));
    const product = adminProductsById.get(productId);

    if (!product) {
        showMessage(
            'Produktdaten konnten nicht geladen werden.',
            'danger'
        );
        return;
    }

    $('#productId').val(product.id);
    $('#oldImage').val(product.image_path);

    $('#productName').val(product.name);
    $('#categoryId').val(product.category_id);
    $('#productRating').val(product.rating);
    $('#productPrice').val(product.price);
    $('#productDescription').val(product.description);

    $('#productFormTitle').text(
        `Produkt bearbeiten: ${product.name}`
    );

    $('#saveProductBtn').text('Änderungen speichern');

    $('#cancelEditBtn').removeClass('d-none');
    $('#editModeBadge').removeClass('d-none');

    document.getElementById('productEditor').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
});

/**
 * Setzt das Formular in den Modus für ein neues Produkt zurück.
 */
function resetProductForm() {
    const form = document.getElementById('productForm');

    if (!form) {
        return;
    }

    form.reset();

    $('#productId').val(0);
    $('#oldImage').val('default-product.svg');

    $('#productFormTitle').text('Produkt hinzufügen');
    $('#saveProductBtn').text('Produkt anlegen');

    $('#cancelEditBtn').addClass('d-none');
    $('#editModeBadge').addClass('d-none');
}

/**
 * Deaktiviert ein Produkt nach einer Sicherheitsabfrage.
 */
$(document).on('click', '.delProduct', function () {
    const productId = Number($(this).data('id'));

    const confirmed = window.confirm(
        'Soll dieses Produkt wirklich deaktiviert werden?'
    );

    if (!confirmed) {
        return;
    }

    apiPost('admin.php?action=deleteProduct', {
        id: productId
    }).done(function (response) {
        showMessage(response.message, 'success');
        loadAdminProducts();
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Produkt konnte nicht deaktiviert werden.',
            'danger'
        );
    });
});

/**
 * Lädt alle registrierten Kunden.
 */
function loadCustomers() {
    apiGet('admin.php', {
        action: 'customers'
    }).done(function (response) {
        let html = `
            <div class="table-responsive">
                <table class="table bg-white align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>E-Mail</th>
                            <th>Benutzername</th>
                            <th>Status</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        response.customers.forEach(function (customer) {
            const active = Number(customer.is_active) === 1;
            const nextStatus = active ? 0 : 1;

            const customerName =
                `${customer.firstname} ${customer.lastname}`;

            html += `
                <tr>
                    <td>${escapeHtml(customerName)}</td>

                    <td>${escapeHtml(customer.email)}</td>

                    <td>${escapeHtml(customer.username)}</td>

                    <td>${active ? 'aktiv' : 'inaktiv'}</td>

                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark customerOrders"
                                    data-id="${customer.id}"
                                    data-name="${escapeHtml(customerName)}">
                                Bestellungen anzeigen
                            </button>

                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary customerStatus"
                                    data-id="${customer.id}"
                                    data-active="${nextStatus}">
                                ${active ? 'Deaktivieren' : 'Aktivieren'}
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        $('#customersList').html(html);
    }).fail(function () {
        window.location.href = 'login.html';
    });
}

/**
 * Ändert den Aktivstatus eines Kunden.
 */
$(document).on('click', '.customerStatus', function () {
    apiPost('admin.php?action=setCustomerActive', {
        id: Number($(this).data('id')),
        is_active: Number($(this).data('active'))
    }).done(function (response) {
        showMessage(response.message, 'success');
        loadCustomers();
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Kundenstatus konnte nicht geändert werden.',
            'danger'
        );
    });
});

/**
 * Zeigt nur die Bestellungen des ausgewählten Kunden.
 */
$(document).on('click', '.customerOrders', function () {
    currentCustomerId = Number($(this).data('id'));

    const customerName = String($(this).data('name'));

    $('#orderFilterLabel').text(
        `Bestellungen von ${customerName}`
    );

    $('#showAllOrdersBtn').removeClass('d-none');

    loadAdminOrders(currentCustomerId);

    document.getElementById('ordersSection').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
});

/**
 * Lädt alle Bestellungen oder jene eines einzelnen Kunden.
 */
function loadAdminOrders(customerId = 0) {
    apiGet('admin.php', {
        action: 'orders',
        customer_id: customerId || ''
    }).done(function (response) {
        if (!response.orders.length) {
            $('#adminOrders').html(`
                <div class="alert alert-info">
                    Für diese Auswahl sind keine Bestellungen vorhanden.
                </div>
            `);
            return;
        }

        let html = `
            <div class="table-responsive">
                <table class="table bg-white align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Kunde</th>
                            <th>Datum</th>
                            <th>Status</th>
                            <th>Summe</th>
                            <th>Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        response.orders.forEach(function (order) {
            html += `
                <tr>
                    <td>${order.id}</td>

                    <td>
                        ${escapeHtml(order.customer_name)}
                        <br>
                        <small class="text-muted">
                            ${escapeHtml(order.customer_email)}
                        </small>
                    </td>

                    <td>${escapeHtml(order.order_date)}</td>

                    <td>
                        <select class="form-select form-select-sm orderStatus"
                                data-id="${order.id}">
                            ${createOrderStatusOptions(order.status)}
                        </select>
                    </td>

                    <td>${money(order.total_amount)}</td>

                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary showOrderDetails"
                                    data-id="${order.id}">
                                Details
                            </button>

                            <button type="button"
                                    class="btn btn-sm btn-outline-success saveOrderStatus"
                                    data-id="${order.id}">
                                Status speichern
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        $('#adminOrders').html(html);
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Bestellungen konnten nicht geladen werden.',
            'danger'
        );
    });
}

/**
 * Erstellt die Auswahlmöglichkeiten für den Bestellstatus.
 */
function createOrderStatusOptions(currentStatus) {
    const statuses = [
        'offen',
        'bezahlt',
        'versendet',
        'storniert'
    ];

    return statuses.map(function (status) {
        const selected =
            status === currentStatus ? 'selected' : '';

        return `
            <option value="${status}" ${selected}>
                ${status}
            </option>
        `;
    }).join('');
}

/**
 * Registriert den Button zum Aufheben des Kundenfilters.
 */
function bindOrderButtons() {
    $('#showAllOrdersBtn').on('click', function () {
        currentCustomerId = 0;

        $('#orderFilterLabel').text('Alle Kunden');
        $(this).addClass('d-none');

        loadAdminOrders();
    });
}

/**
 * Speichert einen geänderten Bestellstatus.
 */
$(document).on('click', '.saveOrderStatus', function () {
    const orderId = Number($(this).data('id'));

    const status = $(
        `.orderStatus[data-id="${orderId}"]`
    ).val();

    apiPost('admin.php?action=setOrderStatus', {
        id: orderId,
        status: status
    }).done(function (response) {
        showMessage(response.message, 'success');

        loadAdminOrders(currentCustomerId);

        if (currentOrderId === orderId) {
            loadOrderDetails(orderId, false);
        }
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Bestellstatus konnte nicht geändert werden.',
            'danger'
        );
    });
});

/**
 * Öffnet die Detailansicht einer Bestellung.
 */
$(document).on('click', '.showOrderDetails', function () {
    const orderId = Number($(this).data('id'));
    loadOrderDetails(orderId, true);
});

/**
 * Lädt Kundendaten und einzelne Positionen einer Bestellung.
 */
function loadOrderDetails(orderId, openModal = true) {
    currentOrderId = orderId;

    apiGet('admin.php', {
        action: 'orderDetails',
        id: orderId
    }).done(function (response) {
        const order = response.order;

        $('#orderDetailsTitle').text(
            `Bestellung #${order.id}`
        );

        $('#orderDetailsMeta').html(`
            <div class="row g-3">
                <div class="col-md-4">
                    <strong>Kunde</strong><br>
                    ${escapeHtml(order.firstname)}
                    ${escapeHtml(order.lastname)}<br>
                    ${escapeHtml(order.email)}
                </div>

                <div class="col-md-4">
                    <strong>Anschrift</strong><br>
                    ${escapeHtml(order.address)}<br>
                    ${escapeHtml(order.zip)}
                    ${escapeHtml(order.city)}
                </div>

                <div class="col-md-4">
                    <strong>Status:</strong>
                    ${escapeHtml(order.status)}<br>

                    <strong>Datum:</strong>
                    ${escapeHtml(order.order_date)}<br>

                    <strong>Gesamt:</strong>
                    ${money(order.total_amount)}
                </div>
            </div>
        `);

        renderOrderItems(response.items);

        if (openModal) {
            const modalElement =
                document.getElementById('orderDetailsModal');

            bootstrap.Modal
                .getOrCreateInstance(modalElement)
                .show();
        }
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Bestelldetails konnten nicht geladen werden.',
            'danger'
        );
    });
}

/**
 * Rendert die sichtbaren Positionen einer Bestellung.
 */
function renderOrderItems(items) {
    if (!items.length) {
        $('#orderItemsList').html(`
            <div class="alert alert-warning">
                Diese Bestellung enthält keine sichtbaren Positionen.
            </div>
        `);
        return;
    }

    let html = `
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Produkt</th>
                        <th>Einzelpreis</th>
                        <th>Menge</th>
                        <th>Positionswert</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
    `;

    items.forEach(function (item) {
        const lineTotal =
            Number(item.product_price) *
            Number(item.quantity);

        html += `
            <tr>
                <td>${escapeHtml(item.product_name)}</td>

                <td>${money(item.product_price)}</td>

                <td>${item.quantity}</td>

                <td>${money(lineTotal)}</td>

                <td>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger removeOrderItem"
                            data-id="${item.id}">
                        Aus Bestellung entfernen
                    </button>
                </td>
            </tr>
        `;
    });

    html += `
                </tbody>
            </table>
        </div>
    `;

    $('#orderItemsList').html(html);
}

/**
 * Blendet eine einzelne Bestellposition aus.
 */
$(document).on('click', '.removeOrderItem', function () {
    const confirmed = window.confirm(
        'Soll diese Position wirklich entfernt werden?'
    );

    if (!confirmed) {
        return;
    }

    apiPost('admin.php?action=removeOrderItem', {
        id: Number($(this).data('id'))
    }).done(function (response) {
        showMessage(response.message, 'success');

        loadOrderDetails(currentOrderId, false);
        loadAdminOrders(currentCustomerId);
    }).fail(function (xhr) {
        showMessage(
            xhr.responseJSON?.message ||
            'Bestellposition konnte nicht entfernt werden.',
            'danger'
        );
    });
});

/**
 * Registriert das Formular zum Erstellen eines Gutscheins.
 */
function bindVoucherForm() {
    $('#voucherForm').on('submit', function (event) {
        event.preventDefault();

        const data =
            Object.fromEntries(new FormData(this).entries());

        apiPost('vouchers.php?action=create', data)
            .done(function (response) {
                showMessage(
                    `${response.message} Code: ${response.code}`,
                    'success'
                );

                $('#voucherForm')[0].reset();
                loadVouchers();
            })
            .fail(function (xhr) {
                showMessage(
                    xhr.responseJSON?.message ||
                    'Gutschein konnte nicht erstellt werden.',
                    'danger'
                );
            });
    });
}

/**
 * Lädt alle Gutscheine für den Adminbereich.
 */
function loadVouchers() {
    apiGet('vouchers.php', {
        action: 'adminList'
    }).done(function (response) {
        let html = `
            <div class="table-responsive">
                <table class="table bg-white">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Wert</th>
                            <th>Restwert</th>
                            <th>Ablaufdatum</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        response.vouchers.forEach(function (voucher) {
            html += `
                <tr>
                    <td>
                        <strong>${escapeHtml(voucher.code)}</strong>
                    </td>

                    <td>${money(voucher.value)}</td>

                    <td>${money(voucher.remaining_value)}</td>

                    <td>${escapeHtml(voucher.valid_until)}</td>

                    <td>${escapeHtml(voucher.status)}</td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>
            </div>
        `;

        $('#voucherList').html(html);
    }).fail(function () {
        window.location.href = 'login.html';
    });
}