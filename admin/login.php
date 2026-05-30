<?php
require_once __DIR__.'/../config.php';
if (session_status()===PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['admin_logged_in'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify();
    $u = trim($_POST['username']??'');
    $p = $_POST['password']??'';
    if ($u===''||$p==='') {
        $error = 'Please enter your username and password.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username=:u LIMIT 1');
        $stmt->execute([':u'=>$u]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($p,$admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $admin['username'];
            $pdo->prepare('UPDATE admins SET last_login=NOW() WHERE id=:id')
                ->execute([':id'=>$admin['id']]);
            header('Location: index.php'); exit;
        } else {
            sleep(1);
            $error = 'Incorrect username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — <?=SITE_NAME?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{
  font-family:'DM Sans',sans-serif;
  background:#000;color:#f0f0f0;
  min-height:100vh;display:flex;
  align-items:center;justify-content:center;
  -webkit-font-smoothing:antialiased;
}
.card{
  background:#0d0d0d;
  border:1px solid rgba(255,255,255,.08);
  border-radius:14px;
  padding:44px 40px;
  width:100%;max-width:380px;
  box-shadow:0 24px 60px rgba(0,0,0,.6);
}
.logo{
  display:flex;align-items:center;gap:7px;
  justify-content:center;margin-bottom:6px;
}
.logo-wm{
  font-family:'Syne',sans-serif;
  font-size:19px;font-weight:800;
  color:#fff;letter-spacing:2px;text-transform:uppercase;
}
.logo-wm em{font-style:normal;color:rgba(255,255,255,.35);font-weight:600;}
.sub{text-align:center;font-size:13px;color:#555;margin-bottom:34px;}
label{display:block;font-size:11px;font-weight:500;color:#666;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;}
input[type=text],input[type=password]{
  width:100%;padding:10px 13px;
  background:#080808;
  border:1px solid rgba(255,255,255,.1);
  border-radius:7px;
  font-family:'DM Sans',sans-serif;font-size:14px;
  color:#f0f0f0;outline:none;
  transition:border-color .15s;
}
input:focus{border-color:rgba(255,255,255,.3);}
.fg{margin-bottom:18px;}
.btn{
  width:100%;padding:11px;
  background:#1c1c1c;
  border:1px solid rgba(255,255,255,.15);
  border-radius:7px;
  font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;
  color:#f0f0f0;cursor:pointer;margin-top:4px;
  transition:background .15s,border-color .15s,color .15s;
}
.btn:hover{background:#282828;border-color:rgba(255,255,255,.26);color:#fff;}
.err{
  background:rgba(251,113,133,.1);
  border:1px solid rgba(251,113,133,.25);
  border-radius:7px;color:#fb7185;
  font-size:13px;padding:11px 14px;margin-bottom:20px;
}
.back{
  display:block;text-align:center;
  margin-top:22px;font-size:12px;color:#444;
  text-decoration:none;transition:color .15s;
}
.back:hover{color:#888;}
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <svg width="22" height="24" viewBox="0 0 22 24" fill="none">
      <path d="M3 21 C3 21, 0 12, 7 6 C12 1, 20 2, 20 2" stroke="white" stroke-width="1.8" stroke-linecap="round" fill="none"/>
      <path d="M20 2 C20 2, 10 5, 7 11 C4 16, 7 19, 7 19" stroke="white" stroke-width=".9" stroke-linecap="round" fill="none" opacity=".35"/>
    </svg>
    <span class="logo-wm">OPEN<em>SHELF</em></span>
  </div>
  <p class="sub">Admin access only</p>

  <?php if($error): ?>
    <div class="err"><?=htmlspecialchars($error)?></div>
  <?php endif; ?>

  <form method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?=csrf_token()?>">
    <div class="fg">
      <label for="u">Username</label>
      <input id="u" type="text" name="username"
             value="<?=htmlspecialchars($_POST['username']??'')?>"
             autocomplete="username" required autofocus>
    </div>
    <div class="fg">
      <label for="p">Password</label>
      <input id="p" type="password" name="password"
             autocomplete="current-password" required>
    </div>
    <button class="btn" type="submit">Sign in</button>
  </form>

  <a class="back" href="../index.php">← Back to library</a>
</div>
</body>
</html>
