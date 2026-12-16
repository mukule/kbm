/* Adds the show/hide eye to every password field on the page. */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        var wrap = document.createElement('div');
        var eye  = document.createElement('button');
        var icon = document.createElement('i');

        function show(visible) {
            input.type     = visible ? 'text' : 'password';
            icon.className = visible ? 'bi bi-eye' : 'bi bi-eye-slash';
            eye.title      = visible ? 'Hide password' : 'Show password';
            eye.setAttribute('aria-label', eye.title);
        }

        wrap.className = 'password-field';
        eye.type       = 'button';
        eye.className  = 'password-eye';
        eye.appendChild(icon);

        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        wrap.appendChild(eye);
        show(false);

        eye.addEventListener('click', function () {
            show(input.type === 'password');
        });
        // Hidden again when sent, so the browser does not remember it as ordinary text.
        if (input.form) {
            input.form.addEventListener('submit', function () {
                show(false);
            });
        }
    });
});
