<?php
require_once __DIR__ . '/config.php'; require_login();
$today = db()->query("SELECT COUNT(*) FROM attendance WHERE DATE(scanned_at)=CURDATE()")->fetchColumn();
$entries = db()->query("SELECT COUNT(*) FROM attendance WHERE DATE(scanned_at)=CURDATE() AND status='ENTRY'")->fetchColumn();
$exits = db()->query("SELECT COUNT(*) FROM attendance WHERE DATE(scanned_at)=CURDATE() AND status='EXIT'")->fetchColumn();
$students = db()->query("SELECT COUNT(*) FROM students")->fetchColumn();
$recent = db()->query("SELECT a.student_id,s.full_name,s.department,a.status,a.scanned_at FROM attendance a JOIN students s ON s.student_id=a.student_id ORDER BY a.scanned_at DESC LIMIT 8")->fetchAll();
$pageTitle='Dashboard'; require 'partials_header.php';
?>
<section class="welcome-panel"><div><div class="eyebrow light">CAMPUS ACCESS OVERVIEW</div><h2>Student Entry &amp; Exit Attendance System</h2><p>Scan QR codes, record attendance securely and export reports.</p><a class="btn white" href="scanner.php">Open QR scanner →</a></div><div class="welcome-art">▦</div></section>
<div class="stats-grid">
<div class="stat-card"><span>Total Students</span><strong><?=h((string)$students)?></strong><small>Registered students</small></div>
<div class="stat-card"><span>Today's Scans</span><strong><?=h((string)$today)?></strong><small>Entry and exit events</small></div>
<div class="stat-card"><span>Today's Entries</span><strong><?=h((string)$entries)?></strong><small>Recorded arrivals</small></div>
<div class="stat-card"><span>Today's Exits</span><strong><?=h((string)$exits)?></strong><small>Recorded departures</small></div>
</div>
<section class="panel"><div class="panel-heading"><div><h2>Recent attendance activity</h2><p class="muted">Latest student scans</p></div><a class="text-link" href="attendance.php">View all →</a></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Student ID</th><th>Department</th><th>Status</th><th>Date &amp; time</th></tr></thead><tbody>
<?php if (!$recent): ?><tr><td colspan="5" class="empty">No attendance records yet. Start by scanning a student QR code.</td></tr><?php endif; ?>
<?php foreach($recent as $r): ?><tr><td><strong><?=h($r['full_name'])?></strong></td><td><?=h($r['student_id'])?></td><td><?=h($r['department'])?></td><td><span class="status <?=strtolower($r['status'])?>"><?=h($r['status'])?></span></td><td><?=h($r['scanned_at'])?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require 'partials_footer.php'; ?>
