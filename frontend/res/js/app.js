/**
 * app.js
 * ----------------------------------------------------------------------------
 * Globale Logik, die auf jeder Seite läuft: Login-Status prüfen, die
 * Navigation je nach Rolle (Gast/Kunde/Admin) aufbauen und den Logout regeln.
 */

$(document).ready(function () {
    refreshStatus();
});

// Aktuellen Login-Status vom Backend holen und Navigation + Warenkorb-Zähler
// + Login/Logout-Anzeige aktualisieren.
function refreshStatus() {
    apiGet('auth.php', { action: 'status' }).done(function (res) {
        const user = res.user;
        renderNavigation(user);
        $('#cartCount').text(res.cartCount || 0);
        const inSites = window.location.pathname.includes('/sites/');
        const loginHref = inSites ? 'login.html' : 'sites/login.html';
        if (user) {
            $('#loginStatus').html(`Eingeloggt als <b>${user.username}</b> <button id="logoutBtn" class="btn btn-sm btn-outline-light ms-2">Logout</button>`);
        } else {
            $('#loginStatus').html(`<a class="btn btn-sm btn-outline-light" href="${loginHref}">Login</a>`);
        }
    });
}

// Navigationsleiste abhängig von der Rolle des Users aufbauen.
function renderNavigation(user) {
    const inSites = window.location.pathname.includes('/sites/');
    const root = inSites ? '../' : '';     // Pfad zurück zur index.html
    const site = inSites ? '' : 'sites/';  // Pfad in den /sites/-Ordner

    // Standard-Navigation für Gäste.
    let links = [
        `<li class="nav-item"><a class="nav-link" href="${root}index.html">Home</a></li>`,
        `<li class="nav-item"><a class="nav-link" href="${root}index.html#products">Kollektion</a></li>`,
        `<li class="nav-item cart-drop"><a id="cartIcon" class="nav-link" href="${site}cart.html">🛒 Warenkorb <span id="cartCount" class="badge badge-cart">0</span></a></li>`
    ];

    // Eingeloggte Kunden bekommen zusätzlich "Mein Konto".
    if (user && user.role === 'customer') {
        links.splice(2, 0, `<li class="nav-item"><a class="nav-link" href="${site}account.html">Mein Konto</a></li>`);
    }

    // Admins bekommen eine eigene Navigation (ohne Warenkorb).
    if (user && user.role === 'admin') {
        links = [
            `<li class="nav-item"><a class="nav-link" href="${root}index.html">Home</a></li>`,
            `<li class="nav-item"><a class="nav-link" href="${site}admin-products.html">Produkte bearbeiten</a></li>`,
            `<li class="nav-item"><a class="nav-link" href="${site}admin-customers.html">Kunden bearbeiten</a></li>`,
            `<li class="nav-item"><a class="nav-link" href="${site}admin-vouchers.html">Gutscheine verwalten</a></li>`
        ];
    }
    $('#mainNav').html(links.join(''));
}

// Logout-Button (wird dynamisch eingefügt, daher delegiertes Event).
$(document).on('click', '#logoutBtn', function () {
    apiPost('auth.php?action=logout').done(() => window.location.href = window.location.pathname.includes('/sites/') ? '../index.html' : 'index.html');
});
