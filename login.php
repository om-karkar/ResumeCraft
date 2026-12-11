<?php
session_start();

function showLoginAlert($title, $message, $icon, $redirect) {
    $title = json_encode($title);
    $message = json_encode($message);
    $icon = json_encode($icon);
    $redirect = json_encode($redirect);
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>ResumeCraft</title>
    <link rel='stylesheet' href='css/auth.css?v=20261208c'><link rel='stylesheet' href='css/auth-mobile.css?v=20261208c'>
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = mysqli_connect('localhost', 'root', '', 'resumecraft');
    if (!$conn) {
        showLoginAlert('Connection Error', 'Could not connect to the database.', 'error', 'login.php');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, 'SELECT U_Name, Email, Password FROM users WHERE Email = ? LIMIT 1');
    if (!$stmt) {
        showLoginAlert('Database Error', 'Could not prepare login query. Check your users table.', 'error', 'login.php');
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $validPassword = false;
    $storedPassword = $account['Password'] ?? '';

    if ($account) {
        // Support both secure password_hash values and old MD5 registrations.
        if (password_verify($password, $storedPassword)) {
            $validPassword = true;
        } elseif (strlen($storedPassword) === 32 && hash_equals($storedPassword, md5($password))) {
            $validPassword = true;
            // Upgrade legacy MD5 to a secure hash.
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upgrade = mysqli_prepare($conn, 'UPDATE users SET Password = ? WHERE Email = ?');
            if ($upgrade) {
                mysqli_stmt_bind_param($upgrade, 'ss', $newHash, $account['Email']);
                mysqli_stmt_execute($upgrade);
                mysqli_stmt_close($upgrade);
            }
        }
    }

    if ($validPassword) {
        session_regenerate_id(true);
        $_SESSION['username'] = $account['U_Name'];
        $_SESSION['email'] = $account['Email'];
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        showLoginAlert('Login Successful!', 'Welcome back to ResumeCraft.', 'success', 'dashboard.php');
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    showLoginAlert('Login Failed', 'Invalid email or password. Please try again.', 'error', 'login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ResumeCraft</title>
    <link rel="stylesheet" href="css/auth.css?v=<?= @filemtime(__DIR__.'/css/auth.css') ?>">
    <link rel="stylesheet" href="css/auth-mobile.css?v=<?= @filemtime(__DIR__.'/css/auth-mobile.css') ?>">
    <link rel="icon" href="images/logo1.png">
</head>
<body>
    <main class="auth-page">
        <header class="auth-header">
            <a href="index.html" class="brand glass-part">
                <img src="images/logo1.png" alt="ResumeCraft Logo">
                <span>Resume<span class="brand-purple">Craft</span></span>
            </a>
            <div class="header-switch glass-part">
                <span>Don't have an account?</span>
                <a href="register.php">Register</a>
            </div>
        </header>

        <section class="auth-card">
            <div class="card-heading">
                <span class="eyebrow">WELCOME BACK</span>
                <h1>Login to your account</h1>
                <p>Continue building your professional journey.</p>
            </div>
            <form action="" method="post" class="auth-form">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" autocomplete="email" required>
                <div class="label-row">
                    <label for="password">Password</label>
                    <a href="forgot-password.php">Forgot password?</a>
                </div>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                    <button class="toggle-password" type="button" data-target="password" aria-label="Show password">Show</button>
                </div>
                <div class="form-options">
                    <label class="check-label"><input type="checkbox" name="remember"><span>Remember me</span></label>
                </div>
                <button type="submit" class="primary-btn">Login to Account <span>→</span></button>
            </form>
            <div class="separator"><span>OR CONTINUE WITH</span></div>
            <button type="button" class="google-btn"><span class="google-g">G</span> Continue with Google</button>
            <p class="switch-auth">Don't have an account? <a href="register.php">Create an account</a></p>
        </section>
        <p class="page-note">Create a resume that opens doors to new opportunities.</p>
    </main>
    <script src="js/auth.js"></script>
</body>
</html>
