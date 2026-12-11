<?php
/* Saves the whole resume (all steps) as JSON. Always answers with JSON so the wizard can show pop alerts. */
session_start();
header('Content-Type: application/json; charset=utf-8');

function out($ok, $msg = '', $extra = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
if (empty($_SESSION['email'])) out(false, 'Your session has expired. Please login again.', ['login' => true], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request.', [], 405);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect('localhost', 'root', '', 'resumecraft');
if (!$conn) out(false, 'Could not connect to the database.', [], 500);
$userEmail = $_SESSION['email'];

function t($v, $max = 200) { return mb_substr(trim((string)($v ?? '')), 0, $max); }
function url_ok($u) {
    if ($u === '') return '';
    if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : false;
}
function rows($arr, $fields, $limit = 15) {
    $res = [];
    if (!is_array($arr)) return $res;
    foreach (array_slice($arr, 0, $limit) as $row) {
        if (!is_array($row)) continue;
        $r = []; $any = false;
        foreach ($fields as $f => $max) { $r[$f] = t($row[$f] ?? '', $max); if ($r[$f] !== '') $any = true; }
        if ($any) $res[] = $r;
    }
    return $res;
}

$id = (int)($_POST['id'] ?? 0);
$in = json_decode($_POST['payload'] ?? '', true);
if (!is_array($in)) out(false, 'Invalid resume data.', [], 400);

$name = t($in['full_name'] ?? '', 100);
$phone = t($in['phone'] ?? '', 25);
$email = t($in['contact_email'] ?? '', 150);
if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    out(false, 'Please enter your name, a valid email and phone number.', ['step' => 1], 422);
}
$linkedin = url_ok(t($in['linkedin'] ?? '', 250));
$github = url_ok(t($in['github'] ?? '', 250));
if ($linkedin === false || $github === false) out(false, 'LinkedIn / GitHub link is not a valid URL.', ['step' => 1], 422);

$data = [
    'full_name' => $name, 'phone' => $phone, 'contact_email' => $email,
    'linkedin' => $linkedin, 'github' => $github,
    'summary' => t($in['summary'] ?? '', 1200),
    'education' => rows($in['education'] ?? [], ['institution' => 150, 'degree' => 150, 'start' => 30, 'end' => 30, 'grade' => 60, 'coursework' => 700]),
    'experience' => rows($in['experience'] ?? [], ['company' => 120, 'location' => 80, 'role' => 120, 'start' => 30, 'end' => 30, 'points' => 3000, 'tech' => 500]),
    'skills' => rows($in['skills'] ?? [], ['label' => 60, 'items' => 700]),
    'projects' => rows($in['projects'] ?? [], ['title' => 120, 'year' => 20, 'description' => 1200, 'tech' => 300]),
    'awards' => t($in['awards'] ?? '', 2500),
];

/* keep the stored photo of an existing resume */
$oldPhoto = '';
if ($id > 0) {
    $s = mysqli_prepare($conn, 'SELECT data FROM resumes WHERE id=? AND user_email=? LIMIT 1');
    mysqli_stmt_bind_param($s, 'is', $id, $userEmail);
    mysqli_stmt_execute($s);
    $old = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    if (!$old) out(false, 'Resume not found.', [], 404);
    $oldPhoto = (json_decode($old['data'], true)['resume_photo'] ?? '');
}
$data['resume_photo'] = $oldPhoto;
if (!empty($_POST['remove_photo'])) $data['resume_photo'] = '';

if (isset($_FILES['resume_photo']) && $_FILES['resume_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['resume_photo'];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) out(false, 'Photo upload failed. Maximum size is 3 MB.', ['step' => 1], 422);
    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) out(false, 'Please upload a JPG, PNG or WEBP image.', ['step' => 1], 422);
    $dir = __DIR__ . '/../uploads/resumes/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) out(false, 'Could not create the photo folder.', [], 500);
    $filename = 'resume_' . hash('sha256', $userEmail . microtime(true)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . $filename)) out(false, 'Could not save the uploaded photo.', [], 500);
    $data['resume_photo'] = 'uploads/resumes/' . $filename;
}

$title = $name . "'s Resume";
$json = json_encode($data, JSON_UNESCAPED_UNICODE);
if ($id > 0) {
    $s = mysqli_prepare($conn, 'UPDATE resumes SET title=?, data=? WHERE id=? AND user_email=?');
    mysqli_stmt_bind_param($s, 'ssis', $title, $json, $id, $userEmail);
    $ok = mysqli_stmt_execute($s);
    $resumeId = $id;
} else {
    $s = mysqli_prepare($conn, 'INSERT INTO resumes (user_email, title, data) VALUES (?,?,?)');
    mysqli_stmt_bind_param($s, 'sss', $userEmail, $title, $json);
    $ok = mysqli_stmt_execute($s);
    $resumeId = mysqli_insert_id($conn);
}
if (!$ok) out(false, 'Could not save the resume. Please check the database setup.', [], 500);
out(true, 'Saved', ['id' => $resumeId, 'photo' => $data['resume_photo'], 'data' => $data]);
