<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$displayName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';

// Sample appointments
$appointments = [
    ["id"=>1, "patient"=>"Mariel Quinez", "type"=>"new", "service"=>"Teeth Cleaning", "datetime"=>"2025-11-25 09:30", "status"=>"pending"],
    ["id"=>2, "patient"=>"James Gonzales", "type"=>"existing", "service"=>"Cavity Filling", "datetime"=>"2025-11-26 11:00", "status"=>"pending"],
    ["id"=>3, "patient"=>"Paul Parohinog", "type"=>"active", "service"=>"Braces Adjustment", "datetime"=>"2025-11-28 14:00", "status"=>"pending"],
    ["id"=>4, "patient"=>"Francine Murro", "type"=>"follow-up", "service"=>"Post-extraction Check", "datetime"=>"2025-11-29 10:00", "status"=>"pending"],
];

// Persistent lookup data
$appointments = records_all('appointments');
$patients = array_column(records_all('patients'), 'name');

// Sample services
$services = array_column(array_filter(records_all('services'), fn($s)=>empty($s['archived'])), 'name');

$appointments_json = json_encode($appointments);
$patients_json = json_encode($patients);
$services_json = json_encode($services);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Appointments | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="elista-logo.png">
<link rel="stylesheet" href="appointments-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* Dim the row when DONE is clicked */
.done {
    opacity: 0.5;
    transition: opacity 0.3s ease;
}

/* Gray DONE button when disabled */
.done-btn:disabled {
    background-color: #999;
    cursor: not-allowed;
}

/* Time buttons */
.time-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 4px;
}

.time-buttons .filter-btn {
    padding: 6px 10px;
    font-size: 14px;
}

.time-buttons .filter-btn.active {
    background-color: #4CAF50;
    color: #fff;
}
</style>
</head>
<body>

<div class="sidebar">
    <img src="user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li class="active"><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>
    <div class="bottom-icons">
        <form action="logout.php" method="post">
            <button class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1>Appointments</h1>
        <p><i class="fas fa-calendar-check"></i> View and manage clinic appointments</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button class="filter-btn" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Appointment</button>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search patient name...">
                <select id="statusFilter" class="filter-select">
                    <option value="">Filter by Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="done">Done</option>
                </select>
            </div>
        </div>

        <div class="table-container">
            <table id="appointmentsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Service</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Appointment Modal -->
<div id="addModal" class="modal">
    <div class="modal-container">
        <div class="modal-header">
            <h3>Add Appointment</h3>
            <span class="close" onclick="closeAddModal()">&times;</span>
        </div>
        <form id="addAppointmentForm" class="modal-body">
            <label>Patient Name</label>
            <input type="text" id="patientInput" placeholder="Start typing patient name..." autocomplete="off">
            <div id="patientSuggestions" class="suggestions"></div>
            
            <label>Service</label>
            <select id="serviceSelect">
                <option value="">Select Service</option>
            </select>
            
            <label>Date</label>
            <input type="date" id="dateInput" required>
            
            <label>Time</label>
            <div id="timeOptions" class="time-buttons"></div>
            
            <div class="modal-actions">
                <button type="button" class="filter-btn" onclick="closeAddModal()">Cancel</button>
                <button type="submit" class="filter-btn active"><i class="fas fa-save"></i> Add</button>
            </div>
        </form>
    </div>
</div>


<script>
let appointments = <?php echo $appointments_json; ?>;
let patients = <?php echo $patients_json; ?>;
let services = <?php echo $services_json; ?>;
async function apiCall(action, data={}) { const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({entity:'appointments',action,...data})}); const j=await r.json(); if(!r.ok||j.error) throw new Error(j.error||'Save failed'); return j; }

// Fill services dropdown
const serviceSelect = document.getElementById('serviceSelect');
services.forEach(s=>{
    const opt = document.createElement('option'); opt.value=s; opt.textContent=s;
    serviceSelect.appendChild(opt);
});

// Escape HTML
function escapeHtml(unsafe){if(!unsafe)return '';return String(unsafe).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;");}

// Format date & time
function formatDateTime(dtString){
    if(!dtString)return '';
    const dt=new Date(dtString);
    const dateOpts={year:'numeric',month:'long',day:'numeric'};
    const timeOpts={hour:'numeric',minute:'2-digit',hour12:true};
    return `<span class="appt-date">${dt.toLocaleDateString(undefined,dateOpts)}</span><br><span class="appt-time">${dt.toLocaleTimeString(undefined,timeOpts).toLowerCase()}</span>`;
}

// Type label
function typeLabel(type){switch(type){case'new':return'NEW';case'existing':return'EXISTING';case'active':return'ACTIVE';case'follow-up':return'FOLLOW-UP';default:return type.toUpperCase();}}

// Filter appointments
function filteredAppointments(){
    const q=document.getElementById('searchInput').value.trim().toLowerCase();
    const status=document.getElementById('statusFilter').value;
    return appointments.filter(a=>a.patient.toLowerCase().includes(q)&&(status? a.status===status:true));
}

// Actions
async function updateAppointment(id,status){const a=appointments.find(a=>a.id===id);if(!a||a.status==='done')return;try{await apiCall('status',{id,status});a.status=status;if(status==='done'&&a.type==='new')a.type='existing';renderTable();}catch(e){alert(e.message);}}
function approveAppointment(id){updateAppointment(id,'approved');}
function cancelAppointment(id){updateAppointment(id,'cancelled');}
async function archiveAppointment(id){try{await apiCall('archive',{id});appointments=appointments.filter(a=>a.id!==id);renderTable();}catch(e){alert(e.message);}}
async function markDone(id){
    const a = appointments.find(a => a.id === id);
    if(!a || a.status==='done') return;
    try { await apiCall('status',{id,status:'done'}); } catch(e) { alert(e.message); return; }
    a.status = 'done';
    if(a.type==='new') a.type='existing';
    renderTable();
}

// Render table
function renderTable(){
    const list=filteredAppointments();
    const tbody=document.querySelector('#appointmentsTable tbody');
    tbody.innerHTML='';
    if(list.length===0){tbody.innerHTML='<tr><td colspan="8" style="text-align:center;color:#666;padding:12px">No appointments found.</td></tr>';return;}
    list.forEach(a=>{
        const disabledActions=a.status==='done'?'disabled class="disabled-action"':'';
        const doneClass=a.status==='done'?'done':'';
        const doneButtonDisabled=a.status==='done'?'disabled':'';
        tbody.innerHTML+=`
            <tr class="${doneClass}">
                <td>${a.id}</td>
                <td>${escapeHtml(a.patient)}</td>
                <td><span class="status-tag ${escapeHtml(a.type)}">${typeLabel(a.type)}</span></td>
                <td>${escapeHtml(a.service)}</td>
                <td>${formatDateTime(a.datetime)}</td>
                <td><span class="status-tag ${escapeHtml(a.status)}">${a.status.toUpperCase()}</span></td>
                <td>
                    <button class="icon-btn" onclick="approveAppointment(${a.id})" ${disabledActions} title="Approve"><i class="fas fa-check"></i></button>
                    <button class="icon-btn" onclick="cancelAppointment(${a.id})" ${disabledActions} title="Cancel"><i class="fas fa-times"></i></button>
                    <button class="icon-btn" onclick="archiveAppointment(${a.id})" title="Archive"><i class="fas fa-archive"></i></button>
                </td>
                <td>
                    <button class="done-btn" onclick="markDone(${a.id})" ${doneButtonDisabled}>Done</button>
                </td>
            </tr>
        `;
    });
}

// Event listeners
document.getElementById('searchInput').addEventListener('input', renderTable);
document.getElementById('statusFilter').addEventListener('change', renderTable);
renderTable();

// Modal logic
const addModal=document.getElementById('addModal');
function openAddModal(){addModal.style.display='block';}
function closeAddModal(){addModal.style.display='none';}

// Autocomplete
const patientInput=document.getElementById('patientInput');
const patientSuggestions=document.getElementById('patientSuggestions');
patientInput.addEventListener('input',()=>{
    const val=patientInput.value.toLowerCase();
    patientSuggestions.innerHTML='';
    if(!val)return;
    patients.filter(p=>p.toLowerCase().includes(val)).forEach(p=>{
        const div=document.createElement('div');
        div.textContent=p;
        div.className='suggestion-item';
        div.onclick=()=>{patientInput.value=p;patientSuggestions.innerHTML='';};
        patientSuggestions.appendChild(div);
    });
});

// Set min date to today
const dateInput = document.getElementById('dateInput');
const today = new Date();
const yyyy = today.getFullYear();
const mm = String(today.getMonth()+1).padStart(2,'0');
const dd = String(today.getDate()).padStart(2,'0');
dateInput.setAttribute('min', `${yyyy}-${mm}-${dd}`);

// Generate time buttons
const timeOptions = document.getElementById('timeOptions');
let selectedTime = null;

function generateTimeButtons() {
    timeOptions.innerHTML = '';
    const selectedDate = new Date(dateInput.value);
    const now = new Date();

    for (let h = 8; h <= 17; h++) {
        const displayHour = h > 12 ? h - 12 : h;
        const ampm = h < 12 ? 'AM' : 'PM';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'filter-btn';
        btn.textContent = `${displayHour}:00 ${ampm}`;

        // Disable button if date is today and time already passed
        if (
            selectedDate.toDateString() === now.toDateString() &&
            h <= now.getHours()
        ) {
            btn.disabled = true;
            btn.style.opacity = '0.4';
            btn.style.cursor = 'not-allowed';
        }

        btn.onclick = () => {
            if (btn.disabled) return;
            selectedTime = btn.textContent;
            Array.from(timeOptions.children).forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        };

        timeOptions.appendChild(btn);
    }
}

// Regenerate buttons when date changes
dateInput.addEventListener('change', () => {
    selectedTime = null;
    generateTimeButtons();
});


// Add appointment
document.getElementById('addAppointmentForm').addEventListener('submit',async e=>{
    e.preventDefault();
    const patient = patientInput.value.trim();
    const service = serviceSelect.value;
    const date = dateInput.value;
    const time = selectedTime;
    if(!patient || !service || !date || !time){alert('Fill all fields and select a time'); return;}
    
    const datetime = date + ' ' + convertTo24Hour(time);
    const type = appointments.some(a=>a.patient===patient)?'existing':'new';
    const id = appointments.length ? appointments[appointments.length-1].id+1 : 1;
    try { const saved=await apiCall('create',{patient,type,service,datetime,status:'pending'}); appointments.push({id:saved.id, patient, type, service, datetime, status:'pending'}); } catch(e){alert(e.message);return;}
    
    renderTable();
    closeAddModal();
    patientInput.value=''; patientSuggestions.innerHTML=''; serviceSelect.value=''; 
    dateInput.value=''; selectedTime=null;
    Array.from(timeOptions.children).forEach(b=>b.classList.remove('active'));
});

// Helper: convert 12-hour time to 24-hour
function convertTo24Hour(timeStr){
    const [hourMin, ampm] = timeStr.split(' ');
    let [hour, min] = hourMin.split(':').map(Number);
    if(ampm==='PM' && hour!==12) hour+=12;
    if(ampm==='AM' && hour===12) hour=0;
    return `${hour.toString().padStart(2,'0')}:${min.toString().padStart(2,'0')}:00`;
}
</script>

</body>
</html>
