/**
 * detail.js
 * ----------------------------------------------------------------------------
 * Logik der Produkt-Detailseite: lädt das Produkt anhand der id aus der URL
 * und ermöglicht das Hinzufügen in den Warenkorb (AJAX).
 */

$(document).ready(function () {
    const id = new URLSearchParams(window.location.search).get('id');
    apiGet('products.php', { action: 'detail', id }).done(function (res) {
        const p = res.product;
        $('#detail').html(`
            <div class="row bg-white p-4 rounded shadow-sm">
                <div class="col-md-5"><img class="img-fluid rounded" src="${IMG_BASE}${p.image_path}" alt="${p.name}"></div>
                <div class="col-md-7">
                    <span class="text-muted">${p.category_name}</span>
                    <h1>${p.name}</h1>
                    <p>${p.description}</p>
                    <p>Bewertung: ⭐ ${p.rating}</p>
                    <h3>${money(p.price)}</h3>
                    <button class="btn btn-gold" id="addBtn">In den Warenkorb</button>
                </div>
            </div>`);
        // Produkt in den Warenkorb legen und Zähler aktualisieren.
        $('#addBtn').on('click', () => apiPost('cart.php?action=add', { product_id: p.id }).done(r => { $('#cartCount').text(r.count); showMessage('Produkt hinzugefügt.', 'success'); }));
    });
});
