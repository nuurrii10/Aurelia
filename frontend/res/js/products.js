$(document).ready(function () {
    loadCategories();
    loadProducts();

    $('#searchInput').on('keyup', function () {
        loadProducts();
    });

    $('#categorySelect').on('change', function () {
        loadProducts();
    });
});

function loadCategories() {
    apiGet('products.php', { action: 'categories' }).done(function (res) {
        let html = '<option value="">Alle Kategorien</option>';
        res.categories.forEach(c => html += `<option value="${c.id}">${c.name}</option>`);
        $('#categorySelect').html(html);
    });
}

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

$(document).on('click', '.addCartBtn', function () {
    addToCart($(this).data('id'));
});

$(document).on('dragstart', '.product-card', function (e) {
    e.originalEvent.dataTransfer.setData('product_id', $(this).data('product-id'));
});

$(document).on('dragover', '.cart-drop', function (e) {
    e.preventDefault();
    $(this).addClass('drag-over');
});

$(document).on('dragleave drop', '.cart-drop', function () {
    $(this).removeClass('drag-over');
});

$(document).on('drop', '.cart-drop', function (e) {
    e.preventDefault();
    const id = e.originalEvent.dataTransfer.getData('product_id');
    if (id) addToCart(id);
});

function addToCart(productId) {
    apiPost('cart.php?action=add', { product_id: productId }).done(function (res) {
        $('#cartCount').text(res.count);
        showMessage('Produkt wurde in den Warenkorb gelegt.', 'success');
    }).fail(function (xhr) {
        showMessage(xhr.responseJSON?.message || 'Fehler beim Hinzufügen.', 'danger');
    });
}
