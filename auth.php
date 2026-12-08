<?php
require __DIR__ . '/bootstrap.php';

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$register = !isset($_GET['mode']) || $_GET['mode'] !== 'login';
$name = '';
$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $name = trim(input('name'));
    $username = strtolower(trim(input('username')));
    $password = input('password');

    if (!preg_match('/^[a-z0-9_.-]{3,32}$/D', $username)) {
        $error = 'Логинге 3–32 латын әрпін, сан немесе . _ - таңбаларын енгізіңіз.';
    } elseif ($register) {
        if (!preg_match('/^[^\p{C}]{1,80}$/uD', $name)) {
            $error = 'Аты-жөніңізді енгізіңіз (ең көбі 80 таңба).';
        } elseif (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
            $error = 'Құпиясөз кемінде 8, ең көбі 72 байт болуы керек.';
        } else {
            $hash = makePasswordHash($password);
            if ($hash === false) {
                $error = 'Серверде bcrypt қолдауы қажет. PHP нұсқасын тексеріңіз.';
            } else {
                try {
                    $query = database()->prepare('INSERT INTO chat_users (display_name, username, password_hash) VALUES (?, ?, ?)');
                    $query->execute(array($name, $username, $hash));
                    $id = database()->lastInsertId();
                } catch (PDOException $exception) {
                    $code = isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : 0;
                    $error = $code === 1062 ? 'Бұл логин тіркелген. Басқа логин таңдаңыз.'
                        : 'Тіркелу аяқталмады. Дерекқорды және chat_users кестесін тексеріңіз.';
                }
            }
        }
    } else {
        try {
            $query = database()->prepare('SELECT id, password_hash FROM chat_users WHERE username = ?');
            $query->execute(array($username));
            $account = $query->fetch();
            if ($account && verifyPassword($password, $account['password_hash'])) {
                $id = $account['id'];
            } else {
                $error = 'Логин немесе құпиясөз қате.';
            }
        } catch (PDOException $exception) {
            $error = 'Аккаунтты ашу мүмкін болмады. Дерекқорды және chat_users кестесін тексеріңіз.';
        }
    }
    if (isset($id)) {
        session_regenerate_id(true);
        $_SESSION = array('user_id' => (int) $id);
        redirect('index.php');
    }
}
$formToken = token();
?>
<!doctype html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $register ? 'Тіркелу' : 'Кіру'; ?> · Математикалық чат</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-nav { display: flex; gap: .75rem; margin: 1rem 0; }
        .auth-nav a { padding: .45rem .75rem; border-radius: 8px; text-decoration: none; }
        .auth-nav a[aria-current] { background: #e4efff; font-weight: 650; }
    </style>
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="brand"><span aria-hidden="true">∑</span> Математикалық чат</div>
        <nav class="auth-nav" aria-label="Аккаунт">
            <a href="auth.php?mode=register"<?php if ($register): ?> aria-current="page"<?php endif; ?>>Тіркелу</a>
            <a href="auth.php?mode=login"<?php if (!$register): ?> aria-current="page"<?php endif; ?>>Кіру</a>
        </nav>
        <h1><?php echo $register ? 'Тіркелу' : 'Чатқа кіру'; ?></h1>
        <?php if ($error): ?><p class="error" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
        <form method="post" action="<?php echo $register ? 'auth.php?mode=register' : 'auth.php?mode=login'; ?>">
            <input type="hidden" name="token" value="<?php echo escape($formToken); ?>">
            <?php if ($register): ?>
                <label>Аты-жөніңіз<input name="name" maxlength="80" autocomplete="name" value="<?php echo escape($name); ?>" required></label>
            <?php endif; ?>
            <label>Логин<input name="username" minlength="3" maxlength="32" pattern="[A-Za-z0-9_.\-]{3,32}"
                autocomplete="username" value="<?php echo escape($username); ?>" required></label>
            <label>Құпиясөз<input type="password" name="password" <?php if ($register): ?>minlength="8" maxlength="72"<?php endif; ?>
                autocomplete="<?php echo $register ? 'new-password' : 'current-password'; ?>" required></label>
            <button type="submit"><?php echo $register ? 'Тіркелу' : 'Кіру'; ?></button>
        </form>
    </main>
</body>
</html>
