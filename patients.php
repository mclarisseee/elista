<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// fetch username
$displayName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';

// Sample patient list
$patients = [
    ["id"=>1,"name"=>"Mariel Quinez","type"=>"new","next_visit"=>"","contact"=>"09171234567","address"=>"123 Main St","archived"=>false,"history"=>[]],
    ["id"=>2,"name"=>"James Gonzales","type"=>"existing","next_visit"=>"","contact"=>"09179876543","address"=>"456 Elm St","archived"=>false,"history"=>["2024-12-15: Root canal"]],
    ["id"=>3,"name"=>"Paul Parohinog","type"=>"active","next_visit"=>"","contact"=>"09171231234","address"=>"789 Oak St","archived"=>false,"history"=>["2025-05-01: Braces fitted","2025-06-01: Adjustment"]],
    ["id"=>4,"name"=>"Francine Murro","type"=>"follow","next_visit"=>"","contact"=>"09175678901","address"=>"321 Pine St","archived"=>false,"history"=>["2025-04-10: Tooth extraction"]],
];

$patients = records_all('patients');
$patients_json = json_encode($patients);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Patients | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="elista-logo.png">
<link rel="stylesheet" href="dashboard-style.css">
<link rel="stylesheet" href="patients-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* Small bold procedure status */
.p-history { font-size: 0.85em; font-weight: 600; color: #333; margin-top: 4px; }

/* ===================== MODAL TIME BUTTONS ===================== */
.time-buttons { display: flex; flex-wrap: wrap; gap:6px; margin-top:6px; }
.time-buttons button { flex: 1 0 30%; padding:6px 0; font-size:13px; border:1px solid #c8d9e8; border-radius:6px; cursor:pointer; background:#f7fbff; }
.time-buttons button.active { background:#48c279; color:#fff; border-color:#48c279; }
.time-buttons button:disabled { opacity:0.5; cursor:not-allowed; }
</style>
</head>
<body>

<div class="sidebar">
    <img src="user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li class="active"><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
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
        <h1>Patients</h1>
        <p><i class="fas fa-user"></i> Manage all clinic patients & treatment status</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button id="addPatientBtn" class="filter-btn" title="Add patient"><i class="fas fa-plus"></i> Add Patient</button>
                <div class="view-toggle">
                    <button id="cardsViewBtn" class="filter-btn active" title="Cards view"><i class="fas fa-th-large"></i></button>
                    <button id="tableViewBtn" class="filter-btn" title="Table view"><i class="fas fa-table"></i></button>
                </div>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search patient name...">
                <select id="typeFilter" class="filter-select">
                    <option value="">Filter by Type</option>
                    <option value="new">New Patient</option>
                    <option value="existing">Existing</option>
                    <option value="active">Active Treatment</option>
                    <option value="follow">Follow-Up</option>
                </select>
            </div>
        </div>

        <div id="cardsView" class="patient-list"></div>

        <div id="tableView" class="table-container" style="display:none;">
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Info</th>
                        <th>Next Visit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Patient Modal -->
<div id="patientModal" class="modal" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add Patient</h3>
            <button id="closeModal" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="patientForm">
            <input type="hidden" id="patientId" value="">

            <label for="pName">Full name</label>
            <input id="pName" type="text" required>

            <label for="pContact">Contact Number</label>
            <input id="pContact" type="text" placeholder="e.g. 09171234567">

            <label for="pAddress">Address</label>
            <input id="pAddress" type="text" placeholder="e.g. 123 Main St">

            <label for="pType">Patient type</label>
            <select id="pType" required>
                <option value="">Select type</option>
                <option value="new">New Patient</option>
                <option value="existing">Existing</option>
                <option value="active">Active Treatment</option>
                <option value="follow">Follow-Up</option>
            </select>

            <label for="pNextDate">Next Visit (YYYY-MM-DD)</label>
            <input id="pNextDate" type="date">

            <div class="time-buttons" id="timeButtonsContainer"></div>
            <input type="hidden" id="pNextTime">

            <div class="modal-actions">
                <button type="button" id="cancelBtn" class="filter-btn">Cancel</button>
                <button type="submit" class="filter-btn active"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- View Details Modal -->
<div id="detailsModal" class="modal" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Patient Details</h3>
            <button id="closeDetailsModal" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <div id="detailsContent" style="padding:12px; line-height:1.5;"></div>
    </div>
</div>

<script>
let patients = <?php echo $patients_json; ?>;
async function apiCall(action,data={}){const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({entity:'patients',action,...data})});const j=await r.json();if(!r.ok||j.error)throw new Error(j.error||'Save failed');return j;}

// Ensure next_visit & archived defaults
patients = patients.map(p => ({...p, next_visit: p.next_visit || "", archived: p.archived || false}));

// DOM Elements
const cardsViewEl = document.getElementById('cardsView');
const tableViewEl = document.getElementById('tableView');
const patientsTableBody = document.querySelector('#patientsTable tbody');
const searchInput = document.getElementById('searchInput');
const typeFilter = document.getElementById('typeFilter');

const addPatientBtn = document.getElementById('addPatientBtn');
const patientModal = document.getElementById('patientModal');
const closeModal = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const patientForm = document.getElementById('patientForm');
const patientIdInput = document.getElementById('patientId');
const pName = document.getElementById('pName');
const pType = document.getElementById('pType');
const pNextDate = document.getElementById('pNextDate');
const pNextTime = document.getElementById('pNextTime');
const pContact = document.getElementById('pContact');
const pAddress = document.getElementById('pAddress');
const timeButtonsContainer = document.getElementById('timeButtonsContainer');
const cardsViewBtn = document.getElementById('cardsViewBtn');
const tableViewBtn = document.getElementById('tableViewBtn');

const detailsModal = document.getElementById('detailsModal');
const closeDetailsModal = document.getElementById('closeDetailsModal');
const detailsContent = document.getElementById('detailsContent');

// Utility
function formatDateForDisplay(d){
    if(!d) return '-';
    return d;
}
function typeLabel(type){
    switch(type){
        case 'new': return 'NEW';
        case 'existing': return 'EXISTING';
        case 'active': return 'ACTIVE';
        case 'follow': return 'FOLLOW-UP';
        default: return type;
    }
}
function escapeHtml(unsafe){
    if(!unsafe) return '';
    return String(unsafe).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")
                          .replace(/"/g,"&quot;").replace(/'/g,"&#039;");
}

// Filter
function filteredPatients(){
    const q = searchInput.value.trim().toLowerCase();
    const t = typeFilter.value;
    return patients.filter(p => !p.archived &&
        (p.name.toLowerCase().includes(q) || p.contact.toLowerCase().includes(q) || p.address.toLowerCase().includes(q)) &&
        (t ? p.type===t:true)
    );
}

// Render
function renderCards(){
    const list = filteredPatients();
    cardsViewEl.innerHTML='';
    if(list.length===0){ cardsViewEl.innerHTML='<p style="padding:12px;color:#555">No patients found.</p>'; return; }
    list.forEach(p=>{
        const hasHistory = p.history && p.history.length>0;
        if(p.type==='new' && hasHistory) p.type='existing';
        const card = document.createElement('div');
        card.className='patient-card';
        card.innerHTML=`
            <div>
                <h3 class="p-name">${escapeHtml(p.name)}</h3>
                <p class="p-next">Next Visit: <b>${p.next_visit||'-'}</b></p>
                <p class="p-history"><b>${hasHistory?'Procedures recorded':'No procedures yet'}</b></p>
            </div>
            <div class="card-actions">
                <span class="status-tag ${escapeHtml(p.type)}">${typeLabel(p.type)}</span>
                <div style="margin-top:8px" class="action-buttons">
                    <button class="filter-btn" onclick="openEdit(${p.id})" title="Edit"><i class="fas fa-edit"></i></button>
                    <button class="filter-btn" onclick="archivePatient(${p.id})" title="Archive"><i class="fas fa-archive"></i></button>
                    <button class="filter-btn" onclick="viewDetails(${p.id})" title="View Details"><i class="fas fa-eye"></i></button>
                </div>
            </div>
        `;
        cardsViewEl.appendChild(card);
    });
}

function renderTable(){
    const list = filteredPatients();
    patientsTableBody.innerHTML='';
    if(list.length===0){
        patientsTableBody.innerHTML='<tr><td colspan="6" style="text-align:center;color:#666;padding:12px">No patients found.</td></tr>';
        return;
    }
    list.forEach(p=>{
        const hasHistory = p.history && p.history.length>0;
        if(p.type==='new' && hasHistory) p.type='existing';
        patientsTableBody.innerHTML+=`
            <tr>
                <td>${p.id}</td>
                <td>${escapeHtml(p.name)}</td>
                <td><span class="status-tag ${escapeHtml(p.type)}">${typeLabel(p.type)}</span></td>
                <td><b>Contact:</b> ${escapeHtml(p.contact)}<br><b>Address:</b> ${escapeHtml(p.address)}</td>
                <td>${p.next_visit||'-'}</td>
                <td>
                    <button class="filter-btn" onclick="openEdit(${p.id})" title="Edit"><i class="fas fa-edit"></i></button>
                    <button class="filter-btn" onclick="archivePatient(${p.id})" title="Archive"><i class="fas fa-archive"></i></button>
                    <button class="filter-btn" onclick="viewDetails(${p.id})" title="View Details"><i class="fas fa-eye"></i></button>
                </td>
            </tr>
        `;
    });
}

// CRUD
function getNextId(){ return patients.length ? Math.max(...patients.map(p=>p.id))+1 : 1; }

function openAdd(){
    modalTitle.textContent='Add Patient';
    patientIdInput.value='';
    pName.value=''; pType.value=''; pContact.value=''; pAddress.value='';
    pNextDate.value=''; pNextTime.value='';
    [...timeButtonsContainer.children].forEach(b=>b.classList.remove('active'));
    showModal();
    generateTimeButtons();
}

function openEdit(id){
    const p = patients.find(x=>x.id===id);
    if(!p) return alert('Patient not found.');
    modalTitle.textContent='Edit Patient';
    patientIdInput.value=p.id;
    pName.value=p.name; pType.value=p.type; pContact.value=p.contact||''; pAddress.value=p.address||'';
    if(p.next_visit){
        const [datePart,timePart] = p.next_visit.split(' ');
        pNextDate.value=datePart; pNextTime.value=timePart||'';
    } else { pNextDate.value=''; pNextTime.value=''; }
    showModal();
    generateTimeButtons();
    [...timeButtonsContainer.children].forEach(btn=>{
        if(btn.textContent===formatHour(pNextTime.value)) btn.classList.add('active');
    });
}

async function savePatientFromForm(e){
    e.preventDefault();
    const id = patientIdInput.value ? Number(patientIdInput.value) : null;
    const name = pName.value.trim();
    const type = pType.value;
    const contact = pContact.value.trim();
    const address = pAddress.value.trim();
    const next_visit = (pNextDate.value && pNextTime.value) ? `${pNextDate.value} ${pNextTime.value}` : '';
    const history = id ? patients.find(p=>p.id===id).history||[] : [];

    const finalType = (type==='new' && history.length>0)?'existing':type;

    if(!name||!finalType) return alert('Name and type are required.');
    try { await apiCall(id?'update':'create',{id,name,type:finalType,contact,address,next_visit,history}); } catch(err){ alert(err.message); return; }
    if(id){
        const idx = patients.findIndex(p=>p.id===id); if(idx===-1) return alert('Patient not found');
        patients[idx] = {...patients[idx], name, type: finalType, contact, address, next_visit};
    } else {
        patients.unshift({id:getNextId(), name, type:finalType, contact, address, next_visit, archived:false, history:[]});
    }
    hideModal(); refreshViews();
}

async function archivePatient(id){ const p=patients.find(p=>p.id===id); if(!p) return; if(!confirm('Archive this patient?')) return; try{await apiCall('archive',{id});p.archived=true;refreshViews();}catch(e){alert(e.message);} }

function viewDetails(id){
    const p = patients.find(p=>p.id===id); if(!p) return alert('Patient not found.');
    let html=`<b>Name:</b> ${escapeHtml(p.name)}<br><b>Type:</b> ${typeLabel(p.type)}<br>`;
    html+=`<b>Contact:</b> ${escapeHtml(p.contact)}<br><b>Address:</b> ${escapeHtml(p.address)}<br>`;
    html+=`<b>Next Visit:</b> ${p.next_visit||'-'}<br><br>`;
    html+=`<b>Procedure History:</b> <span class="p-history"><b>${p.history && p.history.length>0?'Procedures recorded':'No procedures yet'}</b></span><br>`;
    if(p.history && p.history.length){ html+='<ul>'; p.history.forEach(h=>html+=`<li>${escapeHtml(h)}</li>`); html+='</ul>'; }
    detailsContent.innerHTML=html;
    detailsModal.style.display='flex';
}

// Show/hide modal
function showModal(){ patientModal.style.display='flex'; }
function hideModal(){ patientModal.style.display='none'; pNextTime.value=''; [...timeButtonsContainer.children].forEach(b=>b.classList.remove('active')); }
function hideDetails(){ detailsModal.style.display='none'; }

// View toggle
cardsViewBtn.addEventListener('click', ()=>{ cardsViewEl.style.display='flex'; tableViewEl.style.display='none'; cardsViewBtn.classList.add('active'); tableViewBtn.classList.remove('active'); });
tableViewBtn.addEventListener('click', ()=>{ cardsViewEl.style.display='none'; tableViewEl.style.display='block'; tableViewBtn.classList.add('active'); cardsViewBtn.classList.remove('active'); });

// Modal events
addPatientBtn.addEventListener('click', openAdd);
closeModal.addEventListener('click', hideModal);
cancelBtn.addEventListener('click', hideModal);
patientForm.addEventListener('submit', savePatientFromForm);
closeDetailsModal.addEventListener('click', hideDetails);

// Filtering
searchInput.addEventListener('input', refreshViews);
typeFilter.addEventListener('change', refreshViews);

function refreshViews(){ renderCards(); renderTable(); }

// =================== TIME BUTTONS LOGIC ===================
function formatHour(hhmm){
    const [h,m] = hhmm.split(':'); let hour=Number(h); let ampm = hour<12?'AM':'PM'; if(hour===0) hour=12; else if(hour>12) hour-=12; return hour+':'+m+' '+ampm;
}
function generateTimeButtons(){
    timeButtonsContainer.innerHTML='';
    const now = new Date();
    const selectedDate = pNextDate.value ? new Date(pNextDate.value) : new Date();
    selectedDate.setHours(0,0,0,0);

    for(let h=8; h<=17; h++){
        const timeStr = `${String(h).padStart(2,'0')}:00`;
        const btn = document.createElement('button');
        btn.type='button'; btn.textContent=formatHour(timeStr);

        const btnDateTime = new Date(selectedDate);
        btnDateTime.setHours(h,0,0,0);

        btn.disabled = btnDateTime < now;

        btn.addEventListener('click', ()=>{
            pNextTime.value = timeStr;
            [...timeButtonsContainer.children].forEach(b=>b.classList.remove('active'));
            btn.classList.add('active');
        });
        timeButtonsContainer.appendChild(btn);
    }
}

// Regenerate buttons when date changes
pNextDate.addEventListener('change', generateTimeButtons);

// Initial render
refreshViews();
</script>

</body>
</html>
