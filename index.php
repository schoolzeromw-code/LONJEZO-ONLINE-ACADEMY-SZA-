<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
session_start();

/* ===== DATABASE ===== */
$db = new PDO("sqlite:lonjezo.db");

/* ===== TABLES ===== */
$db->exec("
CREATE TABLE IF NOT EXISTS users(
id INTEGER PRIMARY KEY,
username TEXT UNIQUE,
password TEXT,
role TEXT DEFAULT 'student'
);

CREATE TABLE IF NOT EXISTS profiles(
id INTEGER PRIMARY KEY,
user_id INTEGER,
fullname TEXT,
email TEXT,
phone TEXT,
program TEXT
);
");

/* ===== DEFAULT USERS ===== */
if(!$db->query("SELECT 1 FROM users WHERE username='admin'")->fetch()){
    $db->prepare("INSERT INTO users(username,password,role)
    VALUES('admin',?, 'admin')")
    ->execute([password_hash("admin123",PASSWORD_DEFAULT)]);
}

if(!$db->query("SELECT 1 FROM users WHERE username='staff'")->fetch()){
    $db->prepare("INSERT INTO users(username,password,role)
    VALUES('staff',?, 'staff')")
    ->execute([password_hash("staff123",PASSWORD_DEFAULT)]);
}

/* ===== ROUTER ===== */
$page = $_GET['page'] ?? 'login';

/* ===== LOGIN ===== */
if($page=="login" && isset($_POST['login'])){
    $u = $db->prepare("SELECT * FROM users WHERE username=?");
    $u->execute([$_POST['username']]);
    $user = $u->fetch();

    if($user && password_verify($_POST['password'],$user['password'])){
        $_SESSION['user']=$user;
        header("Location:?page=dashboard"); exit;
    } else $error="Invalid login";
}

/* ===== REGISTER ===== */
if($page=="register" && isset($_POST['register'])){
    $db->prepare("INSERT INTO users(username,password) VALUES(?,?)")
    ->execute([$_POST['username'], password_hash($_POST['password'],PASSWORD_DEFAULT)]);
    $uid=$db->lastInsertId();

    $db->prepare("INSERT INTO profiles(user_id,fullname,email,phone,program)
    VALUES(?,?,?,?,?)")->execute([
        $uid,$_POST['fullname'],$_POST['email'],$_POST['phone'],$_POST['program']
    ]);

    echo "Registered <a href='?'>Login</a>"; exit;
}

/* ===== RESET ===== */
if($page=="reset" && isset($_POST['reset'])){
    $db->prepare("UPDATE users SET password=? WHERE username=?")
    ->execute([password_hash($_POST['new_password'],PASSWORD_DEFAULT),$_POST['username']]);
    echo "Password reset <a href='?'>Login</a>"; exit;
}

/* ===== AUTH ===== */
if(!in_array($page,['login','register','reset']) && !isset($_SESSION['user'])){
    header("Location:?"); exit;
}

$role = $_SESSION['user']['role'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LONJEZO ONLINE ACADEMY</title>

<style>
body{margin:0;font-family:Segoe UI;background:#f4f6fb;}
.sidebar{width:240px;height:100vh;position:fixed;background:#0b2c5f;color:#fff;padding-top:20px;}
.sidebar img{width:120px;display:block;margin:auto;}
.sidebar a{display:block;padding:12px;color:#fff;text-decoration:none;}
.sidebar a:hover{background:#f5b400;color:#000;}
.topbar{margin-left:240px;background:#fff;padding:15px;}
.content{margin-left:240px;padding:20px;}
.hero{background:#0b2c5f;color:#fff;padding:30px;border-radius:10px;display:flex;justify-content:space-between;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-top:20px;}
.card{background:#fff;padding:20px;border-radius:10px;}
input,button{padding:10px;width:100%;margin:5px 0;}
button{background:#f5b400;border:none;}
</style>
</head>

<body>

<?php if($page=="login"){ ?>

<div style="max-width:400px;margin:auto;padding:50px">
<img src="uploads/logo.png" style="width:150px;display:block;margin:auto">
<h2>Login</h2>
<form method="POST">
<input name="username" placeholder="Username">
<input type="password" name="password" placeholder="Password">
<button name="login">Login</button>
</form>
<?= $error ?? "" ?>
<p><a href="?page=register">Register</a></p>
<p><a href="?page=reset">Forgot Password?</a></p>
</div>

<?php } elseif($page=="register"){ ?>

<div style="max-width:400px;margin:auto;padding:50px">
<h2>Register</h2>
<form method="POST">
<input name="fullname" placeholder="Full Name">
<input name="username">
<input type="password" name="password">
<input name="email">
<input name="phone">
<input name="program">
<button name="register">Register</button>
</form>
</div>

<?php } elseif($page=="reset"){ ?>

<div style="max-width:400px;margin:auto;padding:50px">
<h2>Reset Password</h2>
<form method="POST">
<input name="username">
<input type="password" name="new_password">
<button name="reset">Reset</button>
</form>
</div>

<?php } else { ?>

<div class="sidebar">
<img src="uploads/logo.png">
<a href="?page=dashboard">Dashboard</a>

<?php if($role=="student"){ ?>
<a href="#">Courses</a>
<a href="#">Assignments</a>
<a href="#">Exams</a>
<?php } ?>

<?php if($role=="staff"){ ?>
<a href="#">Upload</a>
<a href="#">Students</a>
<?php } ?>

<?php if($role=="admin"){ ?>
<a href="?page=users">Users</a>
<a href="?page=reset_user">Reset Users</a>
<?php } ?>

<a href="?page=profile">Profile</a>
<a href="?page=logout">Logout</a>
</div>

<div class="topbar">Welcome <?= $_SESSION['user']['username'] ?></div>

<div class="content">

<?php if($page=="dashboard"){ ?>

<div class="hero">
<div>
<h2>LONJEZO ONLINE ACADEMY</h2>
<p><?= $role ?> dashboard</p>
</div>
<img src="uploads/logo.png" height="80">
</div>

<div class="grid">

<?php if($role=="student"){ ?>
<div class="card">📚 Courses</div>
<div class="card">📝 Assignments</div>
<div class="card">🧪 Exams</div>
<?php } ?>

<?php if($role=="staff"){ ?>
<div class="card">⬆ Upload</div>
<div class="card">👨‍🎓 Students</div>
<?php } ?>

<?php if($role=="admin"){ ?>
<div class="card">👥 Users</div>
<div class="card">📊 Analytics</div>
<?php } ?>

</div>

<?php } ?>

<?php if($page=="profile"){
if(isset($_POST['save'])){
$db->prepare("UPDATE profiles SET fullname=?,email=?,phone=?,program=? WHERE user_id=?")
->execute([$_POST['fullname'],$_POST['email'],$_POST['phone'],$_POST['program'],$_SESSION['user']['id']]);
}
if(isset($_POST['pass'])){
$db->prepare("UPDATE users SET password=? WHERE id=?")
->execute([password_hash($_POST['new_pass'],PASSWORD_DEFAULT),$_SESSION['user']['id']]);
}
$p=$db->query("SELECT * FROM profiles WHERE user_id=".$_SESSION['user']['id'])->fetch();
?>

<div class="card">
<form method="POST">
<input name="fullname" value="<?=$p['fullname']?>">
<input name="email" value="<?=$p['email']?>">
<input name="phone" value="<?=$p['phone']?>">
<input name="program" value="<?=$p['program']?>">
<button name="save">Save</button>
</form>

<h3>Change Password</h3>
<form method="POST">
<input type="password" name="new_pass">
<button name="pass">Update</button>
</form>
</div>

<?php } ?>

<?php if($page=="users" && $role=="admin"){
foreach($db->query("SELECT * FROM users") as $u){
echo "<div class='card'>{$u['username']} ({$u['role']})</div>";
}
} ?>

<?php if($page=="reset_user" && $role=="admin"){
if(isset($_POST['reset_user'])){
$db->prepare("UPDATE users SET password=? WHERE id=?")
->execute([password_hash($_POST['new_password'],PASSWORD_DEFAULT),$_POST['id']]);
}
foreach($db->query("SELECT * FROM users") as $u){
echo "<div class='card'>
{$u['username']}
<form method='POST'>
<input type='hidden' name='id' value='{$u['id']}'>
<input name='new_password'>
<button name='reset_user'>Reset</button>
</form>
</div>";
}
} ?>

</div>

<?php if($page=="logout"){ session_destroy(); header("Location:?"); } ?>

<?php } ?>

</body>
</html>
