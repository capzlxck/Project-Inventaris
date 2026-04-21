// Data Structure
        let allDevices = [];
        let currentUser = null;
        let pendingRequests = [];
        let currentAdminView = 'daftar';
        let itemToDelete = null;
        let filterKeyword = '';
        let filterKeadaan = 'Semua';
        
        let staffCurrentTab = 'pengajuan';
        let staffSearchValue = '';
        let staffKeadaanValue = 'Semua';

        let pemimpinAllDevices = [];
        let pemimpinFilterTimeout = null;

        const API_URL = 'api.php';
        let useDummyData = false; // Gunakan database sungguhan

        async function fetchAPI(action, method = 'GET', data = null) {
            if (useDummyData) {
                return handleDummyAPI(action, method, data);
            }
            
            try {
                let url = `${API_URL}?action=${action}`;
                if (method === 'GET' && data) {
                    const params = new URLSearchParams(data).toString();
                    url += `&${params}`;
                }
                const options = { method: method, headers: { 'Content-Type': 'application/json' } };
                if (data && method !== 'GET') options.body = JSON.stringify(data);
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                console.error('Error:', error);
                return { success: false, error: error.message };
            }
        }

        function handleDummyAPI(action, method, data) {
            return Promise.resolve({ success: false, error: 'Dummy data disabled' });
        }

        async function loadAllDevices() {
            const result = await fetchAPI('getAllDevices');
            if (Array.isArray(result)) {
                allDevices = result;
            } else {
                allDevices = [];
            }
            if (currentUser === 'admin') {
                if (currentAdminView === 'daftar') renderDaftarBarang();
                else if (currentAdminView === 'verifikasi') renderVerifikasiPage();
            }
        }

        async function loadPendingRequests() {
            const result = await fetchAPI('getPermintaan', 'GET', { status: 'pending' });
            if (Array.isArray(result)) {
                pendingRequests = result;
            } else {
                pendingRequests = [];
            }
            updateVerifikasiBadge();
            if (currentUser === 'admin' && currentAdminView === 'verifikasi') {
                renderVerifikasiPage();
            }
        }

        function updateVerifikasiBadge() {
            const badge = document.getElementById('verifBadge');
            if (badge) {
                const count = pendingRequests.length;
                if (count > 0) {
                    badge.style.display = 'inline-block';
                    badge.innerText = count;
                } else {
                    badge.style.display = 'none';
                }
            }
        }

        function renderDaftarBarang() {
            const filtered = filterDevices();
            const baikCount = filtered.filter(i => i.keadaan === 'Baik').length;
            const rusakCount = filtered.filter(i => i.keadaan === 'Rusak').length;
            
            const html = `
                <div class="header">
                    <h1><i class="fas fa-boxes"></i> Daftar Semua Barang</h1>
                    <button class="btn-primary" onclick="bukaModalTambah()"><i class="fas fa-plus"></i> Tambah Perangkat</button>
                </div>
                <div class="filter-bar">
                    <div class="search-group"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Cari kode, nama, merk, type..." onkeyup="onFilterChange()"></div>
                    <div class="filter-select"><label>Keadaan:</label><select id="keadaanFilter" onchange="onFilterChange()"><option value="Semua">Semua</option><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select></div>
                    <span class="badge-filter" id="resultCount">${filtered.length} perangkat</span>
                </div>
                <div class="stats">
                    <div class="card total-card"><h4>Total</h4><h2>${filtered.length}</h2><p>Hasil filter</p></div>
                    <div class="card"><h4>Baik</h4><h2>${baikCount}</h2><p>Siap digunakan</p></div>
                    <div class="card"><h4>Rusak</h4><h2>${rusakCount}</h2><p>Perlu perbaikan</p></div>
                </div>
                <div class="table-box">
                    <table>
                        <thead><tr><th>No</th><th>Nama Barang</th><th>Kode</th><th>Merk</th><th>Type</th><th>Jumlah</th><th>Keadaan</th><th>Sumber</th><th>Tahun</th><th>Aksi</th></tr></thead>
                        <tbody id="tableBody">${filtered.map((item, idx) => `
                            <tr>
                                <td>${idx+1}</td>
                                <td>${escapeHtml(item.namaBarang)}</td>
                                <td>${escapeHtml(item.kode)}</td>
                                <td>${escapeHtml(item.merk)}</td>
                                <td>${escapeHtml(item.type)}</td>
                                <td>${item.jumlah}</td>
                                <td><span class="badge ${item.keadaan === 'Baik' ? 'baik' : 'rusak'}">${item.keadaan}</span></td>
                                <td>${escapeHtml(item.sumber)}</td>
                                <td>${item.tahun || '-'}</td>
                                <td class="aksi-icons"><i class="fas fa-edit" onclick="editPerangkat('${item.kode}')"></i><i class="fas fa-trash-alt" onclick="bukaModalHapus('${item.kode}')"></i></td>
                            </tr>
                        `).join('')}</tbody>
                    </table>
                    ${filtered.length === 0 ? '<div class="no-data"><i class="fas fa-database"></i> Belum ada data perangkat. Silakan tambah perangkat baru.</div>' : ''}
                </div>
            `;
            document.getElementById('main-content').innerHTML = html;
            if(document.getElementById('searchInput')) document.getElementById('searchInput').value = filterKeyword;
            if(document.getElementById('keadaanFilter')) document.getElementById('keadaanFilter').value = filterKeadaan;
        }

        function renderVerifikasiPage() {
            const html = `
                <div class="header">
                    <h1><i class="fas fa-clipboard-list"></i> Verifikasi Permintaan Barang</h1>
                    <button class="btn-primary" onclick="loadPendingRequests()"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>
                <div class="table-box">
                    <table>
                        <thead>
                            <tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Merk</th><th>Type</th><th>Jumlah</th><th>Keadaan</th><th>Sumber</th><th>Tahun</th><th>Catatan</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            ${pendingRequests.map((req, idx) => `
                                <tr>
                                    <td>${idx+1}</td>
                                    <td>${escapeHtml(req.kode)}</td>
                                    <td>${escapeHtml(req.nama_barang)}</td>
                                    <td>${escapeHtml(req.merk)}</td>
                                    <td>${escapeHtml(req.type)}</td>
                                    <td>${req.jumlah}</td>
                                    <td><span class="badge ${req.keadaan === 'Baik' ? 'baik' : 'rusak'}">${req.keadaan}</span></td>
                                    <td>${escapeHtml(req.sumber)}</td>
                                    <td>${req.tahun || '-'}</td>
                                    <td>${escapeHtml(req.catatan) || '-'}</td>
                                    <td><span class="badge pending">Pending</span></td>
                                    <td>
                                        <button class="btn-success" onclick="terimaPermintaan(${req.id})"><i class="fas fa-check"></i> Terima</button>
                                        <button class="btn-danger" onclick="tolakPermintaan(${req.id})"><i class="fas fa-times"></i> Tolak</button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    ${pendingRequests.length === 0 ? '<div class="no-data"><i class="fas fa-inbox"></i> Belum ada permintaan yang menunggu verifikasi.</div>' : ''}
                </div>
            `;
            document.getElementById('main-content').innerHTML = html;
        }

        function filterDevices() {
            return allDevices.filter(d => {
                const matchSearch = !filterKeyword || 
                    (d.namaBarang && d.namaBarang.toLowerCase().includes(filterKeyword)) ||
                    (d.kode && d.kode.toLowerCase().includes(filterKeyword)) ||
                    (d.merk && d.merk.toLowerCase().includes(filterKeyword)) ||
                    (d.type && d.type.toLowerCase().includes(filterKeyword));
                const matchKeadaan = filterKeadaan === 'Semua' || d.keadaan === filterKeadaan;
                return matchSearch && matchKeadaan;
            });
        }

        function onFilterChange() {
            filterKeyword = document.getElementById('searchInput')?.value.toLowerCase() || '';
            filterKeadaan = document.getElementById('keadaanFilter')?.value || 'Semua';
            renderDaftarBarang();
        }

        function showDaftarBarang() {
            currentAdminView = 'daftar';
            document.getElementById('navDaftar').classList.add('active');
            document.getElementById('navVerifikasi').classList.remove('active');
            renderDaftarBarang();
        }

        function showVerifikasiPage() {
            currentAdminView = 'verifikasi';
            document.getElementById('navVerifikasi').classList.add('active');
            document.getElementById('navDaftar').classList.remove('active');
            loadPendingRequests().then(() => renderVerifikasiPage());
        }

        async function terimaPermintaan(id) {
            if (confirm('Terima permintaan ini?')) {
                const result = await fetchAPI('terimaPermintaan', 'POST', { id: id });
                if(result.success) {
                    alert('Permintaan diterima! Barang telah ditambahkan ke inventaris.');
                    await loadPendingRequests();
                    await loadAllDevices();
                    if (currentAdminView === 'verifikasi') renderVerifikasiPage();
                    if (currentUser === 'staff') loadStaffDashboard();
                } else {
                    alert('Error: ' + result.error);
                }
            }
        }

        async function tolakPermintaan(id) {
            if (confirm('Tolak permintaan ini?')) {
                const result = await fetchAPI('tolakPermintaan', 'POST', { id: id });
                if(result.success) {
                    alert('Permintaan ditolak');
                    await loadPendingRequests();
                    if (currentAdminView === 'verifikasi') renderVerifikasiPage();
                } else {
                    alert('Error: ' + result.error);
                }
            }
        }

        function bukaModalTambah() { document.getElementById('modalTitle').innerText = 'Tambah Perangkat'; document.getElementById('editId').value = ''; ['adminKode','adminNama','adminMerk','adminType','adminSumber','adminTahun'].forEach(id => document.getElementById(id).value = ''); document.getElementById('adminJumlah').value = '1'; document.getElementById('adminKeadaan').value = ''; document.getElementById('modalTambah').style.display = 'flex'; }
        function tutupModal() { document.getElementById('modalTambah').style.display = 'none'; }
        function tutupModalPermintaan() { document.getElementById('modalTambahPermintaan').style.display = 'none'; document.getElementById('editPendingIndex').value = ''; }

        async function editPerangkat(kode) {
            const item = allDevices.find(d => d.kode === kode);
            if(!item) return;
            document.getElementById('modalTitle').innerText = 'Edit Perangkat';
            document.getElementById('editId').value = item.kode;
            document.getElementById('adminKode').value = item.kode;
            document.getElementById('adminNama').value = item.namaBarang;
            document.getElementById('adminMerk').value = item.merk;
            document.getElementById('adminType').value = item.type;
            document.getElementById('adminJumlah').value = item.jumlah;
            document.getElementById('adminSumber').value = item.sumber;
            document.getElementById('adminTahun').value = item.tahun || '';
            document.getElementById('adminKeadaan').value = item.keadaan;
            document.getElementById('modalTambah').style.display = 'flex';
        }

        async function simpanPerangkat() {
            const kodeEdit = document.getElementById('editId').value;
            const kode = document.getElementById('adminKode').value.trim();
            const namaBarang = document.getElementById('adminNama').value.trim();
            const merk = document.getElementById('adminMerk').value.trim();
            const type = document.getElementById('adminType').value.trim();
            const jumlah = parseInt(document.getElementById('adminJumlah').value) || 1;
            const keadaan = document.getElementById('adminKeadaan').value;
            const sumber = document.getElementById('adminSumber').value.trim();
            const tahun = document.getElementById('adminTahun').value.trim() || null;
            if(!kode || !namaBarang || !merk || !type || !keadaan || !sumber){ alert('Lengkapi data!'); return; }
            
            const data = { kode, namaBarang, merk, type, jumlah, keadaan, sumber, tahun };
            let result;
            if(kodeEdit) { data.old_kode = kodeEdit; result = await fetchAPI('updateDeviceGlobal', 'POST', data); }
            else { result = await fetchAPI('addDeviceGlobal', 'POST', data); }
            
            if(result && result.success) { 
                await loadAllDevices(); 
                tutupModal(); 
                alert(result.message || 'Perangkat berhasil disimpan'); 
                if(currentUser === 'staff') loadStaffDashboard(); 
                if(currentUser === 'pemimpin') loadPemimpinPage(); 
            } else { alert('Error: ' + (result?.error || 'Gagal menyimpan data')); }
        }

        function bukaModalHapus(kode) { itemToDelete = kode; document.getElementById('hapusMessage').innerText = 'Hapus item ini?'; document.getElementById('modalHapus').style.display = 'flex'; }
        function tutupModalHapus() { document.getElementById('modalHapus').style.display = 'none'; itemToDelete = null; }
        async function konfirmasiHapus() {
            if(itemToDelete) {
                const result = await fetchAPI('deleteDeviceGlobal', 'POST', { kode: itemToDelete });
                if(result.success) { 
                    await loadAllDevices(); 
                    alert('Perangkat dihapus');
                    if(currentUser === 'staff') loadStaffDashboard(); 
                    if(currentUser === 'pemimpin') loadPemimpinPage(); 
                } else { alert('Error: ' + result.error); }
            }
            tutupModalHapus();
        }

        // Staff Functions
        async function loadStaffDashboard() {
            await loadAllDevices();
            await loadPendingRequests();
            const html = `
                <div class="report-container">
                    <div class="report-header"><h2><i class="fas fa-box-open"></i> Dashboard Staff</h2><p>Silahkan pilih menu di bawah ini</p></div>
                    <div class="staff-tabs">
                        <button class="staff-tab ${staffCurrentTab === 'pengajuan' ? 'active' : ''}" onclick="switchStaffTab('pengajuan')"><i class="fas fa-paper-plane"></i> Pengajuan Barang</button>
                        <button class="staff-tab ${staffCurrentTab === 'list' ? 'active' : ''}" onclick="switchStaffTab('list')"><i class="fas fa-list"></i> Daftar Semua Barang</button>
                    </div>
                    ${staffCurrentTab === 'pengajuan' ? `
                    <div style="text-align:center;padding:30px;background:#f8fafc;border-radius:20px;margin-bottom:20px;">
                        <i class="fas fa-plus-circle" style="font-size:3rem;color:#1a2a4f;"></i>
                        <h3 style="margin:15px 0;">Ajukan Barang Baru</h3>
                        <button class="btn-primary" onclick="bukaModalPermintaan()"><i class="fas fa-paper-plane"></i> Buat Pengajuan Baru</button>
                    </div>
                    ${pendingRequests.filter(r => r.status === 'pending').length ? `<div class="report-container"><div class="report-header"><h2><i class="fas fa-history"></i> Riwayat Pengajuan</h2></div><div class="table-box"><table><thead><tr><th>No</th><th>Kode</th><th>Nama</th><th>Merk</th><th>Type</th><th>Jumlah</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>${pendingRequests.filter(r => r.status === 'pending').map((req,idx)=>`<tr><td>${idx+1}</td><td>${escapeHtml(req.kode)}</td><td>${escapeHtml(req.nama_barang)}</td><td>${escapeHtml(req.merk)}</td><td>${escapeHtml(req.type)}</td><td>${req.jumlah}</td><td><span class="badge pending">Pending</span></td><td>${req.tanggal_diajukan || '-'}</td><td class="aksi-icons"><button class="btn-icon btn-edit" onclick="editPendingRequest(${req.id})"><i class="fas fa-edit"></i></button><button class="btn-icon btn-delete" onclick="hapusPendingRequest(${req.id})"><i class="fas fa-trash-alt"></i></button></td></tr>`).join('')}</tbody></table></div></div>` : '<div class="no-data">Belum ada pengajuan</div>'}
                    ` : `
                    <div class="staff-filter-bar">
                        <div class="staff-search-group"><i class="fas fa-search"></i><input type="text" id="staffSearchInput" placeholder="Cari..." oninput="onStaffSearchInput()"></div>
                        <div class="filter-select"><label>Keadaan:</label><select id="staffKeadaanFilter" onchange="onStaffKeadaanChange()"><option value="Semua">Semua</option><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select></div>
                        <button onclick="resetStaffFilter()" style="background:#e2e8f0;border:none;padding:8px 18px;border-radius:30px;cursor:pointer;"><i class="fas fa-undo-alt"></i> Reset</button>
                        <span id="staffFilterInfo">Total ${allDevices.length} data</span>
                    </div>
                    <div class="table-box"><table><thead><tr><th>No</th><th>Nama Barang</th><th>Kode</th><th>Merk</th><th>Type</th><th>Jumlah</th><th>Keadaan</th><th>Sumber</th><th>Tahun</th></tr></thead><tbody id="staffListBody">${allDevices.map((d,i)=>`<tr><td>${i+1}</td><td>${escapeHtml(d.namaBarang)}</td><td>${escapeHtml(d.kode)}</td><td>${escapeHtml(d.merk)}</td><td>${escapeHtml(d.type)}</td><td>${d.jumlah}</td><td><span class="badge ${d.keadaan==='Baik'?'baik':'rusak'}">${d.keadaan}</span></td><td>${escapeHtml(d.sumber)}</td><td>${d.tahun||'-'}</td></tr>`).join('')}</tbody></table></div>`}
                </div>
            `;
            document.getElementById('staffContent').innerHTML = html;
            if(staffCurrentTab === 'list') applyStaffFilter();
        }

        function applyStaffFilter() {
            let filtered = allDevices.filter(d => {
                const matchSearch = !staffSearchValue || 
                    (d.namaBarang && d.namaBarang.toLowerCase().includes(staffSearchValue)) ||
                    (d.kode && d.kode.toLowerCase().includes(staffSearchValue));
                const matchKeadaan = staffKeadaanValue === 'Semua' || d.keadaan === staffKeadaanValue;
                return matchSearch && matchKeadaan;
            });
            const tbody = document.getElementById('staffListBody');
            if(tbody) tbody.innerHTML = filtered.map((d,i)=>`<tr><td>${i+1}</td><td>${escapeHtml(d.namaBarang)}</td><td>${escapeHtml(d.kode)}</td><td>${escapeHtml(d.merk)}</td><td>${escapeHtml(d.type)}</td><td>${d.jumlah}</td><td><span class="badge ${d.keadaan==='Baik'?'baik':'rusak'}">${d.keadaan}</span></td><td>${escapeHtml(d.sumber)}</td><td>${d.tahun||'-'}</td></tr>`).join('');
            const info = document.getElementById('staffFilterInfo');
            if(info) info.innerText = `Menampilkan ${filtered.length} dari ${allDevices.length} data`;
        }

        function onStaffSearchInput() { staffSearchValue = document.getElementById('staffSearchInput')?.value.toLowerCase() || ''; applyStaffFilter(); }
        function onStaffKeadaanChange() { staffKeadaanValue = document.getElementById('staffKeadaanFilter')?.value || 'Semua'; applyStaffFilter(); }
        function resetStaffFilter() { staffSearchValue = ''; staffKeadaanValue = 'Semua'; const s = document.getElementById('staffSearchInput'); if(s) s.value = ''; const k = document.getElementById('staffKeadaanFilter'); if(k) k.value = 'Semua'; applyStaffFilter(); }
        function switchStaffTab(tab) { staffCurrentTab = tab; loadStaffDashboard(); }
        
        function bukaModalPermintaan(editId = null) {
            if (editId !== null) {
                const req = pendingRequests.find(r => r.id === editId);
                if(req) {
                    document.getElementById('editPendingIndex').value = req.id;
                    document.getElementById('modalTitleStaff').innerText = 'Edit Permintaan Barang';
                    document.getElementById('staffKode').value = req.kode;
                    document.getElementById('staffNama').value = req.nama_barang;
                    document.getElementById('staffMerk').value = req.merk;
                    document.getElementById('staffType').value = req.type;
                    document.getElementById('staffJumlah').value = req.jumlah;
                    document.getElementById('staffSumber').value = req.sumber;
                    document.getElementById('staffTahun').value = req.tahun || '';
                    document.getElementById('staffCatatan').value = req.catatan || '';
                    document.getElementById('staffKeadaan').value = req.keadaan;
                }
            } else {
                document.getElementById('editPendingIndex').value = '';
                document.getElementById('modalTitleStaff').innerText = 'Tambah Permintaan Barang';
                ['staffKode','staffNama','staffMerk','staffType','staffSumber','staffTahun','staffCatatan'].forEach(id => document.getElementById(id).value = '');
                document.getElementById('staffJumlah').value = '1';
                document.getElementById('staffKeadaan').value = '';
            }
            document.getElementById('modalTambahPermintaan').style.display = 'flex';
        }

        async function simpanPermintaan() {
            const editId = document.getElementById('editPendingIndex').value;
            const kode = document.getElementById('staffKode').value.trim();
            const namaBarang = document.getElementById('staffNama').value.trim();
            const merk = document.getElementById('staffMerk').value.trim();
            const type = document.getElementById('staffType').value.trim();
            const jumlah = parseInt(document.getElementById('staffJumlah').value) || 1;
            const keadaan = document.getElementById('staffKeadaan').value;
            const sumber = document.getElementById('staffSumber').value.trim();
            const tahun = document.getElementById('staffTahun').value.trim() || null;
            const catatan = document.getElementById('staffCatatan').value.trim() || '';
            if(!kode||!namaBarang||!merk||!type||!keadaan||!sumber){ alert('Lengkapi data!'); return; }
            
            const data = { kode, namaBarang, merk, type, jumlah, keadaan, sumber, tahun, catatan };
            
            let result;
            if (editId) {
                data.id = parseInt(editId);
                result = await fetchAPI('updatePermintaan', 'POST', data);
            } else {
                result = await fetchAPI('addPermintaan', 'POST', data);
            }
            
            if(result.success) {
                await loadPendingRequests();
                await loadStaffDashboard();
                alert(result.message || 'Permintaan berhasil disimpan!');
            } else {
                alert('Error: ' + result.error);
            }
            tutupModalPermintaan();
        }

        function editPendingRequest(id) { bukaModalPermintaan(id); }
        async function hapusPendingRequest(id) { 
            if (confirm('Hapus permintaan ini?')) {
                const result = await fetchAPI('deletePermintaan', 'POST', { id: id });
                if(result.success) {
                    await loadPendingRequests();
                    await loadStaffDashboard();
                    alert('Permintaan dihapus');
                } else {
                    alert('Error: ' + result.error);
                }
            }
        }

        // Pemimpin Functions
        async function loadPemimpinPage() {
            await loadAllDevices();
            pemimpinAllDevices = [...allDevices];
            renderPemimpinContent(pemimpinAllDevices);
        }

        function renderPemimpinContent(devices) {
            const total = devices.length;
            const baik = devices.filter(d => d.keadaan === 'Baik').length;
            const rusak = devices.filter(d => d.keadaan === 'Rusak').length;
            const tahunMap = new Map();
            devices.forEach(d => { if(d.tahun) tahunMap.set(d.tahun, (tahunMap.get(d.tahun)||0)+1); });
            const tahunData = Array.from(tahunMap.entries()).sort((a,b)=>a[0]-b[0]);
            
            const html = `
                <div class="print-dashboard">
                    <div class="report-container">
                        <div class="report-header"><h2><i class="fas fa-chart-line"></i> Dashboard Laporan Inventaris</h2><p>Periode: ${new Date().toLocaleDateString('id-ID')}</p></div>
                        <div class="stats">
                            <div class="card total-card"><h4>Total Perangkat</h4><h2>${total}</h2></div>
                            <div class="card"><h4>Baik</h4><h2>${baik}</h2></div>
                            <div class="card"><h4>Rusak</h4><h2>${rusak}</h2></div>
                        </div>
                        <div class="chart-grid">
                            <div class="chart-card"><h3>Distribusi Keadaan</h3><canvas id="statusChartP"></canvas></div>
                            <div class="chart-card"><h3>Distribusi per Tahun</h3><canvas id="tahunChartP"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="print-detail">
                    <div class="report-container">
                        <div class="report-header"><h2><i class="fas fa-table"></i> Laporan Detail Perangkat</h2></div>
                        <div class="pemimpin-filter-bar no-print">
                            <select id="pemimpinKeadaanFilter" onchange="applyPemimpinFilter()"><option value="Semua">Semua Keadaan</option><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select>
                            <input type="text" id="pemimpinSearchInput" placeholder="Cari..." oninput="filterPemimpinDebounced()">
                            <button onclick="resetPemimpinFilter()" style="padding:8px 16px;border-radius:8px;background:#e2e8f0;border:none;cursor:pointer;">Reset</button>
                            <span id="pemimpinFilterInfo">Total ${devices.length} data</span>
                        </div>
                        <div class="report-actions no-print">
                            <button class="btn-primary" onclick="printPemimpinReport()" style="background:#10b981;"><i class="fas fa-print"></i> Cetak Report</button>
                            <button class="btn-primary" onclick="exportToExcel()" style="background:#f59e0b;"><i class="fas fa-file-excel"></i> Export Excel</button>
                        </div>
                        <div class="table-box">
                            <table id="reportTable"><thead><tr><th>No</th><th>Nama Barang</th><th>Kode</th><th>Merk</th><th>Type</th><th>Jumlah</th><th>Keadaan</th><th>Sumber</th><th>Tahun</th></tr></thead>
                            <tbody id="pemimpinTableBody">${devices.map((d,i)=>`<tr><td>${i+1}</td><td>${escapeHtml(d.namaBarang)}</td><td>${escapeHtml(d.kode)}</td><td>${escapeHtml(d.merk)}</td><td>${escapeHtml(d.type)}</td><td>${d.jumlah}</td><td><span class="badge ${d.keadaan==='Baik'?'baik':'rusak'}">${d.keadaan}</span></td><td>${escapeHtml(d.sumber)}</td><td>${d.tahun||'-'}</td></tr>`).join('')}</tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('pemimpinContent').innerHTML = html;
            setTimeout(() => {
                const ctx = document.getElementById('statusChartP');
                if(ctx && (baik > 0 || rusak > 0)) new Chart(ctx, { type:'doughnut', data:{ labels:['Baik','Rusak'], datasets:[{ data:[baik,rusak], backgroundColor:['#10b981','#ef4444'] }] }, options:{ responsive: true, maintainAspectRatio: true } });
                const ctx2 = document.getElementById('tahunChartP');
                if(ctx2 && tahunData.length) new Chart(ctx2, { type:'bar', data:{ labels:tahunData.map(t=>t[0]), datasets:[{ label:'Jumlah', data:tahunData.map(t=>t[1]), backgroundColor:'#1a2a4f', borderRadius:8 }] }, options:{ responsive: true, maintainAspectRatio: true } });
            }, 50);
        }

        function printPemimpinReport() { window.print(); }
        function applyPemimpinFilter() {
            const search = document.getElementById('pemimpinSearchInput')?.value.toLowerCase() || '';
            const keadaan = document.getElementById('pemimpinKeadaanFilter')?.value || 'Semua';
            let filtered = pemimpinAllDevices.filter(d => (!search || (d.namaBarang?.toLowerCase().includes(search) || d.kode?.toLowerCase().includes(search) || d.merk?.toLowerCase().includes(search))) && (keadaan === 'Semua' || d.keadaan === keadaan));
            const tbody = document.getElementById('pemimpinTableBody');
            if(tbody) tbody.innerHTML = filtered.map((d,i)=>`<tr><td>${i+1}</td><td>${escapeHtml(d.namaBarang)}</td><td>${escapeHtml(d.kode)}</td><td>${escapeHtml(d.merk)}</td><td>${escapeHtml(d.type)}</td><td>${d.jumlah}</td><td><span class="badge ${d.keadaan==='Baik'?'baik':'rusak'}">${d.keadaan}</span></td><td>${escapeHtml(d.sumber)}</td><td>${d.tahun||'-'}</td></tr>`).join('');
            const info = document.getElementById('pemimpinFilterInfo');
            if(info) info.innerText = `Menampilkan ${filtered.length} dari ${pemimpinAllDevices.length} data`;
        }
        function filterPemimpinDebounced() { if(pemimpinFilterTimeout) clearTimeout(pemimpinFilterTimeout); pemimpinFilterTimeout = setTimeout(applyPemimpinFilter, 300); }
        function resetPemimpinFilter() { const s = document.getElementById('pemimpinSearchInput'); if(s) s.value = ''; const k = document.getElementById('pemimpinKeadaanFilter'); if(k) k.value = 'Semua'; applyPemimpinFilter(); }
        function exportToExcel() { const table = document.getElementById('reportTable'); if(!table) return; const blob = new Blob([table.outerHTML], {type:'application/vnd.ms-excel'}); const link = document.createElement('a'); link.href = URL.createObjectURL(blob); link.download = `laporan_${new Date().toISOString().slice(0,10)}.xls`; link.click(); URL.revokeObjectURL(link.href); }

        function togglePassword() { const pwd = document.getElementById('password'); const icon = document.getElementById('toggleIcon'); if(pwd.type==='password') { pwd.type='text'; icon.classList.replace('fa-eye','fa-eye-slash'); } else { pwd.type='password'; icon.classList.replace('fa-eye-slash','fa-eye'); } }
        
        function handleLogin(e) {
            e.preventDefault();
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            fetchAPI('login', 'POST', { username, password }).then(result => {
                if(result.success) {
                    currentUser = result.user.role;
                    document.getElementById('loginPage').classList.add('hidden');
                    if(currentUser === 'admin') {
                        document.getElementById('dashboardPage').classList.remove('hidden');
                        document.getElementById('staffDashboardPage').classList.add('hidden');
                        document.getElementById('pemimpinDashboardPage').classList.add('hidden');
                        loadAllDevices().then(() => showDaftarBarang());
                        loadPendingRequests();
                    } else if(currentUser === 'pemimpin') {
                        document.getElementById('pemimpinDashboardPage').classList.remove('hidden');
                        document.getElementById('dashboardPage').classList.add('hidden');
                        document.getElementById('staffDashboardPage').classList.add('hidden');
                        loadAllDevices().then(() => loadPemimpinPage());
                    } else if(currentUser === 'staff') {
                        document.getElementById('staffDashboardPage').classList.remove('hidden');
                        document.getElementById('dashboardPage').classList.add('hidden');
                        document.getElementById('pemimpinDashboardPage').classList.add('hidden');
                        loadAllDevices().then(() => loadStaffDashboard());
                        loadPendingRequests();
                    }
                } else { 
                    document.getElementById('loginError').style.display = 'block';
                    setTimeout(() => {
                        document.getElementById('loginError').style.display = 'none';
                    }, 3000);
                }
            });
        }

        function logout() {
            if(confirm('Logout?')) {
                document.querySelectorAll('#dashboardPage, #staffDashboardPage, #pemimpinDashboardPage').forEach(el => el.classList.add('hidden'));
                document.getElementById('loginPage').classList.remove('hidden');
                document.getElementById('loginForm').reset();
                document.getElementById('loginError').style.display = 'none';
                currentUser = null;
                pendingRequests = [];
                allDevices = [];
            }
        }
        function escapeHtml(str) { if(!str) return '-'; return str.replace(/[&<>]/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;' }[m])); }