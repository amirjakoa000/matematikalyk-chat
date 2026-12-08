<?php
require __DIR__ . '/bootstrap.php';
$currentUser = userId();
requirePost();

$peer = recipient(isset($_POST['peer']) ? $_POST['peer'] : null, $currentUser);
if (!$peer) {
    header('HTTP/1.1 404 Not Found');
    exit('Пайдаланушы табылмады.');
}

$message = trim(input('message'));
if ($message === '' || strlen($message) > 16000 || !preg_match('//u', $message)) {
    $_SESSION['error'] = 'Хабарлама жазыңыз. Көлемі 16 000 байттан аспауы керек.';
} else {
    $insert = database()->prepare('INSERT INTO chat_messages (sender_id, recipient_id, body) VALUES (?, ?, ?)');
    $insert->execute(array($currentUser, $peer['id'], $message));
}
redirect('index.php?peer=' . $peer['id']);
