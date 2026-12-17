<?php
session_start();
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$displayName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';

// Sample dentists data
$dentists = [
    ["id"=>1, "name"=>"Dr. Joy F. Bernabe", "specialization"=>"General Dentistry", "contact"=>"09171234567", "email"=>"joy@example.com", "status"=>"active"],
    ["id"=>2, "name"=>"Dr. Anna Cruz", "specialization"=>"Orthodontics", "contact"=>"09179876543", "email"=>"anna@example.com", "status"=>"active"],
    ["id"=>3, "name"=>"Dr. Mark Reyes", "specialization"=>"Pediatric Dentistry", "contact"=>"09177654321", "email"=>"mark@example.com", "status"=>"active"],
    ["id"=>4, "name"=>"Dr. Lisa Santos", "specialization"=>"Cosmetic Dentistry", "contact"=>"09171239876", "email"=>"lisa@example.com", "status"=>"archived"],
];

$dentists = records_all('dentists');
$dentists_json = json_encode($dentists);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dentists | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="elista-logo.png">
<link rel="stylesheet" href="patients-style.css">
<link rel="stylesheet" href="dentists-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="sidebar">
    <img src="user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li class="active"><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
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
        <h1>Dentists</h1>
        <p><i class="fas fa-user-md"></i> Manage all dentists in the clinic</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button id="addDentistBtn" class="filter-btn"><i class="fas fa-plus"></i> Add Dentist</button>
                <div class="view-toggle">
                    <button id="cardsViewBtn" class="filter-btn active"><i class="fas fa-th-large"></i></button>
                    <button id="tableViewBtn" class="filter-btn"><i class="fas fa-table"></i></button>
                </div>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search dentist name...">
                <select id="statusFilter" class="filter-select">
                    <option value="">Filter by Status</option>
                    <option value="active">Active</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
        </div>

        <!-- Cards View -->
        <div id="cardsView" class="patient-list"></div>

        <!-- Table View -->
        <div id="tableView" class="table-container" style="display:none;">
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="dentistModal" class="modal" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add Dentist</h3>
            <button id="closeModal" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="dentistForm">
            <input type="hidden" id="dentistId" value="">
            <label for="dName">Full Name</label>
            <input id="dName" type="text" required>
            <label for="dSpec">Specialization</label>
            <input id="dSpec" type="text" required>
            <label for="dContact">Contact Number</label>
            <input id="dContact" type="text">
            <label for="dEmail">Email</label>
            <input id="dEmail" type="email">
            <label for="dStatus">Status</label>
            <select id="dStatus" required>
                <option value="active">Active</option>
                <option value="archived">Archived</option>
            </select>
            <div class="modal-actions">
                <button type="button" id="cancelBtn" class="filter-btn">Cancel</button>
                <button type="submit" class="filter-btn active"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<script>
let dentists = <?= $dentists_json ?>;
async function apiCall(action,data={}){const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({entity:'dentists',action,...data})});const j=await r.json();if(!r.ok||j.error)throw new Error(j.error||'Save failed');return j;}

const cardsViewEl = document.getElementById('cardsView');
const tableViewEl = document.getElementById('tableView');
const tableBody = document.querySelector('#patientsTable tbody');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');

const addDentistBtn = document.getElementById('addDentistBtn');
const dentistModal = document.getElementById('dentistModal');
const closeModal = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const dentistForm = document.getElementById('dentistForm');
const dentistIdInput = document.getElementById('dentistId');
const dName = document.getElementById('dName');
const dSpec = document.getElementById('dSpec');
const dContact = document.getElementById('dContact');
const dEmail = document.getElementById('dEmail');
const dStatus = document.getElementById('dStatus');
const cardsViewBtn = document.getElementById('cardsViewBtn');
const tableViewBtn = document.getElementById('tableViewBtn');

function escapeHtml(unsafe) { if(!unsafe) return ''; return String(unsafe).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"); }

function filteredDentists(){
    const q = searchInput.value.trim().toLowerCase();
    const status = statusFilter.value;
    return dentists.filter(d => d.name.toLowerCase().includes(q) && (status ? d.status === status : true));
}

function renderCards(){
    const list = filteredDentists();
    cardsViewEl.innerHTML='';
    if(list.length===0){ cardsViewEl.innerHTML='<p style="padding:12px;color:#555">No dentists found.</p>'; return; }
    list.forEach(d=>{
        const card = document.createElement('div');
        card.className=`patient-card status-${d.status}`;  // added status class
        card.innerHTML=`
            <div>
                <h3 class="p-name">${escapeHtml(d.name)}</h3>
                <p class="p-info">Specialization: ${escapeHtml(d.specialization)}</p>
                <p class="p-info">Contact: ${escapeHtml(d.contact)}</p>
                <p class="p-info">Email: ${escapeHtml(d.email)}</p>
            </div>
            <div class="card-actions">
                <span class="status-tag status-${escapeHtml(d.status)}">${d.status.toUpperCase()}</span>
                <div class="action-buttons">
                    <button class="filter-btn" onclick="openEdit(${d.id})"><i class="fas fa-edit"></i></button>
                    <button class="filter-btn" onclick="archiveDentist(${d.id})"><i class="fas fa-archive"></i></button>
                </div>
            </div>
        `;
        cardsViewEl.appendChild(card);
    });
}

function renderTable(){
    const list = filteredDentists();
    tableBody.innerHTML='';
    if(list.length===0){ tableBody.innerHTML='<tr><td colspan="5" style="text-align:center;color:#666;padding:12px">No dentists found.</td></tr>'; return; }
    list.forEach(d=>{
        const tr=document.createElement('tr');
        tr.innerHTML=`
            <td>${d.id}</td>
            <td>${escapeHtml(d.name)}</td>
            <td>${escapeHtml(d.specialization)}</td>
            <td><span class="status-tag status-${escapeHtml(d.status)}">${d.status.toUpperCase()}</span></td>
            <td>
                <button class="filter-btn" onclick="openEdit(${d.id})"><i class="fas fa-edit"></i></button>
                <button class="filter-btn" onclick="archiveDentist(${d.id})"><i class="fas fa-archive"></i></button>
            </td>
        `;
        tableBody.appendChild(tr);
    });
}

function getNextId(){ return dentists.length===0?1:Math.max(...dentists.map(d=>d.id))+1; }

function openAdd(){ 
    modalTitle.textContent='Add Dentist'; 
    dentistIdInput.value=''; dName.value=''; dSpec.value=''; dContact.value=''; dEmail.value=''; dStatus.value='active'; 
    showModal(); 
}

function openEdit(id){ 
    const d=dentists.find(x=>x.id===id); 
    if(!d) return alert('Dentist not found.');
    modalTitle.textContent='Edit Dentist';
    dentistIdInput.value=d.id; dName.value=d.name; dSpec.value=d.specialization; dContact.value=d.contact; dEmail.value=d.email; dStatus.value=d.status;
    showModal();
}

async function saveDentistFromForm(e){
    e.preventDefault();
    const id = dentistIdInput.value?Number(dentistIdInput.value):null;
    const name=dName.value.trim(), spec=dSpec.value.trim(), contact=dContact.value.trim(), email=dEmail.value.trim(), status=dStatus.value;
    if(!name||!spec) return alert('Name & specialization required.');
    try { await apiCall(id?'update':'create',{id,name,specialization:spec,contact,email,status}); } catch(err){ alert(err.message); return; }
    if(id){
        const idx=dentists.findIndex(d=>d.id===id);
        if(idx===-1) return alert('Dentist not found.');
        dentists[idx]={id,name,specialization:spec,contact,email,status};
    } else dentists.unshift({id:getNextId(),name,specialization:spec,contact,email,status});
    hideModal(); refreshViews();
}

async function archiveDentist(id){ const d=dentists.find(d=>d.id===id); if(!d) return; try{await apiCall('archive',{id});d.status='archived';refreshViews();}catch(e){alert(e.message);} }

function showModal(){ dentistModal.style.display='flex'; dentistModal.setAttribute('aria-hidden','false'); }
function hideModal(){ dentistModal.style.display='none'; dentistModal.setAttribute('aria-hidden','true'); }
function refreshViews(){ renderCards(); renderTable(); }

addDentistBtn.addEventListener('click',openAdd);
closeModal.addEventListener('click',hideModal);
cancelBtn.addEventListener('click',hideModal);
dentistForm.addEventListener('submit',saveDentistFromForm);
searchInput.addEventListener('input',refreshViews);
statusFilter.addEventListener('change',refreshViews);

cardsViewBtn.addEventListener('click',()=>{ cardsViewBtn.classList.add('active'); tableViewBtn.classList.remove('active'); cardsViewEl.style.display=''; tableViewEl.style.display='none'; });
tableViewBtn.addEventListener('click',()=>{ tableViewBtn.classList.add('active'); cardsViewBtn.classList.remove('active'); cardsViewEl.style.display='none'; tableViewEl.style.display=''; });

refreshViews();
window.openEdit=openEdit;
window.archiveDentist=archiveDentist;
</script>

</body>
</html>
