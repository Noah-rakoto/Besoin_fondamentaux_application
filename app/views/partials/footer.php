    </main>
<?php /** @var string $csp_nonce */ ?>
<script nonce="<?= htmlspecialchars($csp_nonce) ?>">
    // Transition : les anciens .alert (pages pas encore migrées) reçoivent un bouton ×.
    // Les nouveaux .message ont leur bouton dans le HTML (géré par lightqi.js),
    // qui gère aussi data-confirm et l'anti double envoi.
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
</script>
</body>
</html>
