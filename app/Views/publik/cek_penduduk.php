<?= $this->include('publik/partials/shell_start') ?>

<div class="pub-hero-sub">
    <div class="pub-container">
        <h1>Cek Identitas &amp; Status Kependudukan</h1>
        <p>Pastikan data kependudukan Anda tercatat aktif dan sesuai pada buku induk administrasi <?= esc($namaLengkap ?? '') ?>.</p>
        <div class="pub-quick-links">
            <a href="<?= site_url('cek-bansos') ?>" class="pub-quick-pill">Cek Bansos</a>
            <a href="<?= site_url('cek-penduduk') ?>" class="pub-quick-pill" style="background:#fff;color:#0f172a;">Cek Identitas Penduduk</a>
            <a href="<?= site_url('verifikasi-surat') ?>" class="pub-quick-pill">Verifikasi QR Surat</a>
        </div>
    </div>
</div>

<div class="pub-container">
    <div class="pub-card">
        <form action="<?= site_url('cek-penduduk') ?>" method="post">
            <?= csrf_field() ?>
            <div class="pub-grid-2">
                <div>
                    <label class="pub-label" for="nik">Nomor Induk Kependudukan (NIK - 16 Digit)</label>
                    <input type="text"
                           id="nik"
                           name="nik"
                           maxlength="16"
                           inputmode="numeric"
                           pattern="\d{16}"
                           class="pub-input"
                           placeholder="Masukkan 16 digit NIK"
                           value="<?= esc((string) ($inputNik ?? '')) ?>"
                           oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)"
                           required>
                </div>
                <div>
                    <label class="pub-label" for="no_kk">Nomor Kartu Keluarga (No. KK - 16 Digit)</label>
                    <input type="text"
                           id="no_kk"
                           name="no_kk"
                           maxlength="16"
                           inputmode="numeric"
                           pattern="\d{16}"
                           class="pub-input"
                           placeholder="Masukkan 16 digit Nomor KK"
                           value="<?= esc((string) ($inputKk ?? '')) ?>"
                           oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)"
                           required>
                </div>
            </div>

            <div style="margin-top:1.15rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
                <span style="font-size:0.82rem;color:#64748b;">
                    Data hanya ditampilkan apabila pasangan NIK dan Nomor KK cocok.
                </span>
                <button type="submit" class="pub-btn pub-btn-primary">Cek Identitas Penduduk</button>
            </div>
        </form>
    </div>

    <?php if (! empty($pesanError)): ?>
        <div class="pub-alert-err"><?= esc((string) $pesanError) ?></div>
    <?php endif; ?>

    <?php if (! empty($sudahCari) && empty($pesanError) && ! empty($penduduk)): ?>
        <div class="pub-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;border-bottom:1px solid #e2e8f0;padding-bottom:1rem;margin-bottom:1.15rem;">
                <div>
                    <div style="font-size:0.78rem;font-weight:700;color:#0f766e;letter-spacing:0.04em;">HASIL VERIFIKASI DATA PENDUDUK</div>
                    <h2 style="margin:0.15rem 0 0;font-size:1.35rem;"><?= esc((string) $penduduk['nama_lengkap']) ?></h2>
                </div>
                <span style="background:<?= $penduduk['is_aktif'] ? '#dcfce7' : '#fee2e2' ?>;color:<?= $penduduk['is_aktif'] ? '#166534' : '#991b1b' ?>;padding:0.4rem 0.95rem;border-radius:999px;font-weight:700;font-size:0.84rem;">
                    Status: <?= esc((string) $penduduk['status_teks']) ?>
                </span>
            </div>

            <div class="pub-grid-2" style="font-size:0.92rem;">
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Nomor Induk Kependudukan (NIK)</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['nik']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Nomor Kartu Keluarga (KK)</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['no_kk']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Tempat, Tanggal Lahir</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['tempat_lahir']) ?>, <?= esc((string) $penduduk['tanggal_lahir']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Jenis Kelamin &amp; Agama</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['jenis_kelamin']) ?> &bull; <?= esc((string) $penduduk['agama']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Pendidikan &amp; Pekerjaan</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['pendidikan']) ?> &bull; <?= esc((string) $penduduk['pekerjaan']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Status Perkawinan &amp; Hubungan KK</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['status_kawin']) ?> &bull; <?= esc((string) $penduduk['hubungan_kk']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Wilayah / Dusun</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['dusun']) ?></div>
                </div>
                <div style="padding:0.65rem 0.85rem;background:#f8fafc;border-radius:10px;">
                    <div style="font-size:0.78rem;color:#64748b;">Alamat Domisili</div>
                    <div style="font-weight:700;"><?= esc((string) $penduduk['alamat']) ?></div>
                </div>
            </div>

            <div style="margin-top:1.15rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;font-size:0.84rem;color:#475569;">
                <span>Terdapat ketidaksesuaian elemen data KK/KTP? Ajukan pembaruan melalui Portal Mandiri Warga.</span>
                <a href="<?= site_url('warga/login') ?>" class="pub-btn pub-btn-outline">Masuk Portal Warga →</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $this->include('publik/partials/shell_end') ?>
