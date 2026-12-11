<?php
session_start();
if (empty($_SESSION['email'])) { header('Location: login.php'); exit; }
$conn = mysqli_connect('localhost','root','','resumecraft');
if (!$conn) { die('Database connection failed.'); }
$email = $_SESSION['email'];
$stmt = mysqli_prepare($conn, 'SELECT U_Name, Email, COALESCE(Profile_Photo, "") AS Profile_Photo FROM users WHERE Email=? LIMIT 1');
if (!$stmt) { die('Please run the database setup SQL first.'); }
mysqli_stmt_bind_param($stmt,'s',$email); mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$user) { session_destroy(); header('Location: login.php'); exit; }
$_SESSION['username'] = $user['U_Name'];
$USERPHOTO = $user['Profile_Photo'] ?? ''; $photo = (!empty($USERPHOTO) && is_file(__DIR__.'/'.$USERPHOTO)) ? $USERPHOTO : 'images/default.png';
$stmt = mysqli_prepare($conn, 'SELECT id, title, data, updated_at FROM resumes WHERE user_email=? ORDER BY updated_at DESC');
mysqli_stmt_bind_param($stmt,'s',$email); mysqli_stmt_execute($stmt);
$resumes = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My Dashboard | ResumeCraft</title><link rel="icon" href="images/logo1.png"><link rel="stylesheet" href="css/dashboard.css"><link rel="stylesheet" href="css/alerts.css"><link rel="stylesheet" href="css/resume-modal.css"></head><body>
<header class="topbar"><a class="brand" href="dashboard.php"><img src="images/logo.png" alt="ResumeCraft"><span>Resume<span>Craft</span></span></a><div class="top-actions"><a class="profile-link" href="profile.php"><img src="<?= htmlspecialchars($photo) ?>" alt="Profile" onerror="this.onerror=null;this.src='images/default.png'"><span>Profile</span></a><a class="logout" href="logout.php">Logout</a></div></header>
<main class="dashboard-wrap"><section class="welcome"><div><span class="eyebrow">PERSONAL WORKSPACE</span><h1>Welcome back, <?= htmlspecialchars($user['U_Name']) ?>!</h1><p>Manage all your resumes in one place.</p></div><a class="primary-btn" href="resume-edit.php">＋ Create New Resume</a></section>
<section class="stats"><div class="stat-card"><span>Total Resumes</span><strong><?= mysqli_num_rows($resumes) ?></strong></div><div class="stat-card"><span>Account</span><strong>Active</strong></div></section>
<section class="resume-section"><div class="section-heading"><div><h2>My Resumes</h2><p>Your saved professional profiles</p></div></div>
<div class="resume-grid">
<?php $RES = []; if (mysqli_num_rows($resumes) === 0): ?>
<div class="empty-state"><div class="empty-icon">▤</div><h3>No resumes yet</h3><p>Create your first resume and it will appear here.</p><a class="primary-btn" href="resume-edit.php">Create Your First Resume</a></div>
<?php else: while($r = mysqli_fetch_assoc($resumes)): ?>
<?php $RES[(int)$r['id']] = json_decode($r['data'], true) ?: []; ?>
<article class="resume-card" data-id="<?= (int)$r['id'] ?>"><div class="resume-preview" data-open="<?= (int)$r['id'] ?>" title="Click to view full resume"><div class="paper"><i></i><b></b><span></span><span></span><span></span><span></span><em></em></div><span class="view-tag">👁 View full resume</span></div><div class="resume-info"><h3><?= htmlspecialchars($r['title']) ?></h3><p>Last updated: <?= date('d M Y', strtotime($r['updated_at'])) ?></p><div class="card-actions"><a href="resume-edit.php?id=<?= (int)$r['id'] ?>">Edit</a><a href="resume-edit.php?id=<?= (int)$r['id'] ?>&step=8">Download PDF</a><form action="actions/resume-delete.action.php" method="post" class="delete-form"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button type="submit">Delete</button></form></div></div></article>
<?php endwhile; endif; ?>
</div></section></main><footer class="site-footer"><p>© <?= date("Y") ?> <strong>ResumeCraft</strong>. All rights reserved.</p><span>Build your future, one resume at a time.</span></footer>
<div class="rv-modal" id="rvModal" hidden><div class="rv-box"><div class="rv-bar"><b id="rvTitle">Resume</b><div><button class="rv-dl" id="rvDl">⬇ Download PDF</button><a class="rv-edit" id="rvEdit" href="#">Edit</a><button class="rv-close" id="rvClose" aria-label="Close">✕</button></div></div><div class="rv-pages" id="rvPages"></div></div></div>
<script>window.RC_RESUMES = <?= json_encode((object)$RES, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;</script>
<script src="js/vendor/sweetalert2.all.min.js"></script><script src="js/alerts.js"></script>
<script src="js/vendor/pdfmake.min.js"></script><script src="js/vendor/resume-fonts.js"></script><script src="js/vendor/pdf.min.js"></script><script src="js/resume-pdf.js"></script><script src="js/resume-view.js"></script>
<script>document.querySelectorAll('.delete-form').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();rcConfirm('Delete this resume?','This resume will be deleted permanently.','Yes, delete',{icon:'warning',confirmButtonColor:'#d4485b'}).then(ok=>{if(ok)f.submit();});}));</script>
</body></html>
