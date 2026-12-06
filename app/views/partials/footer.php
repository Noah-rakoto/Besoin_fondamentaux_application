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
</script>
</body>
</html>
