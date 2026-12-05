<?php
/**
 * @var string|null $message
 * @var string $env
 * @var bool $debug
 */
$title = 'Welcome — FlightPHP Skeleton';
include __DIR__ . '/partials/header.php';
?>
<div class="card">
    <h1>Welcome to FlightPHP</h1>
    <?php if (!empty($message)): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environment: <code><?= htmlspecialchars($env) ?></code>
        · Debug: <code><?= $debug ? 'on' : 'off' ?></code>
    </p>
</div>
<div class="card">
    <h2>Next steps</h2>
    <ol>
        <li>Add a route in <code>app/config/routes.php</code> and a controller under <code>App\Controller</code></li>
    </ol>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
