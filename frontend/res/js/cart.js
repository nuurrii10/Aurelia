$(document).ready(function () {
    loadCart();
    loadPayments();
});

function loadCart() {
    apiGet('cart.php', { action: 'get' }).done(function (res) {
        $('#cartCount').text(res.count || 0);
        if (!res.items.length) {
            $('#cartTable').html('<p>Der Warenkorb ist leer.</p>');
            $('#cartTotal').text(money(0));
            return;
        }
        let html = `<table class="table bg-white"><thead><tr><th>Produkt</th><th>Preis</th><th>Anzahl</th><th>Summe</th><th></th></tr></thead><tbody>`;
        res.items.forEach(i => {
            html += `<tr>
                <td>${i.product.name}</td>
                <td>${money(i.product.price)}</td>
                <td><input type="number" min="1" value="${i.quantity}" class="form-control qtyInput" data-id="${i.product.id}" style="max-width:90px"></td>
                <td>${money(i.lineTotal)}</td>
                <td><button class="btn btn-sm btn-outline-danger removeBtn" data-id="${i.product.id}">Entfernen</button></td>
            </tr>`;
        });
        html += '</tbody></table>';
        $('#cartTable').html(html);
        $('#cartTotal').text(money(res.total));
    });
}

function loadPayments() {
    apiGet('account.php', { action: 'payments' }).done(function (res) {
        let html = '<option value="">Keine auswählen</option>';
        res.payments.forEach(p => html += `<option value="${p.id}">${p.payment_type} - ${p.masked_card}</option>`);
        $('#paymentSelect').html(html);
    }).fail(() => $('#paymentSelect').html('<option value="">Bitte einloggen</option>'));
}

$(document).on('change', '.qtyInput', function () {
    apiPost('cart.php?action=update', { product_id: $(this).data('id'), quantity: $(this).val() }).done(loadCart);
});

$(document).on('click', '.removeBtn', function () {
    apiPost('cart.php?action=remove', { product_id: $(this).data('id') }).done(loadCart);
});

$('#checkoutBtn').on('click', function () {
    apiPost('orders.php?action=checkout', {
        payment_method_id: $('#paymentSelect').val(),
        voucher_code: $('#voucherCode').val()
    }).done(function (res) {
        showMessage(`${res.message} Bestellnummer: ${res.orderId}`, 'success');
        loadCart();
    }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Bestellung fehlgeschlagen.', 'danger'));
});
