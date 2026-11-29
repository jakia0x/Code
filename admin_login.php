<?php
session_start();
$error="";
if($_SERVER['REQUEST_METHOD']==='POST') {
    if(($_POST['username']??'')==='admin'&&($_POST['password']??'')==='12345') {
        $_SESSION['admin']=true;
        header("Location: admin.php");
        exit;
    }
    else $error="Incorrect username or password.";
}
$pageTitle="Admin login";
include "header.php";
?>
<main
    class="container narrow">
<div
    class="form-card login">
<span
    class="eyebrow">STORE MANAGEMENT</span>
<h2>Admin login</h2>
<?php
if($error)echo '<p class="error">'.htmlspecialchars($error).'</p>';
?>
<form
    method="post">
<label>Username<input
    name="username" required>
</label>
<label>Password<input
    type="password"
    name="password" required>
</label>
<button
    class="btn">Login</button>
</form>
</div>
</main>
<?php
include "footer.php";
?>
