<?php
session_start();
if (empty($_SESSION['email'])) { header('Location: login.php'); exit; }
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect('localhost', 'root', '', 'resumecraft');
if (!$conn) die('Database connection failed.');
$resume = ['id' => 0, 'title' => 'My Resume', 'data' => '{}'];
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s = mysqli_prepare($conn, 'SELECT id,title,data FROM resumes WHERE id=? AND user_email=? LIMIT 1');
    mysqli_stmt_bind_param($s, 'is', $id, $_SESSION['email']);
    mysqli_stmt_execute($s);
    $found = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    if (!$found) { http_response_code(404); die('Resume not found.'); }
    $resume = $found;
}
$d = json_decode($resume['data'], true) ?: [];
$s = mysqli_prepare($conn, 'SELECT U_Name, Profile_Photo FROM users WHERE Email=? LIMIT 1');
mysqli_stmt_bind_param($s, 's', $_SESSION['email']); mysqli_stmt_execute($s);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
$USERPHOTO = $user['Profile_Photo'] ?? ''; $profilePhoto = (!empty($USERPHOTO) && is_file(__DIR__.'/'.$USERPHOTO)) ? $USERPHOTO : 'images/default.png';
if (empty($d['full_name'])) $d['full_name'] = $user['U_Name'] ?? '';
if (empty($d['contact_email'])) $d['contact_email'] = $_SESSION['email'];
$startStep = isset($_GET['step']) ? max(1, min(8, (int)$_GET['step'])) : 1;
if ((int)$resume['id'] === 0) $startStep = 1;
$boot = json_encode(['id' => (int)$resume['id'], 'data' => (object)$d, 'step' => $startStep],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resume Builder | ResumeCraft</title>
<link rel="icon" href="images/logo1.png">
<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="css/resume-builder.css?v=<?= filemtime(__DIR__.'/css/resume-builder.css') ?>">
<link rel="stylesheet" href="css/alerts.css">
</head>
<body>
<header class="topbar">
 <a class="brand" href="dashboard.php"><img src="images/logo.png" alt="ResumeCraft"><span>Resume<span>Craft</span></span></a>
 <div class="top-actions"><a class="profile-link" href="profile.php"><img src="<?= htmlspecialchars($profilePhoto) ?>" alt="Profile" onerror="this.onerror=null;this.src='images/default.png'"><span>Profile</span></a><a class="logout" href="logout.php">Logout</a></div>
</header>
<main class="builder-wrap">
 <div class="builder-heading">
  <div><span class="eyebrow">RESUME BUILDER</span><h1>Create your professional resume</h1><p>Complete the steps one by one, then download your resume as a PDF.</p></div>
  <a class="back-link" href="dashboard.php">← Dashboard</a>
 </div>

 <section class="steps-card" aria-label="Resume progress">
  <div class="steps-track" id="stepsTrack">
   <?php foreach (['Personal','Summary','Education','Experience','Skills','Projects','Extras','Download'] as $i => $n): ?>
    <button type="button" class="step" data-step="<?= $i + 1 ?>"><span class="step-number"><?= $i + 1 ?></span><span class="step-name"><?= $n ?></span></button>
   <?php endforeach; ?>
  </div>
  <div class="progress-meta"><span id="progLabel">Step 1 of 8</span><strong id="progPct">0% complete</strong></div>
  <div class="progress-bar"><span id="progBar"></span></div>
 </section>

 <div class="builder-layout">
  <section class="form-card" id="formCard">

   <!-- STEP 1 -->
   <div class="panel" data-panel="1">
    <div class="form-title"><span class="step-kicker">STEP 01</span><h2>Personal information</h2><p>Enter the contact details you want employers to see.</p></div>
    <div class="form-grid">
     <label class="field full"><span>Full name <b>*</b></span><input id="full_name" maxlength="100" placeholder="e.g. Ashish Pratap Singh" autocomplete="name"></label>
     <label class="field"><span>Phone number <b>*</b></span><input id="phone" type="tel" maxlength="25" placeholder="+91 98765 43210"></label>
     <label class="field"><span>Email address <b>*</b></span><input id="contact_email" type="email" maxlength="150" placeholder="you@example.com"></label>
     <label class="field"><span>LinkedIn URL</span><input id="linkedin" maxlength="250" placeholder="https://linkedin.com/in/username"></label>
     <label class="field"><span>GitHub URL</span><input id="github" maxlength="250" placeholder="https://github.com/username"></label>
     <div class="field full photo-field"><span>Passport-size photo <small>(Optional – shown at the top-right of the resume)</small></span>
      <div class="photo-box">
       <div class="photo-thumb" id="photoThumb"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg><img id="photoImg" alt="Photo preview" hidden></div>
       <div class="photo-actions">
        <input type="file" id="resume_photo" accept="image/png,image/jpeg,image/webp" hidden>
        <label for="resume_photo" class="upload-btn" id="uploadBtn">⬆ Choose photo</label>
        <button type="button" class="link-btn" id="removePhoto" hidden>✕ Remove photo</button>
        <span class="photo-name" id="photoName">No photo selected</span>
        <small>JPG, PNG or WEBP · Max 3 MB</small>
       </div>
      </div></div>
    </div>
   </div>

   <!-- STEP 2 -->
   <div class="panel" data-panel="2" hidden>
    <div class="form-title"><span class="step-kicker">STEP 02</span><h2>Professional summary</h2><p>Optional. Two or three lines about you. Leave it empty to skip this section.</p></div>
    <label class="field full"><span>Summary <small id="sumCount">0 / 1200</small></span><textarea id="summary" rows="6" maxlength="1200" placeholder="Software engineer with 5 years of experience building scalable backend systems..."></textarea></label>
   </div>

   <!-- STEP 3 -->
   <div class="panel" data-panel="3" hidden>
    <div class="form-title"><span class="step-kicker">STEP 03</span><h2>Education</h2><p>Add your degrees, latest first.</p></div>
    <div class="entries" id="list-education"></div>
    <button type="button" class="add-btn" data-add="education">＋ Add education</button>
   </div>

   <!-- STEP 4 -->
   <div class="panel" data-panel="4" hidden>
    <div class="form-title"><span class="step-kicker">STEP 04</span><h2>Work experience</h2><p>Latest job first. Write one achievement per line – each line becomes a bullet point.</p></div>
    <div class="entries" id="list-experience"></div>
    <button type="button" class="add-btn" data-add="experience">＋ Add experience</button>
   </div>

   <!-- STEP 5 -->
   <div class="panel" data-panel="5" hidden>
    <div class="form-title"><span class="step-kicker">STEP 05</span><h2>Skills</h2><p>Group your skills, e.g. “Languages” and “Technologies &amp; Tools”.</p></div>
    <div class="entries" id="list-skills"></div>
    <button type="button" class="add-btn" data-add="skills">＋ Add skill group</button>
   </div>

   <!-- STEP 6 -->
   <div class="panel" data-panel="6" hidden>
    <div class="form-title"><span class="step-kicker">STEP 06</span><h2>Projects</h2><p>Add your best projects. They appear as “Project Work”.</p></div>
    <div class="entries" id="list-projects"></div>
    <button type="button" class="add-btn" data-add="projects">＋ Add project</button>
   </div>

   <!-- STEP 7 -->
   <div class="panel" data-panel="7" hidden>
    <div class="form-title"><span class="step-kicker">STEP 07</span><h2>Awards and certificates</h2><p>Optional. One item per line. Tip: write <b>Title: details</b> and the title is shown in bold.</p></div>
    <label class="field full"><span>Awards &amp; certificates</span><textarea id="awards" rows="7" maxlength="2500" placeholder="Mentor at Scaler Academy: Helping students get better at problem solving&#10;Data Engineering Nanodegree on Udacity"></textarea></label>
   </div>

   <!-- STEP 8 -->
   <div class="panel" data-panel="8" hidden>
    <div class="form-title"><span class="step-kicker">STEP 08</span><h2>Your resume is ready!</h2><p>Check the preview, then download it as a PDF.</p></div>
    <div class="ready-box">
     <div class="ready-icon">✓</div>
     <p>The PDF contains only the details you entered – no extra text, page numbers or branding.</p>
     <button type="button" class="primary-btn big" id="downloadBtn">⬇ Download Resume PDF</button>
     <a class="secondary-btn" href="dashboard.php">Go to Dashboard</a>
    </div>
   </div>

   <div class="form-actions" id="navActions">
    <button type="button" class="secondary-btn" id="backBtn">← Back</button>
    <button type="button" class="primary-btn" id="nextBtn">Save &amp; Continue →</button>
   </div>
  </section>

  <aside class="preview-panel">
   <div class="preview-heading"><div><span class="step-kicker">LIVE PREVIEW</span><h2>A4 resume layout</h2></div><span class="a4-tag" id="pageTag">A4</span></div>
   <div class="pv-pages" id="pvPages"><div class="pv-loading">Preparing preview…</div></div>
   <p class="preview-note">The preview updates as you type and is exactly what the PDF will look like.</p>
  </aside>
 </div>
</main>
<footer class="site-footer"><p>© <?= date('Y') ?> <strong>ResumeCraft</strong>. All rights reserved.</p><span>Build your future, one resume at a time.</span></footer>

<script>window.RC_BOOT = <?= $boot ?>;</script>
<script src="js/vendor/sweetalert2.all.min.js"></script>
<script src="js/alerts.js"></script>
<script src="js/vendor/pdfmake.min.js"></script>
<script src="js/vendor/resume-fonts.js"></script>
<script src="js/vendor/pdf.min.js"></script>
<script src="js/resume-pdf.js"></script>
<script src="js/resume-builder.js?v=<?= filemtime(__DIR__.'/js/resume-builder.js') ?>"></script>
</body></html>
