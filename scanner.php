<?php
require_once __DIR__ . '/config.php'; require_login();
$pageTitle='QR Scanner'; require 'partials_header.php';
?>
<section class="scanner-layout">
<div class="panel scanner-panel"><div class="panel-heading"><div><h2>Scan student QR code</h2><p class="muted">Allow camera access, then hold the QR code in the frame.</p></div><span class="live-dot">● LIVE</span></div>
<div id="reader"></div>
<div class="scan-controls"><button id="startBtn" class="btn primary" type="button">Start camera</button><button id="stopBtn" class="btn secondary" type="button" disabled>Stop camera</button></div>
<div id="scanMessage" class="alert info">Camera is stopped. Press Start camera to begin.</div>
<div class="divider-line"></div>
<h3>Manual student ID entry</h3><p class="muted small">Use this if the camera is unavailable or the QR code cannot be read.</p>
<form id="manualForm" class="manual-form"><input id="manualId" placeholder="Enter Student ID (e.g. STU001)" required><button class="btn secondary" type="submit">Find student</button></form>
</div>
<div class="panel action-panel"><h2>Record attendance</h2><p class="muted">Confirm the student before recording the event.</p>
<div id="studentPreview" class="student-preview empty-preview"><div class="preview-icon">♙</div><strong>No student selected</strong><span>Scan a QR code or enter a Student ID.</span></div>
<label for="attendanceStatus">Attendance action</label><select id="attendanceStatus"><option value="ENTRY">ENTRY – Student arrives</option><option value="EXIT">EXIT – Student leaves</option></select>
<button id="recordBtn" class="btn primary full" type="button" disabled>Record attendance</button>
<div id="recordMessage" aria-live="polite"></div>
<div class="tip-box"><strong>Attendance rule</strong><p>A student must have an ENTRY before EXIT. The system prevents consecutive duplicate ENTRY or EXIT scans.</p></div>
</div></section>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const csrfToken = <?=json_encode(csrf_token())?>;
let selectedStudent = null, scanner = null, busy = false;
const scanMessage=document.getElementById('scanMessage'), preview=document.getElementById('studentPreview');
function message(el,text,type='info'){el.className='alert '+type;el.textContent=text;}
async function lookupStudent(id){
  id=(id||'').trim().toUpperCase(); if(!id)return;
  try{
    const res=await fetch('api_student.php?id='+encodeURIComponent(id),{headers:{'Accept':'application/json'}});
    const data=await res.json();
    if(!res.ok) throw new Error(data.message||'Student not found.');
    selectedStudent=data.student;
    preview.className='student-preview';
    preview.innerHTML='<div class="preview-icon">♙</div><strong></strong><span></span><span></span>';
    preview.querySelector('strong').textContent=selectedStudent.full_name;
    preview.children[2].textContent=selectedStudent.student_id+' • '+selectedStudent.department;
    preview.children[3].textContent=selectedStudent.class_name||'';
    document.getElementById('recordBtn').disabled=false;
    message(scanMessage,'Student found: '+selectedStudent.full_name,'success');
  }catch(e){selectedStudent=null;document.getElementById('recordBtn').disabled=true;preview.className='student-preview empty-preview';preview.textContent='Student not found. Check the QR code or ID.';message(scanMessage,e.message,'error');}
}
async function onScan(decodedText){
  if(busy)return; busy=true;
  await lookupStudent(decodedText);
  setTimeout(()=>busy=false,1400);
}
document.getElementById('manualForm').addEventListener('submit',e=>{e.preventDefault();lookupStudent(document.getElementById('manualId').value);});
document.getElementById('startBtn').addEventListener('click',async()=>{
  try{
    if(!scanner) scanner=new Html5Qrcode('reader');
    const cameras=await Html5Qrcode.getCameras();
    if(!cameras.length) throw new Error('No camera found on this device.');
    const cam=cameras.find(c=>/back|rear|environment/i.test(c.label))||cameras[0];
    await scanner.start(cam.id,{fps:10,qrbox:{width:240,height:240}},onScan);
    document.getElementById('startBtn').disabled=true;document.getElementById('stopBtn').disabled=false;
    message(scanMessage,'Camera started. Point it at a student QR code.','success');
  }catch(e){message(scanMessage,e.message||'Could not start camera. Check browser permissions and use HTTPS or localhost.','error');}
});
document.getElementById('stopBtn').addEventListener('click',async()=>{
  if(scanner && scanner.isScanning){await scanner.stop();}
  document.getElementById('startBtn').disabled=false;document.getElementById('stopBtn').disabled=true;
  message(scanMessage,'Camera stopped.','info');
});
document.getElementById('recordBtn').addEventListener('click',async()=>{
  if(!selectedStudent)return;
  const btn=document.getElementById('recordBtn');btn.disabled=true;
  try{
    const body=new URLSearchParams({student_id:selectedStudent.student_id,status:document.getElementById('attendanceStatus').value,csrf_token:csrfToken});
    const res=await fetch('api_attendance.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body});
    const data=await res.json(); if(!res.ok)throw new Error(data.message||'Could not save attendance.');
    document.getElementById('recordMessage').innerHTML='';
    message(document.getElementById('recordMessage'),data.message+' • '+data.scanned_at,'success');
  }catch(e){message(document.getElementById('recordMessage'),e.message,'error');}
  finally{btn.disabled=false;}
});
</script>
<?php require 'partials_footer.php'; ?>
