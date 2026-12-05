<?php /** Hidden CSRF field: include it in every <form method="post">. */ ?>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
