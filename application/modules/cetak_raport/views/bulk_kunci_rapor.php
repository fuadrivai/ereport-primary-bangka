<style>
    .bulk-lock-card { max-width: 760px; margin: 20px auto; padding: 32px; border-radius: 16px; }
    .bulk-lock-card [hidden] { display: none !important; }
    .bulk-lock-heading { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
    .bulk-lock-icon { display: flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 16px; background: #e0e7ff; color: #4f46e5; font-size: 24px; flex-shrink: 0; }
    .bulk-lock-heading h3 { margin: 0 0 5px; font-weight: 700; }
    .bulk-lock-heading p, .bulk-lock-note { color: #64748b; margin: 0; }
    .bulk-lock-progress { height: 12px; margin: 20px 0 10px; background: #e2e8f0; border-radius: 8px; overflow: hidden; }
    .bulk-lock-progress-bar { height: 100%; width: 0; background: #4f46e5; transition: width .3s ease; }
    .bulk-lock-summary { display: flex; flex-wrap: wrap; gap: 10px; margin: 24px 0; }
    .bulk-lock-stat { flex: 1 1 130px; padding: 14px; background: #f8fafc; border-radius: 10px; }
    .bulk-lock-stat strong { display: block; font-size: 22px; color: #1e293b; }
    .bulk-lock-stat span { color: #64748b; font-size: 12px; }
    .bulk-lock-errors { margin: 16px 0; padding: 14px 18px; border-radius: 10px; background: #fff7ed; color: #9a3412; }
    .bulk-lock-errors ul { margin: 8px 0 0; padding-left: 20px; }
    .bulk-lock-spinner { display: inline-block; width: 16px; height: 16px; margin-right: 7px; border: 2px solid #c7d2fe; border-top-color: #4f46e5; border-radius: 50%; vertical-align: -3px; animation: bulk-lock-spin .8s linear infinite; }
    @keyframes bulk-lock-spin { to { transform: rotate(360deg); } }
    @media (max-width: 600px) { .bulk-lock-card { padding: 20px; } }
</style>

<div class="card bulk-lock-card">
    <div class="bulk-lock-heading">
        <div class="bulk-lock-icon"><i class="fa fa-lock" aria-hidden="true"></i></div>
        <div>
            <h3 id="bulk-title">Menyiapkan penguncian rapor</h3>
            <p>Kelas <?= html_escape($kelas_bulk['nama']); ?> &middot; Semester <?= html_escape($tasm_bulk); ?></p>
        </div>
    </div>

    <p id="bulk-status" role="status" aria-live="polite"><span class="bulk-lock-spinner" aria-hidden="true"></span>Menyiapkan data siswa...</p>
    <div class="bulk-lock-progress" role="progressbar" aria-label="Progres penguncian rapor" aria-valuemin="0" aria-valuemax="<?= count($siswa_bulk); ?>" aria-valuenow="0" id="bulk-progress">
        <div class="bulk-lock-progress-bar" id="bulk-progress-bar"></div>
    </div>
    <p class="bulk-lock-note" id="bulk-count">0 / <?= count($siswa_bulk); ?> siswa diproses</p>

    <div class="bulk-lock-summary">
        <div class="bulk-lock-stat"><strong id="bulk-locked">0</strong><span>Baru dikunci</span></div>
        <div class="bulk-lock-stat"><strong id="bulk-existing">0</strong><span>Sudah terkunci</span></div>
        <div class="bulk-lock-stat"><strong id="bulk-failed">0</strong><span>Perlu diperiksa</span></div>
    </div>
    <div class="bulk-lock-errors" id="bulk-errors" hidden>
        <strong>Perlu perhatian</strong>
        <ul id="bulk-error-list"></ul>
    </div>
    <p class="bulk-lock-note" id="bulk-note">Jangan tutup atau muat ulang halaman selama proses berjalan.</p>
    <p style="margin-top: 24px;"><a href="<?= site_url('view_ledger'); ?>" class="btn btn-primary" id="bulk-back" hidden>Kembali ke Ledger</a></p>
    <noscript><div class="alert alert-warning">Aktifkan JavaScript untuk menjalankan penguncian rapor massal.</div></noscript>
</div>

<script>
(function () {
    var students = <?= json_encode($siswa_bulk, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var url = <?= json_encode(site_url('cetak_raport/bulk_kunci_rapor/' . $kelas_bulk['id'] . '/' . $tasm_bulk), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var counts = { locked: 0, already_locked: 0, failed: 0 };
    var index = 0;
    var status = document.getElementById('bulk-status');

    function finish() {
        document.getElementById('bulk-title').textContent = students.length === 0 ? 'Tidak ada siswa' : (counts.failed ? 'Proses selesai dengan catatan' : 'Penguncian rapor selesai');
        status.textContent = students.length === 0 ? 'Tidak ada siswa di kelas ini untuk periode yang dipilih.' : 'Seluruh siswa telah diproses.';
        document.getElementById('bulk-note').textContent = counts.failed ? 'Periksa catatan di atas sebelum mengulangi proses.' : 'Anda dapat kembali ke halaman ledger.';
        document.getElementById('bulk-back').hidden = false;
    }

    function recordError(student, message) {
        counts.failed++;
        var item = document.createElement('li');
        item.textContent = student.nama + ': ' + message;
        document.getElementById('bulk-error-list').appendChild(item);
        document.getElementById('bulk-errors').hidden = false;
    }

    function next() {
        if (index >= students.length) {
            finish();
            return;
        }
        var student = students[index];
        document.getElementById('bulk-title').textContent = 'Mengunci rapor';
        status.textContent = '';
        var spinner = document.createElement('span');
        spinner.className = 'bulk-lock-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        status.appendChild(spinner);
        status.appendChild(document.createTextNode('Memproses ' + student.nama + '...'));

        var body = new URLSearchParams();
        body.append('id_siswa', student.id_siswa);
        fetch(url, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function (response) {
                if (!response.ok) throw new Error('request_failed');
                return response.json();
            })
            .then(function (result) {
                if (result.status === 'locked' || result.status === 'already_locked') {
                    counts[result.status]++;
                } else if (result.status === 'pdf_failed') {
                    recordError(student, 'Rapor terkunci, tetapi PDF gagal dibuat. Buka rapor untuk mencoba membuat PDF kembali.');
                } else if (result.status === 'lock_failed') {
                    recordError(student, 'Rapor gagal dikunci. Silakan coba lagi.');
                } else {
                    recordError(student, 'Hasil tidak dikenali. Periksa status rapor sebelum mencoba lagi.');
                }
            })
            .catch(function () {
                recordError(student, 'Hasil tidak dapat dipastikan. Periksa status rapor sebelum mencoba lagi.');
            })
            .then(function () {
                index++;
                document.getElementById('bulk-locked').textContent = counts.locked;
                document.getElementById('bulk-existing').textContent = counts.already_locked;
                document.getElementById('bulk-failed').textContent = counts.failed;
                document.getElementById('bulk-count').textContent = index + ' / ' + students.length + ' siswa diproses';
                document.getElementById('bulk-progress').setAttribute('aria-valuenow', index);
                document.getElementById('bulk-progress-bar').style.width = (index / students.length * 100) + '%';
                next();
            });
    }

    next();
}());
</script>
