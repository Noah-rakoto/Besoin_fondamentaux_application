    </main>
<?php /** @var string $csp_nonce */ ?>
<script nonce="<?= htmlspecialchars($csp_nonce) ?>">
    // Messages never disappear on their own: the user closes them with the × button.
    document.querySelectorAll('.alert').forEach(function (alert) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'alert-close';
        button.setAttribute('aria-label', 'Fermer le message');
        button.textContent = '×';
        button.addEventListener('click', function () {
            alert.remove();
        });
        alert.appendChild(button);
    });

    // Anti double envoi : on désactive le bouton dès que le formulaire part.
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Envoi annulé (ex. "Annuler" sur un confirm) → on laisse le bouton actif.
            if (event.defaultPrevented) {
                return;
            }
            form.querySelectorAll('button[type="submit"]').forEach(function (btn) {
                btn.disabled = true;
                btn.textContent = 'Envoi…';
            });
        });
    });
</script>
</body>
</html>
