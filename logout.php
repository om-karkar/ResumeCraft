<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Confirm Logout | ResumeCraft</title>
<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<script>
Swal.fire({
    title: 'Are you sure?',
    text: 'Do you really want to log out of your ResumeCraft account?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, Logout',
    cancelButtonText: 'Stay Logged In',
    confirmButtonColor: '#7066e0',
    cancelButtonColor: '#8b8799',
    reverseButtons: true,
    background: 'rgba(255,255,255,.96)',
    showClass: { popup: 'rc-pop-in' }, hideClass: { popup: 'rc-pop-out' },
    customClass: { popup: 'rc-swal-popup' }
}).then((result) => {
    if (result.isConfirmed) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'logout.php';
        document.body.appendChild(form);
        form.submit();
    } else {
        window.location.href = 'dashboard.php';
    }
});
</script>
</body>
</html>
