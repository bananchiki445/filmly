<?php
require_once 'includes/functions.php';
guest_only();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email    = post_val('email');
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    $st = db()->prepare('SELECT id, username, password_hash FROM users WHERE email = :e');
    $st->execute(array(':e' => $email));
    $user = $st->fetch();

    if ($user && check_password($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('catalog.php');
    }
    $error = 'Неверный e-mail или пароль.';
}

$pageTitle = 'Вход';
$bodyClass = 'auth-page';
include 'includes/header.php';
?>
<div class="auth-card">
    <div class="auth-logo">FILMLY</div>
    <div class="auth-sub">Вход в аккаунт</div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <?php echo csrf_field(); ?>
        <div class="field">
            <label for="email">Электронная почта</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" placeholder="example@mail.ru" required>
        </div>
        <div class="field">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" placeholder="Введите пароль" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Войти</button>
    </form>
    <p class="auth-alt">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</div>
<?php include 'includes/footer.php'; ?>
