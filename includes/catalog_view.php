<?php
/**
 * Общее представление каталога. Ожидает переменные:
 *   $favOnly (bool), $formAction (string), $pageHeading (string), $active
 */
$uid = current_user_id();
$labels = status_labels();
$sorts = sort_options();
$genres = get_genres();

$filters = array(
    'q'      => get_val('q'),
    'status' => get_val('status'),
    'genre'  => get_val('genre'),
    'sort'   => get_val('sort') !== '' ? get_val('sort') : 'date_desc',
);
if (!isset($sorts[$filters['sort']])) {
    $filters['sort'] = 'date_desc';
}

$counts = movie_counts($uid);
$movies = get_movies($uid, $filters, $favOnly);
$hasFilters = ($filters['q'] !== '' || $filters['status'] !== '' || (int)$filters['genre'] > 0);

$pageTitle = $pageHeading;
include dirname(__FILE__) . '/header.php';
?>

<h1 class="page-title"><?php echo e($pageHeading); ?></h1>

<!-- Количество фильмов по каждому статусу -->
<section class="stats">
<?php foreach ($labels as $key => $label): ?>
    <a class="stat" href="catalog.php?status=<?php echo e($key); ?>">
        <span class="stat-num"><?php echo (int)$counts[$key]; ?></span>
        <span class="stat-label"><?php echo e($label); ?></span>
    </a>
<?php endforeach; ?>
</section>

<!-- Фильтры, поиск, сортировка -->
<form class="filters" method="get" action="<?php echo e($formAction); ?>" id="filtersForm">
    <div class="field grow">
        <label for="q">Поиск по названию</label>
        <input type="text" id="q" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Введите название фильма">
    </div>
    <div class="field">
        <label for="status">Фильтр по статусу</label>
        <select id="status" name="status" class="auto-submit">
            <option value="">Все статусы</option>
            <?php foreach ($labels as $key => $label): ?>
                <option value="<?php echo e($key); ?>" <?php echo $filters['status'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="genre">Фильтр по жанру</label>
        <select id="genre" name="genre" class="auto-submit">
            <option value="">Все жанры</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)$filters['genre'] === (int)$g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="sort">Сортировка</label>
        <select id="sort" name="sort" class="auto-submit">
            <?php foreach ($sorts as $key => $opt): ?>
                <option value="<?php echo e($key); ?>" <?php echo $filters['sort'] === $key ? 'selected' : ''; ?>><?php echo e($opt[0]); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <noscript><button type="submit" class="btn btn-ghost">Применить</button></noscript>
    <a class="btn btn-primary" href="movie_form.php">+ Добавить</a>
</form>

<?php if ($hasFilters): ?>
    <p class="muted small">Найдено: <?php echo count($movies); ?> · <a href="<?php echo e($formAction); ?>">сбросить фильтры</a></p>
<?php endif; ?>

<!-- Список -->
<section class="movie-list">
<?php if (!$movies): ?>
    <div class="empty">
        <?php if ($hasFilters): ?>
            Ничего не найдено. Измените условия поиска.
        <?php elseif ($favOnly): ?>
            В избранном пока пусто. Нажмите ♥ рядом с фильмом в каталоге.
        <?php else: ?>
            Каталог пуст. <a href="movie_form.php">Добавьте первый фильм</a>.
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php foreach ($movies as $m): ?>
    <article class="movie">
        <form class="fav-form" method="post" action="favorite.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="movie_id" value="<?php echo (int)$m['id']; ?>">
            <input type="hidden" name="back" value="<?php echo e(basename($_SERVER['PHP_SELF']) . ($_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '')); ?>">
            <button type="submit" class="icon-btn fav <?php echo $m['is_fav'] ? 'is-fav' : ''; ?>"
                    title="<?php echo $m['is_fav'] ? 'Убрать из избранного' : 'В избранное'; ?>">♥</button>
        </form>

        <div class="movie-main">
            <div class="movie-title"><?php echo e($m['title']); ?></div>
            <div class="movie-meta">
                <span class="tag"><?php echo e($m['genre_name']); ?></span>
                <span class="date"><?php echo e(format_date($m['created_at'])); ?></span>
            </div>
        </div>

        <span class="badge badge-<?php echo e($m['status']); ?>"><?php echo e($labels[$m['status']]); ?></span>

        <div class="movie-rating">
            <?php if ($m['status'] === 'watched'): ?>
                <?php echo render_stars($m['rating']); ?>
            <?php else: ?>
                <span class="stars stars-empty" title="Оценка доступна только для просмотренных">—</span>
            <?php endif; ?>
        </div>

        <div class="movie-actions">
            <a class="icon-btn" href="movie_form.php?id=<?php echo (int)$m['id']; ?>" title="Редактировать">✎</a>
            <a class="icon-btn danger" href="delete.php?id=<?php echo (int)$m['id']; ?>" title="Удалить">✕</a>
        </div>
    </article>
<?php endforeach; ?>
</section>

<?php include dirname(__FILE__) . '/footer.php'; ?>
