<?php
$host = 'localhost';
$user = 'root';
$dbpass = '';
$dbname = 'resumecraft';
$conn = mysqli_connect($host, $user, $dbpass, $dbname);

function showAlert($title, $message, $icon, $redirect) {
    $title = json_encode($title);
    $message = json_encode($message);
    $icon = json_encode($icon);
    $redirect = json_encode($redirect);
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>ResumeCraft</title>
    <link rel='stylesheet' href='../css/auth.css'>
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <style>
      body.rc-alert-page{min-height:100vh;display:grid;place-items:center;padding:20px;}
      .swal2-popup.rc-swal-popup{border-radius:28px;padding:2.2em 2em;box-shadow:0 25px 80px rgba(35,20,90,.28);border:1px solid rgba(255,255,255,.8);backdrop-filter:blur(18px);}
      .swal2-popup.rc-swal-popup .swal2-title{font-family:'Plus Jakarta Sans',sans-serif;color:#201b35;font-weight:800;}
      .swal2-popup.rc-swal-popup .swal2-html-container{color:#77738b;font-family:'DM Sans',sans-serif;}
      .swal2-popup.rc-swal-popup .swal2-confirm{border-radius:12px!important;padding:12px 30px!important;font-weight:700;box-shadow:0 8px 20px rgba(101,70,223,.25);}
      .swal2-show.rc-pop-in{animation:rcPopIn .72s cubic-bezier(.18,.89,.32,1.28)!important;}
      .swal2-hide.rc-pop-out{animation:rcPopOut .22s ease-in forwards!important;}
      @keyframes rcPopIn{0%{opacity:0;transform:translateY(35px) scale(.55) rotate(-5deg)}65%{opacity:1;transform:translateY(-8px) scale(1.06) rotate(1deg)}100%{transform:translateY(0) scale(1) rotate(0)}}
      @keyframes rcPopOut{to{opacity:0;transform:scale(.82) translateY(15px)}}
      .swal2-icon.swal2-success{animation:rcIconBounce .65s .18s both;}
      @keyframes rcIconBounce{0%{transform:scale(.2);opacity:0}65%{transform:scale(1.18);opacity:1}100%{transform:scale(1)}}
      .swal2-backdrop-show{backdrop-filter:blur(3px);}
    </style></head><body class='rc-alert-page'>
    <script>
      Swal.fire({title:$title,text:$message,icon:$icon,confirmButtonText:'Continue',confirmButtonColor:'#7066e0',
        background:'rgba(255,255,255,.94)',
        showClass:{popup:'rc-pop-in'},hideClass:{popup:'rc-pop-out'},
        customClass:{popup:'rc-swal-popup'}
      }).then(()=>{window.location.href=$redirect;});
    </script></body></html>";
    exit;
}

if (!$conn) {
    showAlert('Connection Error', 'Could not connect to the database.', 'error', '../register.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$uname = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($uname === '' || $email === '' || $password === '' || $confirm === '') {
    showAlert('Missing Details', 'Please fill in all required fields.', 'warning', '../register.php');
}
if ($password !== $confirm) {
    showAlert('Password Mismatch', 'Password and confirm password do not match.', 'error', '../register.php');
}

// MD5 is retained here to match the existing users table/login code in this project.
$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO users (U_Name, Email, Password) VALUES (?, ?, ?)');
mysqli_stmt_bind_param($stmt, 'sss', $uname, $email, $hashed);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    showAlert('Registration Successful!', 'Your ResumeCraft account has been created.', 'success', '../login.php');
}
showAlert('Registration Failed', 'This email may already be registered. Please try another email.', 'error', '../register.php');
