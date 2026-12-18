<?php
require_once __DIR__ . '/config.php'; require_login();
$from=$_GET['from'] ?? date('Y-m-01'); $to=$_GET['to'] ?? date('Y-m-d');
$q=trim($_GET['q'] ?? '');
$sql='SELECT a.id,a.student_id,s.full_name,s.department,a.status,a.scanned_at,ad.username FROM attendance a JOIN students s ON s.student_id=a.student_id LEFT JOIN admins ad ON ad.id=a.scanned_by WHERE DATE(a.scanned_at) BETWEEN ? AND ?';
$params=[$from,$to];
if ($q!=='') { $sql.=' AND (a.student_id LIKE ? OR s.full_name LIKE ?)'; $params[]='%'.$q.'%'; $params[]='%'.$q.'%'; }
$sql.=' ORDER BY a.scanned_at DESC,a.id DESC';
$stmt=db()->prepare($sql); $stmt->execute($params); $records=$stmt->fetchAll();
$pageTitle='Attendance Logs'; require 'partials_header.php';
?>
<section class="panel"><div class="panel-heading"><div><h2>Attendance records</h2><p class="muted">Filter, review and export student attendance.</p></div><a class="btn success" href="export.php?from=<?=h($from)?>&amp;to=<?=h($to)?>&amp;q=<?=urlencode($q)?>">↓ Export Excel CSV</a></div>
<form method="get" class="filter-form"><div><label>From date</label><input type="date" name="from" value="<?=h($from)?>"></div><div><label>To date</label><input type="date" name="to" value="<?=h($to)?>"></div><div><label>Student search</label><input name="q" value="<?=h($q)?>" placeholder="Name or ID"></div><button class="btn secondary" type="submit">Apply filters</button><a class="btn ghost" href="attendance.php">Reset</a></form>
<div class="results-note"><?=count($records)?> record(s) found.</div>
<div class="table-wrap"><table><thead><tr><th>#</th><th>Student</th><th>Student ID</th><th>Department</th><th>Status</th><th>Date &amp; time</th><th>Recorded by</th></tr></thead><tbody>
<?php if (!$records): ?><tr><td colspan="7" class="empty">No attendance records match these filters.</td></tr><?php endif; ?>
<?php foreach($records as $r): ?><tr><td><?=h((string)$r['id'])?></td><td><strong><?=h($r['full_name'])?></strong></td><td><?=h($r['student_id'])?></td><td><?=h($r['department'])?></td><td><span class="status <?=strtolower($r['status'])?>"><?=h($r['status'])?></span></td><td><?=h($r['scanned_at'])?></td><td><?=h($r['username'] ?? '—')?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require 'partials_footer.php'; ?>
