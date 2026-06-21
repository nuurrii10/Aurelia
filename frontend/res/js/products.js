/**
 * products.js
 * ----------------------------------------------------------------------------
 * Logik der Produktansicht auf der Startseite:
 *  - Kategorien + Produkte laden
 *  - Live-Suche (Continuous Search) und Kategorie-Filter ohne Seiten-Reload
 *  - Produkte per Button oder Drag'n'Drop in den Warenkorb legen (AJAX)
 */

$(document).ready(function () {
    loadCategories(); // waehlt die erste Kategorie aus und laedt deren Produkte

    // Live-Suche: bei jedem Tastendruck neu laden (ohne Reload).
    $('#searchInput').on('keyup', function () {
        loadProducts();
    });

    // Kategoriewechsel lädt die passenden Produkte nach.
    $('#categorySelect').on('change', function () {
        loadProducts();
    });
});

// Kategorien in die Auswahlbox laden.
function loadCategories() {
    apiGet('products.php', { action: 'categories' }).done(function (res) {
        let html = '<option value="">Alle Kategorien</option>';
        res.categories.forEach(c => html += `<option value="${c.id}">${c.name}</option>`);
        $('#categorySelect').html(html);
        // Laut Angabe (3a): erste Kategorie standardmaessig auswaehlen ...
        if (res.categories.length) {
            $('#categorySelect').val(res.categories[0].id);
        }
        // ... und direkt deren Produkte laden.
        loadProducts();
    });
}

// Produkte passend zu Kategorie + Suchbegriff laden und als Karten anzeigen.
function loadProducts() {
    apiGet('products.php', {
        action: 'list',
        category_id: $('#categorySelect').val(),
        search: $('#searchInput').val()
    }).done(function (res) {
        const cards = res.products.map(productCard).join('');
        $('#productList').html(cards || '<p>Keine Produkte gefunden.</p>');
    });
}

// HTML einer einzelnen Produktkarte (inkl. Drag'n'Drop-Markierung).
function productCard(p) {
    return `
    <div class="col-md-4 mb-4">
        <div class="card product-card h-100" draggable="true" data-product-id="${p.id}">
            <img class="card-img-top product-img" src="${IMG_BASE}${p.image_path}" alt="${p.name}">
            <div class="card-body d-flex flex-column">
                <span class="text-muted small">${p.category_name}</span>
                <h5 class="card-title">${p.name}</h5>
                <p class="card-text flex-grow-1">${p.description.substring(0, 90)}...</p>
                <div class="mb-2">⭐ ${p.rating}</div>
                <div class="d-flex justify-content-between align-items-center">
                    <strong>${money(p.price)}</strong>
                    <button class="btn btn-gold addCartBtn" data-id="${p.id}">In den Warenkorb</button>
                </div>
                <a class="small mt-2" href="sites/product-detail.html?id=${p.id}">Details ansehen</a>
            </div>
        </div>
    </div>`;
}

// Klick auf "In den Warenkorb".
$(document).on('click', '.addCartBtn', function () {
    addToCart($(this).data('id'));
});

/* ---- Drag'n'Drop: Produktkarte auf das Warenkorb-Symbol ziehen ---------- */

// Beim Start des Ziehens die Produkt-ID merken.
$(document).on('dragstart', '.product-card', function (e) {
    e.originalEvent.dataTransfer.setData('product_id', $(this).data('product-id'));
});

// Über dem Warenkorb das Ablegen erlauben + optisch markieren.
$(document).on('dragover', '.cart-drop', function (e) {
    e.preventDefault();
    $(this).addClass('drag-over');
});

// Markierung wieder entfernen, wenn die Karte den Bereich verlässt/abgelegt wird.
$(document).on('dragleave drop', '.cart-drop', function () {
    $(this).removeClass('drag-over');
});

// Ablegen auf dem Warenkorb -> Produkt hinzufügen.
$(document).on('drop', '.cart-drop', function (e) {
    e.preventDefault();
    const id = e.originalEvent.dataTransfer.getData('product_id');
    if (id) addToCart(id);
});

// Produkt per AJAX in den Warenkorb legen und den Zähler aktualisieren.
function addToCart(productId) {
    apiPost('cart.php?action=add', { product_id: productId }).done(function (res) {
        $('#cartCount').text(res.count);
        showMessage('Produkt wurde in den Warenkorb gelegt.', 'success');
    }).fail(function (xhr) {
        showMessage(xhr.responseJSON?.message || 'Fehler beim Hinzufügen.', 'danger');
    });
}
