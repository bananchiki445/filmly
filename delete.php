<?php
// Удаление фильма с подтверждением
require_once 'includes/functions.php';
require_login();

$uid   = current_user_id();
$id    = (int)(isset($_REQUEST['id']) ? $_REQUEST['id'] : 0);
$movie = get_user_movie($id, $uid);

if (!$movie) {
    flash('error', 'Фильм не найден.');
    redirect('catalog.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $st = db()->prepare('DELETE FROM movies WHERE id = :id AND user_id = :u');
    $st->execute(array(':id' => $id, ':u' => $uid));
    flash('success', 'Фильм «' . $movie['title'] . '» удалён.');
    redirect('catalog.php');
}

$pageTitle = 'Удаление фильма';
$bodyClass = 'auth-page';
include 'includes/header.php';
?>
<div class="auth-card">
    <div class="auth-logo">Удалить фильм?</div>
    <div class="auth-sub">Это действие нельзя отменить</div>
    <p class="confirm-title">«<?php echo e($movie['title']); ?>»</p>
    <form method="post" action="delete.php" class="btn-row">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo (int)$movie['id']; ?>">
        <button type="submit" class="btn btn-primary">Да, удалить</button>
        <a class="btn btn-ghost" href="catalog.php">Отмена</a>
    </form>
</div>
<?php include 'includes/footer.php'; ?>
