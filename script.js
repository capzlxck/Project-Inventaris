// ==================== DATA STRUCTURE ====================
let customMenus = [];
let allMenus = [];
let dataStore = {};
let kategoriOptions = {};
let statusOptions = [];
let currentPage = null;
let itemToDelete = null;
let currentUser = null; // 'admin' or 'staff'
const pageTitles = {};
const pageDisplayNames = {};

// Base URL untuk API
const API_URL = 'api.php';

// Fungsi untuk mengambil data dari API
async function fetchAPI(action, method = 'GET', data = null) {
    let url = `${API_URL}?action=${action}`;
    if (method === 'GET' && data) {
        const params = new URLSearchParams(data).toString();
        url += `&${params}`;
    }
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Error:', error);
        return { success: false, error: error.message };
    }
}

// Fungsi untuk load semua menu dari database
async function loadMenus() {
    const result = await fetchAPI('getMenus');
    if (Array.isArray(result)) {
        allMenus = result;
        customMenus = [...allMenus];
        renderSidebar();
        if (allMenus.length > 0) {
            if (!currentPage) currentPage = allMenus[0].id;
            await loadPage(currentPage);
        } else {
            renderEmptyDashboard();
        }
    }
}

// Fungsi untuk load data devices
async function loadPage(page) {
    currentPage = page;
    renderSidebar();
    
    // Load devices
    const devices = await fetchAPI('getDevices', 'GET', { menu_id: page });
    dataStore[page] = devices;
    
    // Load categories
    const categories = await fetchAPI('getCategories', 'GET', { menu_id: page });
    kategoriOptions[page] = categories;
    
    // Load status
    const statuses = await fetchAPI('getStatusList');
    statusOptions = statuses;
    
    // Set page title
    const menu = allMenus.find(m => m.id === page);
    if (menu) {
        pageTitles[page] = `Daftar Perangkat ${menu.name}`;
        pageDisplayNames[page] = menu.name;
    }
    
    renderPage(page, dataStore[page] || []);
}

function renderSidebar() {
    const nav = document.getElementById('sidebarNav');
    if (allMenus.length === 0) {
        nav.innerHTML = '<div style="color:rgba(255,255,255,0.5);padding:12px;text-align:center;">Belum ada menu. Klik "Tambah Menu".</div>';
    } else {
        nav.innerHTML = allMenus.map(m => `
            <a class="${m.id === currentPage ? 'active' : ''}" onclick="showPage('${m.id}', this)">
                ${m.name}
            </a>
        `).join('');
    }
}

function showPage(page, el) {
    document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
    el.classList.add('active');
    loadPage(page);
}

function renderEmptyDashboard() {
    document.getElementById('main-content').innerHTML = `
        <div style="display:flex;justify-content:center;align-items:center;height:100%;">
            <div style="text-align:center;">
                <i class="fas fa-folder-open" style="font-size:4rem;color:#7c3aed;"></i>
                <h2>Belum Ada Menu</h2>
                <p>Klik tombol "Tambah Menu" di sidebar untuk membuat menu baru.</p>
            </div>
        </div>
    `;
}

function getStatusColor(status) {
    const colors = { 
        'Aktif':'#16a34a',
        'Rusak':'#dc2626',
        'Maintenance':'#ea580c',
        'Retired':'#6b7280'
    };
    return colors[status] || '#6b7280';
}

function renderPage(page, data) {
    const pageName = pageDisplayNames[page] || page;
    let statsHtml = `
        <div class="card total-card">
            <h4>Total</h4>
            <h2>${data.length}</h2>
            <p>Semua jenis</p>
        </div>
    `;
    
    const statusCounts = {};
    data.forEach(i => {
        if (i.status) statusCounts[i.status] = (statusCounts[i.status] || 0) + 1;
    });
    
    Object.keys(statusCounts).forEach(s => {
        statsHtml += `
            <div class="card">
                <h4>${s}</h4>
                <h2>${statusCounts[s]}</h2>
                <p>Status perangkat</p>
            </div>
        `;
    });
    
    let html = `
        <div id="${page}">
            <div class="header">
                <h1>${pageTitles[page] || `Daftar Perangkat ${pageName}`}</h1>
                <button class="btn-primary" onclick="bukaModalTambah()">
                    <i class="fas fa-plus"></i> Tambah Perangkat
                </button>
            </div>
            <div class="filter-bar">
                <div class="search-group">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search${page}" placeholder="Cari..." onkeyup="filterPerangkat()">
                </div>
                <div class="filter-section">
                    <div class="filter-select">
                        <label>Kategori:</label>
                        <select id="kategori${page}" onchange="filterPerangkat()">
                            <option value="Semua">Semua</option>
                            ${(kategoriOptions[page]||[]).map(k=>`<option value="${k}">${k}</option>`).join('')}
                        </select>
                    </div>
                    <div class="filter-select">
                        <label>Status:</label>
                        <select id="status${page}" onchange="filterPerangkat()">
                            <option value="Semua">Semua</option>
                            ${statusOptions.map(s=>`<option value="${s}">${s}</option>`).join('')}
                        </select>
                    </div>
                </div>
                <span class="badge-filter" id="resultCount${page}">${data.length} perangkat</span>
            </div>
            <section class="stats" id="stats${page}">${statsHtml}</section>
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Barang</th>
                            <th>Kategori</th>
                            <th>Merk & Model</th>
                            <th>Spesifikasi</th>
                            <th>Catatan</th>
                            <th>Status</th>
                            <th>Garansi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="${page}Body">
                        ${data.map(item => `
                        <tr>
                            <td>${item.kode}</td>
                            <td>${item.kategori}</td>
                            <td>${item.merk}</td>
                            <td>${item.spek||'-'}</td>
                            <td>${item.catatan||'-'}</td>
                            <td><span class="badge" style="background:${getStatusColor(item.status)}">${item.status}</span></td>
                            <td>${item.garansi||'-'}</td>
                            <td class="aksi-icons">
                                <i class="fas fa-edit" style="color:#3b82f6;" onclick="editPerangkat('${item.kode}')"></i>
                                <i class="fas fa-trash-alt" style="color:#ef4444;" onclick="bukaModalHapus('${item.kode}')"></i>
                            </td>
                        </tr>
                        `).join('')}
                    </tbody>
                </table>
                ${data.length===0?'<div class="no-data">Belum ada perangkat.</div>':''}
            </div>
        </div>
    `;
    document.getElementById('main-content').innerHTML = html;
}

function filterPerangkat() {
    const keyword = document.getElementById(`search${currentPage}`)?.value.toLowerCase()||'';
    const kategori = document.getElementById(`kategori${currentPage}`)?.value||'Semua';
    const status = document.getElementById(`status${currentPage}`)?.value||'Semua';
    
    const filtered = (dataStore[currentPage]||[]).filter(i => {
        const matchSearch = (i.kode||'').toLowerCase().includes(keyword)||(i.merk||'').toLowerCase().includes(keyword);
        const matchKategori = kategori==='Semua'||i.kategori===kategori;
        const matchStatus = status==='Semua'||i.status===status;
        return matchSearch&&matchKategori&&matchStatus;
    });
    
    document.getElementById(`${currentPage}Body`).innerHTML = filtered.map(item => `
        <tr>
            <td>${item.kode}</td>
            <td>${item.kategori}</td>
            <td>${item.merk}</td>
            <td>${item.spek||'-'}</td>
            <td>${item.catatan||'-'}</td>
            <td><span class="badge" style="background:${getStatusColor(item.status)}">${item.status}</span></td>
            <td>${item.garansi||'-'}</td>
            <td class="aksi-icons">
                <i class="fas fa-edit" style="color:#3b82f6;" onclick="editPerangkat('${item.kode}')"></i>
                <i class="fas fa-trash-alt" style="color:#ef4444;" onclick="bukaModalHapus('${item.kode}')"></i>
            </td>
        </tr>
    `).join('');
    updateFilteredStats(filtered);
    document.getElementById(`resultCount${currentPage}`).innerText = filtered.length+' perangkat';
}

function updateFilteredStats(data) {
    let statsHtml = `
        <div class="card total-card">
            <h4>Total</h4>
            <h2>${data.length}</h2>
            <p>Semua jenis</p>
        </div>
    `;
    const statusCounts={};
    data.forEach(i=>{if(i.status)statusCounts[i.status]=(statusCounts[i.status]||0)+1;});
    Object.keys(statusCounts).forEach(s=>{
        statsHtml+=`
            <div class="card">
                <h4>${s}</h4>
                <h2>${statusCounts[s]}</h2>
                <p>Status perangkat</p>
            </div>
        `;
    });
    document.getElementById(`stats${currentPage}`).innerHTML=statsHtml;
}

function bukaModalTambah() {
    if(!currentPage){
        alert("Buat menu terlebih dahulu!");
        return;
    }
    document.getElementById('modalTitle').innerText='Tambah Perangkat';
    document.getElementById('editId').value='';
    document.getElementById('itemKode').value='';
    document.getElementById('itemNama').value='';
    updateKategoriSelect();
    updateStatusSelect();
    document.getElementById('itemSpesifikasi').value='';
    document.getElementById('itemCatatan').value='';
    document.getElementById('itemGaransi').value='';
    document.getElementById('itemTglBeli').value='';
    document.getElementById('modalTambah').style.display='flex';
}

function updateKategoriSelect() {
    const select = document.getElementById('itemKategori');
    const currentValue = select.value;
    select.innerHTML = '<option value="">Pilih Kategori</option>';
    if (kategoriOptions[currentPage]) {
        kategoriOptions[currentPage].forEach(k => {
            const option = document.createElement('option');
            option.value = k;
            option.textContent = k;
            select.appendChild(option);
        });
    }
    if (currentValue && kategoriOptions[currentPage] && kategoriOptions[currentPage].includes(currentValue)) {
        select.value = currentValue;
    }
}

function updateStatusSelect() {
    const select = document.getElementById('itemStatus');
    const currentValue = select.value;
    select.innerHTML = '<option value="">Pilih Status</option>';
    statusOptions.forEach(s => {
        const option = document.createElement('option');
        option.value = s;
        option.textContent = s;
        select.appendChild(option);
    });
    if (currentValue && statusOptions.includes(currentValue)) {
        select.value = currentValue;
    }
}

function tutupModal() {
    document.getElementById('modalTambah').style.display='none';
}

async function editPerangkat(kode) {
    const item = (dataStore[currentPage]||[]).find(d=>d.kode===kode);
    if(!item) return;
    
    document.getElementById('modalTitle').innerText='Edit Perangkat';
    document.getElementById('editId').value=item.kode;
    document.getElementById('itemKode').value=item.kode;
    document.getElementById('itemNama').value=item.merk;
    updateKategoriSelect();
    updateStatusSelect();
    document.getElementById('itemKategori').value=item.kategori;
    document.getElementById('itemStatus').value=item.status;
    document.getElementById('itemSpesifikasi').value=item.spek||'';
    document.getElementById('itemCatatan').value=item.catatan||'';
    document.getElementById('itemGaransi').value=item.garansi||'';
    document.getElementById('itemTglBeli').value=item.tglBeli||'';
    document.getElementById('modalTambah').style.display='flex';
}

async function simpanPerangkat() {
    const kodeEdit = document.getElementById('editId').value;
    const kode = document.getElementById('itemKode').value.trim();
    const nama = document.getElementById('itemNama').value.trim();
    const kategori = document.getElementById('itemKategori').value;
    const status = document.getElementById('itemStatus').value;
    const spek = document.getElementById('itemSpesifikasi').value.trim()||'-';
    const catatan = document.getElementById('itemCatatan').value.trim()||'-';
    const garansi = document.getElementById('itemGaransi').value||'-';
    const tglBeli = document.getElementById('itemTglBeli').value||'-';
    
    if(!kode||!nama||!kategori||!status){
        alert('Lengkapi data!');
        return;
    }
    
    const data = {
        menu_id: currentPage,
        kode: kode,
        merk: nama,
        kategori: kategori,
        status: status,
        spek: spek,
        catatan: catatan,
        garansi: garansi,
        tglBeli: tglBeli
    };
    
    let result;
    if(kodeEdit) {
        data.old_kode = kodeEdit;
        result = await fetchAPI('updateDevice', 'POST', data);
    } else {
        result = await fetchAPI('addDevice', 'POST', data);
    }
    
    if(result.success) {
        await loadPage(currentPage);
        tutupModal();
        alert(result.message);
    } else {
        alert('Error: ' + result.error);
    }
}

function bukaModalKelolaNavbar() {
    const hapusSelect=document.getElementById('hapusMenuSelect');
    hapusSelect.innerHTML='<option value="">Pilih menu</option>';
    allMenus.forEach(m=>{
        const opt=document.createElement('option');
        opt.value=m.id;
        opt.text=m.name;
        hapusSelect.appendChild(opt);
    });
    document.getElementById('daftarMenuContainer').innerHTML=allMenus.length===0?'<div style="text-align:center;padding:20px;">Belum ada menu</div>':allMenus.map(m=>`<div class="navbar-item"><span>${m.name}</span></div>`).join('');
    document.getElementById('menuBaruInput').value='';
    document.getElementById('modalKelolaNavbar').style.display='flex';
}

function tutupModalKelolaNavbar() {
    document.getElementById('modalKelolaNavbar').style.display='none';
}

async function tambahMenu() {
    const name=document.getElementById('menuBaruInput').value.trim();
    if(!name){
        alert('Masukkan nama menu');
        return;
    }
    if(allMenus.some(m=>m.name.toLowerCase()===name.toLowerCase())){
        alert('Menu sudah ada');
        return;
    }
    
    const id=name.toLowerCase().replace(/\s+/g,'');
    const result = await fetchAPI('addMenu', 'POST', { id: id, name: name });
    
    if(result.success) {
        await loadMenus();
        bukaModalKelolaNavbar();
        alert(`Menu "${name}" ditambahkan`);
    } else {
        alert('Error: ' + result.error);
    }
}

async function hapusMenu() {
    const id=document.getElementById('hapusMenuSelect').value;
    if(!id){
        alert('Pilih menu');
        return;
    }
    const menu=allMenus.find(m=>m.id===id);
    if(!menu) return;
    
    if(dataStore[id] && dataStore[id].length>0){
        alert(`Menu "${menu.name}" memiliki data, hapus data dulu`);
        return;
    }
    
    if(confirm(`Hapus menu "${menu.name}"?`)){
        const result = await fetchAPI('deleteMenu', 'POST', { id: id });
        if(result.success) {
            await loadMenus();
            bukaModalKelolaNavbar();
            alert(`Menu "${menu.name}" dihapus`);
        } else {
            alert('Error: ' + result.error);
        }
    }
}

async function tambahKategori() {
    if(!currentPage){
        alert('Pilih menu');
        return;
    }
    const k=prompt('Nama kategori baru:');
    if(k && k.trim()){
        const trimmed=k.trim();
        if(!kategoriOptions[currentPage]) kategoriOptions[currentPage]=[];
        if(!kategoriOptions[currentPage].includes(trimmed)){
            const result = await fetchAPI('addCategory', 'POST', { 
                menu_id: currentPage, 
                name: trimmed 
            });
            if(result.success) {
                const categories = await fetchAPI('getCategories', 'GET', { menu_id: currentPage });
                kategoriOptions[currentPage] = categories;
                updateFilterKategori();
                updateKategoriSelect();
                alert(`Kategori "${trimmed}" ditambahkan`);
            } else {
                alert('Error: ' + result.error);
            }
        } else {
            alert('Sudah ada');
        }
    }
}

function bukaModalHapusKategori() {
    const select=document.getElementById('hapusKategoriSelect');
    select.innerHTML='<option value="">Pilih kategori</option>'+(kategoriOptions[currentPage]||[]).map(k=>`<option value="${k}">${k}</option>`).join('');
    document.getElementById('modalHapusKategori').style.display='flex';
}

function tutupModalHapusKategori() {
    document.getElementById('modalHapusKategori').style.display='none';
}

async function konfirmasiHapusKategori() {
    const val=document.getElementById('hapusKategoriSelect').value;
    if(!val){
        alert('Pilih kategori');
        return;
    }
    if((dataStore[currentPage]||[]).some(i=>i.kategori===val)){
        alert(`Kategori "${val}" digunakan, tidak bisa hapus`);
        tutupModalHapusKategori();
        return;
    }
    if(confirm(`Hapus kategori "${val}"?`)){
        const result = await fetchAPI('deleteCategory', 'POST', {
            menu_id: currentPage,
            name: val
        });
        if(result.success) {
            const categories = await fetchAPI('getCategories', 'GET', { menu_id: currentPage });
            kategoriOptions[currentPage] = categories;
            updateFilterKategori();
            updateKategoriSelect();
            alert('Kategori dihapus');
        } else {
            alert('Error: ' + result.error);
        }
    }
    tutupModalHapusKategori();
}

function updateFilterKategori() {
    const filterSelect=document.getElementById(`kategori${currentPage}`);
    if(filterSelect){
        const cur=filterSelect.value;
        filterSelect.innerHTML='<option value="Semua">Semua</option>'+(kategoriOptions[currentPage]||[]).map(k=>`<option value="${k}">${k}</option>`).join('');
        if(kategoriOptions[currentPage]?.includes(cur)) filterSelect.value=cur;
    }
}

async function tambahStatus() {
    const s=prompt('Nama status baru:');
    if(s && s.trim()){
        const trimmed=s.trim();
        if(!statusOptions.includes(trimmed)){
            const result = await fetchAPI('addStatus', 'POST', { name: trimmed });
            if(result.success) {
                const statuses = await fetchAPI('getStatusList');
                statusOptions = statuses;
                updateFilterStatus();
                updateStatusSelect();
                if(currentPage) await loadPage(currentPage);
                alert(`Status "${trimmed}" ditambahkan`);
            } else {
                alert('Error: ' + result.error);
            }
        } else {
            alert('Status sudah ada');
        }
    }
}

function bukaModalHapusStatus() {
    const select=document.getElementById('hapusStatusSelect');
    select.innerHTML='<option value="">Pilih status</option>'+statusOptions.map(s=>`<option value="${s}">${s}</option>`).join('');
    document.getElementById('modalHapusStatus').style.display='flex';
}

function tutupModalHapusStatus() {
    document.getElementById('modalHapusStatus').style.display='none';
}

async function konfirmasiHapusStatus() {
    const val=document.getElementById('hapusStatusSelect').value;
    if(!val){
        alert('Pilih status');
        return;
    }
    let used=false;
    for(let p in dataStore){
        if(dataStore[p] && dataStore[p].some(i=>i.status===val)){
            used=true;
            break;
        }
    }
    if(used){
        alert(`Status "${val}" digunakan, tidak bisa hapus`);
        tutupModalHapusStatus();
        return;
    }
    if(confirm(`Hapus status "${val}"?`)){
        const result = await fetchAPI('deleteStatus', 'POST', { name: val });
        if(result.success) {
            const statuses = await fetchAPI('getStatusList');
            statusOptions = statuses;
            updateFilterStatus();
            updateStatusSelect();
            if(currentPage) await loadPage(currentPage);
            alert('Status dihapus');
        } else {
            alert('Error: ' + result.error);
        }
    }
    tutupModalHapusStatus();
}

function updateFilterStatus() {
    allMenus.forEach(menu=>{
        const filterSelect=document.getElementById(`status${menu.id}`);
        if(filterSelect){
            const cur=filterSelect.value;
            filterSelect.innerHTML='<option value="Semua">Semua</option>'+statusOptions.map(s=>`<option value="${s}">${s}</option>`).join('');
            if(statusOptions.includes(cur)) filterSelect.value=cur;
        }
    });
}

function bukaModalHapus(kode) {
    itemToDelete=kode;
    document.getElementById('hapusMessage').innerText='Hapus item ini?';
    document.getElementById('modalHapus').style.display='flex';
}

function tutupModalHapus() {
    document.getElementById('modalHapus').style.display='none';
    itemToDelete=null;
}

async function konfirmasiHapus() {
    if(itemToDelete){
        const result = await fetchAPI('deleteDevice', 'POST', {
            menu_id: currentPage,
            kode: itemToDelete
        });
        if(result.success) {
            await loadPage(currentPage);
            alert('Perangkat berhasil dihapus');
        } else {
            alert('Error: ' + result.error);
        }
    }
    tutupModalHapus();
}

// ==================== REPORT FUNCTIONS (STAFF) ====================
let reportCharts = {};

async function loadReportPage() {
    const content = document.getElementById('staffContent');
    
    // Load all data from all menus
    const menus = await fetchAPI('getMenus');
    let allDevices = [];
    
    for (const menu of menus) {
        const devices = await fetchAPI('getDevices', 'GET', { menu_id: menu.id });
        allDevices = [...allDevices, ...devices];
    }
    
    const statuses = await fetchAPI('getStatusList');
    
    // Prepare statistics
    const totalDevices = allDevices.length;
    const statusCount = {};
    const categoryCount = {};
    
    allDevices.forEach(device => {
        statusCount[device.status] = (statusCount[device.status] || 0) + 1;
        categoryCount[device.kategori] = (categoryCount[device.kategori] || 0) + 1;
    });
    
    const activeDevices = allDevices.filter(d => d.status === 'Aktif').length;
    const brokenDevices = allDevices.filter(d => d.status === 'Rusak').length;
    const maintenanceDevices = allDevices.filter(d => d.status === 'Maintenance').length;
    
    const currentDate = new Date();
    const warrantyExpiring = allDevices.filter(d => {
        if (d.garansi && d.garansi !== '-') {
            const warrantyDate = new Date(d.garansi);
            const diffTime = warrantyDate - currentDate;
            const diffDays = diffTime / (1000 * 60 * 60 * 24);
            return diffDays <= 90 && diffDays > 0;
        }
        return false;
    }).length;
    
    const html = `
        <div class="report-container">
            <div class="report-header">
                <h2><i class="fas fa-chart-line"></i> Dashboard Laporan Inventaris</h2>
                <p>Periode: ${new Date().toLocaleDateString('id-ID')}</p>
            </div>
            
            <div class="stats" style="margin-bottom: 30px;">
                <div class="card total-card">
                    <h4>Total Perangkat</h4>
                    <h2>${totalDevices}</h2>
                    <p>Semua jenis perangkat</p>
                </div>
                <div class="card">
                    <h4>Aktif</h4>
                    <h2>${activeDevices}</h2>
                    <p>Perangkat berfungsi normal</p>
                </div>
                <div class="card">
                    <h4>Rusak</h4>
                    <h2>${brokenDevices}</h2>
                    <p>Perlu perbaikan</p>
                </div>
                <div class="card">
                    <h4>Maintenance</h4>
                    <h2>${maintenanceDevices}</h2>
                    <p>Dalam perawatan</p>
                </div>
                <div class="card">
                    <h4>Garansi Hampir Habis</h4>
                    <h2>${warrantyExpiring}</h2>
                    <p>90 hari kedepan</p>
                </div>
            </div>
            
            <div class="chart-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Distribusi Status Perangkat</h3>
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar"></i> Distribusi Kategori Perangkat</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
            
            <div class="report-container">
                <div class="report-header">
                    <h2><i class="fas fa-table"></i> Laporan Detail Perangkat</h2>
                    <p>Daftar lengkap seluruh perangkat dalam inventaris</p>
                </div>
                <div class="report-actions">
                    <button class="btn-primary btn-print" onclick="printReport()">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                    <button class="btn-primary btn-export" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
                <div class="table-box">
                    <table id="reportTable">
                        <thead>
                            <tr>
                                <th>Kode Barang</th>
                                <th>Kategori</th>
                                <th>Merk & Model</th>
                                <th>Spesifikasi</th>
                                <th>Status</th>
                                <th>Garansi s/d</th>
                                <th>Tgl Pembelian</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${allDevices.map(device => `
                                <tr>
                                    <td>${device.kode}</td>
                                    <td>${device.kategori}</td>
                                    <td>${device.merk}</td>
                                    <td>${device.spek || '-'}</td>
                                    <td><span class="badge" style="background:${getStatusColor(device.status)}">${device.status}</span></td>
                                    <td>${device.garansi || '-'}</td>
                                    <td>${device.tglBeli || '-'}</td>
                                    <td>${device.catatan || '-'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    ${allDevices.length === 0 ? '<div class="no-data">Belum ada data perangkat.</div>' : ''}
                </div>
            </div>
        </div>
    `;
    
    content.innerHTML = html;
    
    // Create charts after HTML is loaded
    setTimeout(() => {
        createStatusChart(statusCount);
        createCategoryChart(categoryCount);
    }, 100);
}

function createStatusChart(data) {
    const ctx = document.getElementById('statusChart');
    if (!ctx) return;
    
    const labels = Object.keys(data);
    const values = Object.values(data);
    const colors = ['#16a34a', '#dc2626', '#ea580c', '#6b7280', '#3b82f6'];
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors.slice(0, labels.length),
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function createCategoryChart(data) {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;
    
    const labels = Object.keys(data);
    const values = Object.values(data);
    const colors = ['#7c3aed', '#f97316', '#10b981', '#ef4444', '#3b82f6', '#8b5cf6', '#ec489a'];
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Perangkat',
                data: values,
                backgroundColor: '#7c3aed',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
}

function printReport() {
    window.print();
}

function exportToExcel() {
    const table = document.getElementById('reportTable');
    if (!table) return;
    
    let html = table.outerHTML;
    const blob = new Blob([html], { type: 'application/vnd.ms-excel' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.href = url;
    link.download = `laporan_inventaris_${new Date().toISOString().slice(0,10)}.xls`;
    link.click();
    URL.revokeObjectURL(url);
}

// Fungsi login
function togglePassword() {
    const pwd = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        pwd.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function handleLogin(event) {
    event.preventDefault();
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    
    if (username === 'admin' && password === 'admin123') {
        currentUser = 'admin';
        document.getElementById('loginPage').classList.add('hidden');
        document.getElementById('dashboardPage').classList.remove('hidden');
        document.getElementById('staffDashboardPage').classList.add('hidden');
        loadMenus();
    } else if (username === 'staff' && password === 'staff123') {
        currentUser = 'staff';
        document.getElementById('loginPage').classList.add('hidden');
        document.getElementById('dashboardPage').classList.add('hidden');
        document.getElementById('staffDashboardPage').classList.remove('hidden');
        loadReportPage();
    } else {
        document.getElementById('loginError').style.display = 'block';
    }
}

function logout() {
    if (confirm('Logout?')) {
        document.getElementById('dashboardPage').classList.add('hidden');
        document.getElementById('staffDashboardPage').classList.add('hidden');
        document.getElementById('loginPage').classList.remove('hidden');
        document.getElementById('loginForm').reset();
        document.getElementById('loginError').style.display = 'none';
        customMenus = [];
        allMenus = [];
        dataStore = {};
        kategoriOptions = {};
        currentPage = null;
        currentUser = null;
    }
}

// Initial load
if (allMenus.length === 0 && document.getElementById('dashboardPage')) {
    // Do nothing, wait for login
}