$(document).ready(function () {
    $('#registerForm').on('submit', function (e) {
        e.preventDefault();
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

    $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(this).entries());
        data.remember = $('#remember').is(':checked');
        apiPost('auth.php?action=login', data).done(function () {
            window.location.href = '../index.html';
        }).fail(xhr => showMessage(xhr.responseJSON?.message || 'Login fehlgeschlagen.', 'danger'));
    });
});
