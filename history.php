<?php
require __DIR__ . '/bootstrap.php';
$currentUser = userId();
$peer = recipient(isset($_GET['peer']) ? $_GET['peer'] : null, $currentUser);
if (!$peer) {
    header('HTTP/1.1 404 Not Found');
    exit;
}
session_write_close();

$query = database()->prepare(
    'SELECT id, sender_id, body, created_at FROM chat_messages
     WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
     ORDER BY id'
);
$query->execute(array($currentUser, $peer['id'], $peer['id'], $currentUser));
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($query->fetchAll(), 0);
