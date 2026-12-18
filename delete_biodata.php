<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('my_biodata.php');
csrf_check();
$b = get_owned_biodata((int)($_POST['id'] ?? 0));
delete_upload($b['photo']);
db()->prepare('DELETE FROM biodata WHERE id=? AND user_id=?')->execute([$b['id'], $_SESSION['user_id']]);
log_activity((int)$_SESSION['user_id'], 'Deleted bio-data “' . $b['title'] . '”');
flash('success', 'Bio-data deleted.');
redirect('my_biodata.php');
