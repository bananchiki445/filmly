<?php
require_once 'includes/functions.php';
guest_only();

$errors = array();
$old = array('username' => '', 'email' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = post_val('username');
    $email    = post_val('email');
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $confirm  = isset($_POST['password_confirm']) ? (string)$_POST['password_confirm'] : '';
    $old = array('username' => $username, 'email' => $email);

    if (str_len($username) < 3 || str_len($username) > 30) {
        $errors[] = 'Имя пользователя: от 3 до 30 символов.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || str_len($email) > 100) {
        $errors[] = 'Введите корректный адрес электронной почты.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль должен содержать не менее 6 символов.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :e OR username = :u');
        $st->execute(array(':e' => $email, ':u' => $username));
        if ($st->fetchColumn() > 0) {
            $errors[] = 'Пользователь с таким именем или e-mail уже существует.';
        }
    }

    if (!$errors) {
        $ins = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (:u, :e, :p)');
        $ins->execute(array(':u' => $username, ':e' => $email, ':p' => make_password_hash($password)));
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int)db()->lastInsertId();
        $_SESSION['username'] = $username;
        flash('success', 'Аккаунт создан. Добро пожаловать!');
        redirect('catalog.php');
    }
}

$pageTitle = 'Регистрация';
$bodyClass = 'auth-page';
include 'includes/header.php';
?>
<div class="auth-card">
    <div class="auth-logo">FILMLY</div>
    <div class="auth-sub">Регистрация</div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?php echo e($err); ?></div>
    <?php endforeach; ?>

    <form method="post" action="register.php" novalidate>
        <?php echo csrf_field(); ?>
        <div class="field">
            <label for="username">Имя пользователя</label>
            <input type="text" id="username" name="username" value="<?php echo e($old['username']); ?>" placeholder="Ваше имя" required>
        </div>
        <div class="field">
            <label for="email">Электронная почта</label>
            <input type="email" id="email" name="email" value="<?php echo e($old['email']); ?>" placeholder="example@mail.ru" required>
        </div>
        <div class="field">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" placeholder="Минимум 6 символов" required>
        </div>
        <div class="field">
            <label for="password_confirm">Подтверждение пароля</label>
            <input type="password" id="password_confirm" name="password_confirm" placeholder="Повторите пароль" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Создать аккаунт</button>
    </form>
    <p class="auth-alt">Уже есть аккаунт? <a href="login.php">Войти</a></p>
</div>
<?php include 'includes/footer.php'; ?>
