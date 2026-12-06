<?php
// Добавление / удаление фильма из избранного (POST)
require_once 'includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('catalog.php');
}
csrf_verify();

$uid = current_user_id();
$id  = (int)post_val('movie_id');
$back = post_val('back');
// Разрешаем возврат только на каталог или избранное
if (!preg_match('/^(catalog|favorites)\.php(\?[^\r\n]*)?$/', $back)) {
    $back = 'catalog.php';
}

$movie = get_user_movie($id, $uid);
if ($movie) {
    if ($movie['is_fav']) {
        $st = db()->prepare('DELETE FROM favorites WHERE user_id = :u AND movie_id = :m');
    } else {
        $st = db()->prepare('INSERT IGNORE INTO favorites (user_id, movie_id) VALUES (:u, :m)');
    }
    $st->execute(array(':u' => $uid, ':m' => $id));
}
redirect($back);
?>