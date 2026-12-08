<?php
require __DIR__ . '/bootstrap.php';
$currentUser = userId();
$query = database()->prepare('SELECT display_name FROM chat_users WHERE id = ?');
$query->execute(array($currentUser));
$ownName = $query->fetchColumn();
if ($ownName === false) {
    unset($_SESSION['user_id']);
    redirect('auth.php');
}
$query = database()->prepare('SELECT id, display_name, username FROM chat_users WHERE id <> ? ORDER BY display_name, id');
$query->execute(array($currentUser));
$users = $query->fetchAll();
$peer = recipient(isset($_GET['peer']) ? $_GET['peer'] : null, $currentUser);
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['error']);
?>
<!doctype html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Математикалық чат</title>
    <link rel="stylesheet" href="style.css">
    <?php if ($peer): ?>
        <script>
            window.MathJax = {
                loader: {load: ['ui/safe']},
                tex: {inlineMath: [['\\(', '\\)'], ['$', '$']]},
                options: {safeOptions: {allow: {URLs: 'none', classes: 'none', cssIDs: 'none', styles: 'none'}}}
            };
        </script>
        <script defer src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-chtml.js"></script>
        <script defer src="chat.js"></script>
    <?php endif; ?>
</head>
<body class="chat-page">
    <main class="chat">
        <aside class="sidebar">
            <div class="brand"><span aria-hidden="true">∑</span> Математикалық чат</div>
            <h2>Пайдаланушылар</h2>
            <nav aria-label="Пайдаланушылар">
                <?php if (!$users): ?><p class="muted">Басқа пайдаланушылар тіркелгенде осы тізімде көрінеді.</p><?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <a class="person" href="index.php?peer=<?php echo (int) $user['id']; ?>"
                        <?php echo $peer && $peer['id'] === $user['id'] ? 'aria-current="page"' : ''; ?>>
                        <strong><?php echo escape($user['display_name']); ?></strong>
                        <small>@<?php echo escape($user['username']); ?></small>
                    </a>
                <?php endforeach; ?>
            </nav>
            <form class="account" method="post" action="logout.php">
                <span><?php echo escape($ownName); ?></span>
                <input type="hidden" name="token" value="<?php echo escape(token()); ?>">
                <button class="secondary">Шығу</button>
            </form>
        </aside>
        <section class="conversation" aria-label="Жеке чат">
            <?php if ($peer): ?>
                <header class="conversation-header">
                    <h1><?php echo escape($peer['display_name']); ?></h1>
                    <small>@<?php echo escape($peer['username']); ?></small>
                </header>
                <div id="messages" class="messages" tabindex="0" aria-label="Хабарламалар"
                    data-user="<?php echo $currentUser; ?>" data-peer="<?php echo (int) $peer['id']; ?>">
                    <p class="muted">Хаттар жүктеліп жатыр…</p>
                </div>
                <p class="error sync-error" id="sync-error" role="status" hidden></p>
                <form class="composer" method="post" action="save.php">
                    <?php if ($error): ?><p class="error" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
                    <input type="hidden" name="token" value="<?php echo escape(token()); ?>">
                    <input type="hidden" name="peer" value="<?php echo (int) $peer['id']; ?>">
                    <label for="message">Хабарлама</label>
                    <textarea required maxlength="16000" name="message" id="message" rows="3" placeholder="Хабарлама жазыңыз…"></textarea>
                    <div class="composer-footer">
                        <small>LaTeX үлгісі <code>\(x^2+1\)</code></small>
                        <button>Жіберу</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty">
                    <h1>Жеке чат</h1>
                    <p>Хат алмасу үшін тізімнен пайдаланушыны таңдаңыз.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
