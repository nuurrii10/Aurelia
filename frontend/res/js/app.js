$(document).ready(function () {
    refreshStatus();
});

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

function renderNavigation(user) {
    const inSites = window.location.pathname.includes('/sites/');
    const root = inSites ? '../' : '';
    const site = inSites ? '' : 'sites/';
    let links = [
        `<li class="nav-item"><a class="nav-link" href="${root}index.html">Home</a></li>`,
        `<li class="nav-item"><a class="nav-link" href="${root}index.html#products">Kollektion</a></li>`,
        `<li class="nav-item cart-drop"><a id="cartIcon" class="nav-link" href="${site}cart.html">🛒 Warenkorb <span id="cartCount" class="badge badge-cart">0</span></a></li>`
    ];
    if (user && user.role === 'customer') {
        links.splice(2, 0, `<li class="nav-item"><a class="nav-link" href="${site}account.html">Mein Konto</a></li>`);
    }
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

$(document).on('click', '#logoutBtn', function () {
    apiPost('auth.php?action=logout').done(() => window.location.href = window.location.pathname.includes('/sites/') ? '../index.html' : 'index.html');
});
