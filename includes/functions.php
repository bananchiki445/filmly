<?php
require_once dirname(__FILE__) . '/db.php';

if (session_id() === '') {
    session_start();
}
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

/* ---------- Общие помощники ---------- */

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function post_val($key)
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : '';
}

function get_val($key)
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : '';
}

function str_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function format_date($ts)
{
    return date('d.m.Y', strtotime($ts));
}

/* ---------- Flash-сообщения ---------- */

function flash($type, $msg)
{
    $_SESSION['flash'] = array('type' => $type, 'msg' => $msg);
}

function get_flash()
{
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/* ---------- CSRF ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = md5(uniqid(mt_rand(), true)) . md5(uniqid(mt_rand(), true));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify()
{
    if (!isset($_POST['csrf']) || !isset($_SESSION['csrf']) || $_POST['csrf'] !== $_SESSION['csrf']) {
        die('Ошибка безопасности формы. Вернитесь назад и обновите страницу.');
    }
}

/* ---------- Пароли (совместимо со старыми версиями PHP) ---------- */

function make_password_hash($password)
{
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    $salt = md5(uniqid(mt_rand(), true));
    return 'sha$' . $salt . '$' . hash('sha256', $salt . $password);
}

function check_password($password, $stored)
{
    if (strpos($stored, 'sha$') === 0) {
        $parts = explode('$', $stored);
        return count($parts) === 3 && hash('sha256', $parts[1] . $password) === $parts[2];
    }
    return function_exists('password_verify') && password_verify($password, $stored);
}

/* ---------- Авторизация ---------- */

function is_logged()
{
    return !empty($_SESSION['user_id']);
}

function require_login()
{
    if (!is_logged()) {
        redirect('login.php');
    }
}

function guest_only()
{
    if (is_logged()) {
        redirect('catalog.php');
    }
}

function current_user_id()
{
    return is_logged() ? (int)$_SESSION['user_id'] : 0;
}

/* ---------- Статусы и оценки ---------- */

function status_labels()
{
    return array(
        'want'     => 'Хочу посмотреть',
        'watching' => 'Смотрю',
        'watched'  => 'Посмотрел',
    );
}

function render_stars($n)
{
    $n = (int)$n;
    if ($n < 1) {
        return '<span class="stars stars-empty">—</span>';
    }
    $out = '<span class="stars" title="Оценка: ' . $n . ' из 5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="' . ($i <= $n ? 'on' : 'off') . '">★</span>';
    }
    return $out . '</span>';
}

/* ---------- Работа с данными ---------- */

function get_genres()
{
    return db()->query('SELECT id, name FROM genres ORDER BY name')->fetchAll();
}

/** Количество фильмов по каждому статусу. */
function movie_counts($uid)
{
    $counts = array('want' => 0, 'watching' => 0, 'watched' => 0);
    $st = db()->prepare('SELECT status, COUNT(*) AS c FROM movies WHERE user_id = :uid GROUP BY status');
    $st->execute(array(':uid' => $uid));
    foreach ($st->fetchAll() as $row) {
        $counts[$row['status']] = (int)$row['c'];
    }
    return $counts;
}

/** Варианты сортировки: ключ => array(подпись, SQL). */
function sort_options()
{
    $r = "(m.rating IS NULL OR m.status <> 'watched')";
    return array(
        'date_desc'   => array('Сначала новые',        'm.created_at DESC, m.id DESC'),
        'date_asc'    => array('Сначала старые',       'm.created_at ASC, m.id ASC'),
        'title_asc'   => array('По названию А–Я',      'm.title ASC'),
        'title_desc'  => array('По названию Я–А',      'm.title DESC'),
        'rating_desc' => array('По оценке: высокие',   $r . ' ASC, m.rating DESC, m.title ASC'),
        'rating_asc'  => array('По оценке: низкие',    $r . ' ASC, m.rating ASC, m.title ASC'),
    );
}

/**
 * Список фильмов пользователя с фильтрами, поиском и сортировкой.
 * $f: q, status, genre, sort
 */
function get_movies($uid, $f, $onlyFav = false)
{
    $sql = 'SELECT m.*, g.name AS genre_name, (fv.movie_id IS NOT NULL) AS is_fav
            FROM movies m
            JOIN genres g ON g.id = m.genre_id
            LEFT JOIN favorites fv ON fv.movie_id = m.id AND fv.user_id = m.user_id
            WHERE m.user_id = :uid';
    $p = array(':uid' => $uid);

    if ($onlyFav) {
        $sql .= ' AND fv.movie_id IS NOT NULL';
    }
    $labels = status_labels();
    if ($f['status'] !== '' && isset($labels[$f['status']])) {
        $sql .= ' AND m.status = :st';
        $p[':st'] = $f['status'];
    }
    if ((int)$f['genre'] > 0) {
        $sql .= ' AND m.genre_id = :gid';
        $p[':gid'] = (int)$f['genre'];
    }
    if ($f['q'] !== '') {
        // Сравнение utf8_unicode_ci не зависит от регистра букв (в т.ч. кириллицы)
        $sql .= ' AND m.title LIKE :q';
        $p[':q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
    }

    $opts = sort_options();
    $key = isset($opts[$f['sort']]) ? $f['sort'] : 'date_desc';
    $sql .= ' ORDER BY ' . $opts[$key][1];

    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

/** Найти жанр по названию или создать. Возвращает id. */
function find_or_create_genre($name)
{
    $st = db()->prepare('SELECT id FROM genres WHERE name = :n');
    $st->execute(array(':n' => $name));
    $id = $st->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $ins = db()->prepare('INSERT INTO genres (name) VALUES (:n)');
    $ins->execute(array(':n' => $name));
    return (int)db()->lastInsertId();
}

/** Фильм текущего пользователя или null. */
function get_user_movie($id, $uid)
{
    $st = db()->prepare(
        'SELECT m.*, (fv.movie_id IS NOT NULL) AS is_fav
         FROM movies m
         LEFT JOIN favorites fv ON fv.movie_id = m.id AND fv.user_id = m.user_id
         WHERE m.id = :id AND m.user_id = :uid'
    );
    $st->execute(array(':id' => $id, ':uid' => $uid));
    $row = $st->fetch();
    return $row ? $row : null;
}
?>