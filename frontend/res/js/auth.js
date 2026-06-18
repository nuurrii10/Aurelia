/**
 * auth.js
 * ----------------------------------------------------------------------------
 * Frontend-Logik für Registrierung und Login.
 */

$(document).ready(function () {
    // ---- Registrierung -------------------------------------------------
    $('#registerForm').on('submit', function (e) {
        e.preventDefault();
        // Clientseitige Prüfung: beide Passwörter müssen gleich sein.
        if ($('#password').val() !== $('#passwordRepeat').val()) {
            showMessage('Passwörter stimmen nicht überein.', 'danger');
            return;
        }
        const data = Object.fromEntries(new FormData(this).entries());
        apiPost('auth.php?action=register', data).done(function (res) {
            showMessage(res.message, 'success');
            setTimeout(() => window.location.href = 'login.html', 900);
        }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Registrierung fehlgeschlagen.', 'danger'));
    });

    // Kartennummer ausblenden, wenn bei der Registrierung PayPal gewählt wird.
    $('#regPaymentType').on('change', toggleRegisterPaymentFields);
    toggleRegisterPaymentFields();

    // ---- Login ---------------------------------------------------------
    $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(this).entries());
        data.remember = $('#remember').is(':checked'); // Checkbox "Login merken"
        apiPost('auth.php?action=login', data).done(function () {
            window.location.href = '../index.html';
        }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Login fehlgeschlagen.', 'danger'));
    });
});

/**
 * Blendet bei der Registrierung die Kartennummer aus, wenn PayPal gewählt ist,
 * und entfernt die HTML5-Pflicht für dieses Feld.
 */
function toggleRegisterPaymentFields() {
    if (!$('#regPaymentType').length) return; // nur auf der Registrierungsseite
    const isPaypal = $('#regPaymentType').val() === 'PayPal';
    $('#regCardNumberWrap').toggle(!isPaypal);
    $('#regCardNumber').prop('required', !isPaypal);
    if (isPaypal) $('#regCardNumber').val('');
}