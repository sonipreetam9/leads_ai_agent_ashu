<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (hash_equals(DASHBOARD_PASSWORD, $_POST['password'] ?? '')) {
    session_regenerate_id(true);
    $_SESSION['ok'] = true;
    header('Location: index.php');
    exit;
  }
  $error = 'Galat password';
}
?>
<!doctype html>
<html lang="hi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Lead Agent</title>
  <style>
    body {
      font-family: system-ui, sans-serif;
      background: #f3f4f6;
      display: flex;
      min-height: 100vh;
      align-items: center;
      justify-content: center;
      margin: 0
    }

    form {
      background: #fff;
      padding: 28px;
      border-radius: 12px;
      box-shadow: 0 2px 12px #0001;
      width: 300px
    }

    h1 {
      font-size: 20px;
      margin: 0 0 16px
    }

    input,
    button {
      width: 100%;
      padding: 10px;
      font-size: 15px;
      box-sizing: border-box;
      border-radius: 8px;
      border: 1px solid #ccc
    }

    button {
      background: #2563eb;
      color: #fff;
      border: 0;
      margin-top: 10px;
      cursor: pointer
    }

    .err {
      color: #b91c1c;
      font-size: 14px;
      margin-bottom: 8px
    }
  </style>
</head>

<body>
  <form method="post">
    <h1>Lead Agent</h1>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <input type="password" name="password" placeholder="Password" autofocus required>
    <button type="submit">Login</button>
  </form>
</body>

</html>