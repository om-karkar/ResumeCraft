<?php
// ResumeCraft Registration Page - UI only
?>
<!DOCTYPE html>
<html lang="en">
    
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | ResumeCraft</title>
    <link rel="stylesheet" href="css/auth.css?v=<?= @filemtime(__DIR__.'/css/auth.css') ?>">
    <link rel="stylesheet" href="css/auth-mobile.css?v=<?= @filemtime(__DIR__.'/css/auth-mobile.css') ?>">
    <link rel="icon" href="images/logo1.png">
    
</head>
<body>
    <main class="auth-page register-page">
        <header class="auth-header">

    <!-- LEFT GLASS SECTION -->
    <a href="index.html"
       class="brand glass-part">

        <img src="images/logo1.png" alt="ResumeCraft Logo">

        <span>
            Resume<span class="brand-purple">Craft</span>
        </span>

    </a>

    <!-- RIGHT GLASS SECTION -->
    <div class="header-switch glass-part">

    <span>Already have an account?</span>

    <a href="login.php">Login</a>

</div>
</header>

        <section class="auth-card register-card">
            <div class="card-heading">
                <span class="eyebrow">GET STARTED FOR FREE</span>
                <h1>Create your account</h1>
                <p>Join ResumeCraft and build a resume that stands out.</p>
            </div>

            <form action="actions/register.action.php" method="post" class="auth-form" id="registerForm">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Choose a username" autocomplete="username" required>

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" autocomplete="email" required>

                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" placeholder="Create a password" autocomplete="new-password" minlength="8" required>
                    <button class="toggle-password" type="button" data-target="password" aria-label="Show password">Show</button>
                </div>

                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Enter password again" autocomplete="new-password" minlength="8" required>
                    <button class="toggle-password" type="button" data-target="confirm_password" aria-label="Show password">Show</button>
                </div>
                <p class="form-error" id="passwordError" aria-live="polite"></p>

                <label class="check-label terms-label">
                    <input type="checkbox" name="terms" id="terms" required>
                    <span>I agree to the <a href="terms.php">Terms &amp; Conditions</a> and <a href="privacy.php">Privacy Policy</a>.</span>
                </label>

                <button type="submit" class="primary-btn">Create Account <span>→</span></button>
            </form>

            <div class="separator"><span>OR SIGN UP WITH</span></div>
            <button type="button" class="google-btn">
                <span class="google-g">G</span> Sign up with Google
            </button>

            <p class="switch-auth">Already have an account? <a href="login.php">Login</a></p>
        </section>

        <p class="page-note">Your next opportunity starts with a great resume.</p>
    </main>
    <link rel="stylesheet" href="css/alerts.css">
    <script src="js/vendor/sweetalert2.all.min.js"></script>
    <script src="js/alerts.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
