<?php
session_start();
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$displayName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';

// Categories with short descriptions
$categories = [
    ["name" => "General Dentistry", "desc" => "Routine checkups and basic treatments."],
    ["name" => "Preventive Care", "desc" => "Prevent issues before they start."],
    ["name" => "Cosmetic Dentistry", "desc" => "Enhance your smile aesthetically."],
    ["name" => "Restorative Dentistry", "desc" => "Restore damaged or missing teeth."],
    ["name" => "Orthodontics", "desc" => "Straighten teeth and correct bites."],
    ["name" => "Oral Surgery", "desc" => "Surgical procedures for oral health."],
    ["name" => "Endodontics", "desc" => "Treatments for tooth pulp and roots."],
    ["name" => "Pediatric Dentistry", "desc" => "Dental care for children."]
];

// Services with descriptions (price left blank)
$services = [
    // General Dentistry
    ["name"=>"Exam", "description"=>"Comprehensive checkup of teeth, gums, and mouth.", "price"=>"", "category"=>"General Dentistry"],
    ["name"=>"X-rays", "description"=>"Imaging to detect cavities, bone loss, or impacted teeth.", "price"=>"", "category"=>"General Dentistry"],
    ["name"=>"Extraction", "description"=>"Removal of a tooth that is decayed or damaged.", "price"=>"", "category"=>"General Dentistry"],

    // Preventive Care
    ["name"=>"Cleaning", "description"=>"Professional removal of plaque and tartar.", "price"=>"", "category"=>"Preventive Care"],
    ["name"=>"Fluoride", "description"=>"Strengthens teeth to prevent decay.", "price"=>"", "category"=>"Preventive Care"],
    ["name"=>"Sealants", "description"=>"Protective coating on molars to prevent cavities.", "price"=>"", "category"=>"Preventive Care"],
    ["name"=>"Cancer Screening", "description"=>"Checking for signs of oral cancer.", "price"=>"", "category"=>"Preventive Care"],
    ["name"=>"Hygiene Instruction", "description"=>"Guidance on brushing, flossing, and oral care.", "price"=>"", "category"=>"Preventive Care"],

    // Cosmetic Dentistry
    ["name"=>"Whitening", "description"=>"Lightening teeth for a brighter smile.", "price"=>"", "category"=>"Cosmetic Dentistry"],
    ["name"=>"Veneers", "description"=>"Thin shells placed over teeth to improve appearance.", "price"=>"", "category"=>"Cosmetic Dentistry"],
    ["name"=>"Bonding", "description"=>"Repairing chipped, cracked, or gap teeth.", "price"=>"", "category"=>"Cosmetic Dentistry"],
    ["name"=>"Reshaping", "description"=>"Slight reshaping of teeth for a uniform look.", "price"=>"", "category"=>"Cosmetic Dentistry"],
    ["name"=>"Smile Makeover", "description"=>"Combination of cosmetic procedures to enhance the smile.", "price"=>"", "category"=>"Cosmetic Dentistry"],

    // Restorative Dentistry
    ["name"=>"Crown", "description"=>"Cap over a damaged tooth.", "price"=>"", "category"=>"Restorative Dentistry"],
    ["name"=>"Bridge", "description"=>"Replacement of missing teeth by anchoring to neighbors.", "price"=>"", "category"=>"Restorative Dentistry"],
    ["name"=>"Dentures", "description"=>"Removable replacements for missing teeth.", "price"=>"", "category"=>"Restorative Dentistry"],
    ["name"=>"Implant", "description"=>"Artificial tooth root topped with a crown.", "price"=>"", "category"=>"Restorative Dentistry"],
    ["name"=>"Inlay/Onlay", "description"=>"Partial restoration for damaged teeth.", "price"=>"", "category"=>"Restorative Dentistry"],

    // Orthodontics
    ["name"=>"Braces (Metal/Ceramic)", "description"=>"Devices to straighten teeth.", "price"=>"", "category"=>"Orthodontics"],
    ["name"=>"Aligners", "description"=>"Removable trays that gradually straighten teeth.", "price"=>"", "category"=>"Orthodontics"],
    ["name"=>"Expander", "description"=>"Device to widen the upper jaw.", "price"=>"", "category"=>"Orthodontics"],
    ["name"=>"Retainer", "description"=>"Maintains teeth position after braces.", "price"=>"", "category"=>"Orthodontics"],
    ["name"=>"Bite Correction", "description"=>"Fixing overbite, underbite, or crossbite.", "price"=>"", "category"=>"Orthodontics"],

    // Oral Surgery
    ["name"=>"Wisdom Tooth Removal", "description"=>"Extraction of third molars.", "price"=>"", "category"=>"Oral Surgery"],
    ["name"=>"Surgical Extraction", "description"=>"Removal of teeth needing minor surgery.", "price"=>"", "category"=>"Oral Surgery"],
    ["name"=>"Bone Graft", "description"=>"Adds bone to support implants or repair jaw.", "price"=>"", "category"=>"Oral Surgery"],
    ["name"=>"Jaw Surgery", "description"=>"Corrective surgery for bite or facial structure.", "price"=>"", "category"=>"Oral Surgery"],
    ["name"=>"Cyst/Tumor Removal", "description"=>"Surgical removal of abnormal growths.", "price"=>"", "category"=>"Oral Surgery"],

    // Endodontics
    ["name"=>"Root Canal", "description"=>"Removing infected pulp and sealing the tooth.", "price"=>"", "category"=>"Endodontics"],
    ["name"=>"Retreatment", "description"=>"Re-doing a failed root canal.", "price"=>"", "category"=>"Endodontics"],
    ["name"=>"Apicoectomy", "description"=>"Surgical removal of tooth root tip.", "price"=>"", "category"=>"Endodontics"],
    ["name"=>"Cracked Tooth Repair", "description"=>"Fixing fractured or injured teeth.", "price"=>"", "category"=>"Endodontics"],

    // Pediatric Dentistry
    ["name"=>"Child Exam", "description"=>"Routine checkup for kids’ oral health.", "price"=>"", "category"=>"Pediatric Dentistry"],
    ["name"=>"Space Maintainer", "description"=>"Keeps space for permanent teeth after early loss.", "price"=>"", "category"=>"Pediatric Dentistry"],
    ["name"=>"Early Orthodontics", "description"=>"Evaluates bite and jaw development.", "price"=>"", "category"=>"Pediatric Dentistry"],
    ["name"=>"Oral Education", "description"=>"Teaching kids good oral habits.", "price"=>"", "category"=>"Pediatric Dentistry"],
];
$storedServices = records_all('services');
if (!$storedServices) { foreach ($services as $service) record_insert('services', $service); $storedServices = records_all('services'); }
$services = $storedServices;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Services - Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="elista-logo.png">
<link rel="stylesheet" href="services-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <img src="user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>!</p>

    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li class="active"><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>

    <div class="bottom-icons">
        <form action="logout.php" method="post">
            <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="header">
        <h1>Services</h1>
        <p><i class="fas fa-tooth"></i> Manage clinic services and categories.</p>
        <p id="backToCategoriesText" style="display:none; cursor:pointer; color:#3f9ddb; font-weight:600; margin-top:6px;">
            ← Back to Categories
        </p>
    </div>

    <!-- CATEGORY CARDS -->
    <div id="categoryArea" class="stats-container">
        <div class="category-grid">
            <?php foreach ($categories as $c): ?>
            <div class="category-card" data-category="<?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="card-icon"><i class="fas fa-tooth"></i></div>
                <div>
                    <div class="card-name"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="card-desc"><?= htmlspecialchars($c['desc'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>


    <!-- SERVICES TABLE -->
    <div id="tableArea" class="stats-container" style="display:none;">
        <div class="controls-row" style="display:flex; justify-content:flex-end; align-items:center; gap:12px; margin-bottom:12px;">
            <div style="flex:1;">
                <input id="searchInput" type="text" placeholder="Search service..." style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid #ddd; font-size:14px;">
            </div>
            <div id="addServiceContainer" style="display:none;">
                <button id="addServiceBtn" class="table-btn add">
                    <i class="fas fa-plus"></i> Add Service
                </button>
            </div>
        </div>

        <h3 id="tableTitle"></h3>
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Description</th>
                    <th>Price (₱)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="serviceTableBody">
                <!-- Populated via JS -->
            </tbody>
        </table>
    </div>
</div>

<!-- ADD SERVICE MODAL -->
<div class="modal-bg" id="addModal">
    <div class="modal-box">
        <h2>Add Service</h2>
        <label for="addName">Service Name</label>
        <input type="text" id="addName">
        <label for="addDescription">Description</label>
        <textarea id="addDescription" rows="3"></textarea>
        <label for="addPrice">Price (₱)</label>
        <input type="text" id="addPrice">
        <label for="addCategory">Category</label>
        <input type="text" id="addCategory" readonly>
        <div class="modal-actions">
            <button class="cancel" onclick="closeAddModal()">Cancel</button>
            <button class="save" onclick="saveService()">Save</button>
        </div>
    </div>
</div>

<!-- EDIT SERVICE MODAL -->
<div class="modal-bg" id="editModal">
    <div class="modal-box">
        <h2>Edit Service</h2>
        <label for="editName">Service Name</label>
        <input type="text" id="editName">
        <label for="editDescription">Description</label>
        <textarea id="editDescription" rows="3"></textarea>
        <label for="editPrice">Price (₱)</label>
        <input type="text" id="editPrice">
        <label for="editCategory">Category</label>
        <input type="text" id="editCategory" readonly>
        <div class="modal-actions">
            <button class="cancel" onclick="closeEditModal()">Cancel</button>
            <button class="save" onclick="saveEditService()">Save</button>
        </div>
    </div>
</div>

<!-- ARCHIVE MODAL -->
<div class="modal-bg" id="archiveModal">
    <div class="modal-box">
        <h2>Archive Service</h2>
        <p id="archiveText">Are you sure you want to archive this service?</p>
        <div class="modal-actions">
            <button class="cancel" onclick="closeArchiveModal()">Cancel</button>
            <button class="save" onclick="confirmArchive()">Yes, Archive</button>
        </div>
    </div>
</div>

<script>
let activeCategory = null;
const categoryCards = document.querySelectorAll('.category-card');
const categoryArea = document.getElementById('categoryArea');
const tableArea = document.getElementById('tableArea');
const tableTitle = document.getElementById('tableTitle');
const backText = document.getElementById('backToCategoriesText');
const addServiceContainer = document.getElementById('addServiceContainer');
const searchInput = document.getElementById('searchInput');
const serviceTableBody = document.getElementById('serviceTableBody');

const services = <?= json_encode($services) ?>;
async function apiCall(action,data={}){const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({entity:'services',action,...data})});const j=await r.json();if(!r.ok||j.error)throw new Error(j.error||'Save failed');return j;}

let editIndex = null;
let archiveIndex = null;

// CATEGORY SELECTION
categoryCards.forEach(card => {
    card.addEventListener('click', () => {
        activeCategory = card.dataset.category;
        tableTitle.textContent = activeCategory;
        categoryArea.style.display = 'none';
        tableArea.style.display = 'block';
        backText.style.display = 'block';
        addServiceContainer.style.display = 'block';
        renderTable();
        categoryCards.forEach(c => c.classList.remove('active-cat'));
        card.classList.add('active-cat');
    });
});

// BACK TO CATEGORY VIEW
backText.addEventListener('click', () => {
    activeCategory = null;
    categoryArea.style.display = 'block';
    tableArea.style.display = 'none';
    backText.style.display = 'none';
    addServiceContainer.style.display = 'none';
    categoryCards.forEach(c => c.classList.remove('active-cat'));
});

// RENDER TABLE
function renderTable(){
    serviceTableBody.innerHTML = '';
    const filtered = services.filter(s => s.category === activeCategory && s.name.toLowerCase().includes(searchInput.value.toLowerCase()));
    filtered.forEach((s,i) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${s.name}</td>
            <td>${s.description}</td>
            <td>${s.price || ''}</td>
            <td style="text-align:center;">
                <button class="table-btn edit" onclick="openEditModal(${services.indexOf(s)})"><i class="fas fa-edit"></i></button>
                <button class="table-btn archive" onclick="archiveService(${services.indexOf(s)})"><i class="fas fa-archive"></i></button>
            </td>
        `;
        serviceTableBody.appendChild(tr);
    });
}

// SEARCH
searchInput.addEventListener('input', renderTable);

// MODALS - ADD
function openAddModal(){
    document.getElementById('addModal').style.display = 'flex';
    if (activeCategory) document.getElementById('addCategory').value = activeCategory;
}
document.getElementById('addServiceBtn').addEventListener('click', openAddModal);

function closeAddModal(){
    document.getElementById('addModal').style.display = 'none';
}

async function saveService(){
    const name = document.getElementById('addName').value;
    const description = document.getElementById('addDescription').value;
    const price = document.getElementById('addPrice').value;
    const category = document.getElementById('addCategory').value;
    if(name && description){
        try { const saved=await apiCall('create',{name,description,price,category}); services.push({id:saved.id,name,description,price,category,archived:false}); } catch(e){alert(e.message);return;}
        renderTable();
        closeAddModal();
        document.getElementById('addName').value='';
        document.getElementById('addDescription').value='';
        document.getElementById('addPrice').value='';
    }
}

// MODALS - EDIT
function openEditModal(index){
    editIndex = index;
    const service = services[index];
    document.getElementById('editName').value = service.name;
    document.getElementById('editDescription').value = service.description;
    document.getElementById('editPrice').value = service.price;
    document.getElementById('editCategory').value = service.category;
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal(){
    document.getElementById('editModal').style.display = 'none';
    editIndex = null;
}

async function saveEditService(){
    const name = document.getElementById('editName').value;
    const description = document.getElementById('editDescription').value;
    const price = document.getElementById('editPrice').value;
    if(editIndex !== null && name && description){
        try { await apiCall('update',{id:services[editIndex].id,name,description,price,category:services[editIndex].category}); } catch(e){alert(e.message);return;}
        services[editIndex].name = name;
        services[editIndex].description = description;
        services[editIndex].price = price;
        renderTable();
        closeEditModal();
    }
}

// MODALS - ARCHIVE
function archiveService(index){
    archiveIndex = index;
    document.getElementById('archiveText').textContent = `Are you sure you want to archive "${services[index].name}"?`;
    document.getElementById('archiveModal').style.display = 'flex';
}

function closeArchiveModal(){
    document.getElementById('archiveModal').style.display = 'none';
    archiveIndex = null;
}

async function confirmArchive(){
    if(archiveIndex !== null){
        try { await apiCall('archive',{id:services[archiveIndex].id}); } catch(e){alert(e.message);return;}
        services.splice(archiveIndex,1);
        renderTable();
        closeArchiveModal();
    }
}
</script>
</body>
</html>
