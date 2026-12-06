<?php
// Добавление и редактирование фильма: название, жанр, статус, оценка
require_once 'includes/functions.php';
require_login();

$uid     = current_user_id();
$id      = (int)get_val('id');
if ($id === 0 && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}
$editing = $id > 0;
$labels  = status_labels();
$genres  = get_genres();
$errors  = array();

$data = array('title' => '', 'genre_id' => '', 'new_genre' => '', 'status' => 'want', 'rating' => '', 'favorite' => 0);

if ($editing) {
    $movie = get_user_movie($id, $uid);
    if (!$movie) {
        flash('error', 'Фильм не найден.');
        redirect('catalog.php');
    }
    $data['title']    = $movie['title'];
    $data['genre_id'] = $movie['genre_id'];
    $data['status']   = $movie['status'];
    $data['rating']   = $movie['rating'];
    $data['favorite'] = (int)$movie['is_fav'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data['title']     = post_val('title');
    $data['genre_id']  = post_val('genre_id');
    $data['new_genre'] = post_val('new_genre');
    $data['status']    = post_val('status');
    $data['rating']    = post_val('rating');
    $data['favorite']  = isset($_POST['favorite']) ? 1 : 0;

    // Название обязательно
    if ($data['title'] === '') {
        $errors[] = 'Укажите название фильма.';
    } elseif (str_len($data['title']) > 255) {
        $errors[] = 'Название слишком длинное (максимум 255 символов).';
    }

    // Статус
    if (!isset($labels[$data['status']])) {
        $errors[] = 'Выберите статус.';
    }

    // Жанр: выбранный из списка или новый
    $genreId = 0;
    if ($data['new_genre'] !== '') {
        if (str_len($data['new_genre']) > 50) {
            $errors[] = 'Название жанра слишком длинное (максимум 50 символов).';
        }
    } else {
        $genreId = (int)$data['genre_id'];
        $chk = db()->prepare('SELECT COUNT(*) FROM genres WHERE id = :id');
        $chk->execute(array(':id' => $genreId));
        if ($genreId <= 0 || !$chk->fetchColumn()) {
            $errors[] = 'Выберите жанр или введите новый.';
        }
    }

    // Оценка 1–5 — только при статусе «посмотрел», иначе сбрасывается
    $rating = null;
    if (!$errors && $data['status'] === 'watched' && $data['rating'] !== '') {
        $r = (int)$data['rating'];
        if ($r < 1 || $r > 5) {
            $errors[] = 'Оценка должна быть от 1 до 5.';
        } else {
            $rating = $r;
        }
    }

    if (!$errors) {
        if ($data['new_genre'] !== '') {
            $genreId = find_or_create_genre($data['new_genre']);
        }

        if ($editing) {
            $st = db()->prepare(
                'UPDATE movies SET title = :t, genre_id = :g, status = :s, rating = :r, updated_at = NOW()
                 WHERE id = :id AND user_id = :u'
            );
            $st->execute(array(':t' => $data['title'], ':g' => $genreId, ':s' => $data['status'],
                               ':r' => $rating, ':id' => $id, ':u' => $uid));
            $movieId = $id;
        } else {
            $st = db()->prepare(
                'INSERT INTO movies (user_id, title, genre_id, status, rating) VALUES (:u, :t, :g, :s, :r)'
            );
            $st->execute(array(':u' => $uid, ':t' => $data['title'], ':g' => $genreId,
                               ':s' => $data['status'], ':r' => $rating));
            $movieId = (int)db()->lastInsertId();
        }

        // Избранное
        if ($data['favorite']) {
            $f = db()->prepare('INSERT IGNORE INTO favorites (user_id, movie_id) VALUES (:u, :m)');
        } else {
            $f = db()->prepare('DELETE FROM favorites WHERE user_id = :u AND movie_id = :m');
        }
        $f->execute(array(':u' => $uid, ':m' => $movieId));

        flash('success', $editing ? 'Изменения сохранены.' : 'Фильм добавлен в каталог.');
        redirect('catalog.php');
    }
    $genres = get_genres();
}

$isWatched = ($data['status'] === 'watched');
$pageTitle = $editing ? 'Редактирование фильма' : 'Новый фильм';
$active    = 'add';
include 'includes/header.php';
?>
<div class="form-card">
    <h1 class="page-title"><?php echo $editing ? 'Редактирование фильма' : 'Новый фильм'; ?></h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?php echo e($err); ?></div>
    <?php endforeach; ?>

    <form method="post" action="movie_form.php<?php echo $editing ? '?id=' . $id : ''; ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php if ($editing): ?><input type="hidden" name="id" value="<?php echo $id; ?>"><?php endif; ?>

        <div class="field">
            <label for="title">Название *</label>
            <input type="text" id="title" name="title" maxlength="255" value="<?php echo e($data['title']); ?>" placeholder="Например: Начало" required>
        </div>

        <div class="row-2">
            <div class="field">
                <label for="genre_id">Жанр *</label>
                <select id="genre_id" name="genre_id">
                    <option value="">— выберите жанр —</option>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)$data['genre_id'] === (int)$g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="new_genre">Или новый жанр</label>
                <input type="text" id="new_genre" name="new_genre" maxlength="50" value="<?php echo e($data['new_genre']); ?>" placeholder="Введите название жанра">
            </div>
        </div>

        <div class="field">
            <label>Статус *</label>
            <div class="status-group">
                <?php foreach ($labels as $key => $label): ?>
                    <label class="status-opt">
                        <input type="radio" name="status" value="<?php echo e($key); ?>" <?php echo $data['status'] === $key ? 'checked' : ''; ?>>
                        <span><?php echo e($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="field">
            <label>Оценка</label>
            <div class="stars-input <?php echo $isWatched ? '' : 'disabled'; ?>" id="starsInput">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>"
                        <?php echo ((int)$data['rating'] === $i && $isWatched) ? 'checked' : ''; ?>
                        <?php echo $isWatched ? '' : 'disabled'; ?>>
                    <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> из 5">★</label>
                <?php endfor; ?>
            </div>
            <div class="hint" id="ratingHint">
                <?php echo $isWatched ? 'Выберите от 1 до 5 звёзд.' : 'Оценка доступна только для статуса «Посмотрел».'; ?>
                <button type="button" class="link-btn" id="clearRating">сбросить</button>
            </div>
        </div>

        <label class="check">
            <input type="checkbox" name="favorite" value="1" <?php echo $data['favorite'] ? 'checked' : ''; ?>>
            <span>Добавить в избранное ♥</span>
        </label>

        <div class="btn-row">
            <button type="submit" class="btn btn-primary"><?php echo $editing ? 'Сохранить' : 'Добавить фильм'; ?></button>
            <a class="btn btn-ghost" href="catalog.php">Отмена</a>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>
