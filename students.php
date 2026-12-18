<?php
require_once __DIR__ . '/config.php'; require_login();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $sid = strtoupper(trim($_POST['student_id'] ?? ''));
        $name = trim($_POST['full_name'] ?? '');
        $dept = trim($_POST['department'] ?? '');
        $class = trim($_POST['class_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($sid==='' || $name==='' || $dept==='') {
            flash('error','Student ID, name and department are required.');
        } else {
            try {
                $stmt=db()->prepare('INSERT INTO students (student_id,full_name,department,class_name,email) VALUES (?,?,?,?,?)');
                $stmt->execute([$sid,$name,$dept,$class ?: null,$email ?: null]);
                flash('success','Student added successfully. Their QR code is available in the student list.');
            } catch (PDOException $e) {
                flash('error', $e->getCode()==='23000' ? 'That Student ID already exists.' : 'Could not add student.');
            }
        }
    } elseif ($action === 'delete') {
        $sid = trim($_POST['student_id'] ?? '');
        try {
            $stmt=db()->prepare('DELETE FROM students WHERE student_id=?');
            $stmt->execute([$sid]);
            flash('success','Student deleted.');
        } catch (PDOException $e) {
            flash('error','This student has attendance history and cannot be deleted. Keep the record for audit purposes.');
        }
    }
    header('Location: students.php'); exit;
}
$q=trim($_GET['q'] ?? '');
$sql='SELECT * FROM students'; $params=[];
if ($q!=='') { $sql.=' WHERE student_id LIKE ? OR full_name LIKE ? OR department LIKE ?'; $like='%'.$q.'%'; $params=[$like,$like,$like]; }
$sql.=' ORDER BY full_name';
$stmt=db()->prepare($sql); $stmt->execute($params); $students=$stmt->fetchAll();
$pageTitle='Students'; require 'partials_header.php';
?>
<div class="two-column">
<section class="panel"><div class="panel-heading"><div><h2>Add a student</h2><p class="muted">Create a student profile and QR identity.</p></div></div>
<form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="add">
<div><label>Student ID *</label><input name="student_id" placeholder="STU004" required maxlength="40"></div>
<div><label>Full name *</label><input name="full_name" placeholder="Student name" required maxlength="120"></div>
<div><label>Department *</label><input name="department" placeholder="CSE" required maxlength="80"></div>
<div><label>Class / Year</label><input name="class_name" placeholder="BCA 1st Year" maxlength="80"></div>
<div class="span-2"><label>Email</label><input type="email" name="email" placeholder="student@example.com" maxlength="120"></div>
<div class="span-2"><button class="btn primary" type="submit">+ Add student</button></div></form></section>
<section class="panel info-panel"><div class="info-icon">▦</div><h2>Student QR codes</h2><p>Each QR code contains the student's unique ID. Print or save the code and let the student present it at the entry/exit scanner.</p><p class="small muted">QR images are generated in the browser. The student record remains stored in MySQL.</p></section>
</div>
<section class="panel"><div class="panel-heading"><div><h2>Student directory</h2><p class="muted"><?=count($students)?> student(s) shown</p></div><form class="search-form" method="get"><input name="q" value="<?=h($q)?>" placeholder="Search students..."><button class="btn secondary">Search</button></form></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Student ID</th><th>Department / Class</th><th>QR Code</th><th>Action</th></tr></thead><tbody>
<?php if (!$students): ?><tr><td colspan="5" class="empty">No students found.</td></tr><?php endif; ?>
<?php foreach($students as $s): ?><tr><td><strong><?=h($s['full_name'])?></strong><div class="muted small"><?=h($s['email'] ?? '')?></div></td><td><?=h($s['student_id'])?></td><td><?=h($s['department'])?><div class="muted small"><?=h($s['class_name'] ?? '')?></div></td>
<td><div class="qr-cell"><div class="student-qr" data-student="<?=h($s['student_id'])?>"></div><button type="button" class="mini-btn" onclick="printQr(this)">Print</button></div></td>
<td><form method="post" onsubmit="return confirm('Delete this student? Students with attendance history cannot be deleted.');"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?=h($s['student_id'])?>"><button class="mini-btn danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.student-qr').forEach(el => new QRCode(el,{text:el.dataset.student,width:76,height:76,colorDark:'#10233f',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M}));
function printQr(button){const row=button.closest('tr');const qr=row.querySelector('.student-qr').innerHTML;const name=row.querySelector('strong').textContent;const id=row.children[1].textContent;const w=window.open('','_blank','width=420,height=500');w.document.write('<html><head><title>Student QR</title></head><body style="font-family:Arial;text-align:center;padding:30px"><h2>'+name+'</h2><p>'+id+'</p>'+qr+'<p>Student Entry & Exit Attendance</p><script>window.onload=()=>window.print()<\/script></body></html>');w.document.close();}
</script>
<?php require 'partials_footer.php'; ?>
