<?= $this->include('publik/partials/shell_start') ?>

<div class="pub-hero-sub">
    <div class="pub-container">
        <h1>Cek Penerima Bantuan Sosial (Bansos)</h1>
        <p>Masukkan 16 digit Nomor Induk Kependudukan (NIK) dan Nomor Kartu Keluarga (KK) untuk memeriksa status kepesertaan bansos di <?= esc($namaLengkap ?? '') ?>.</p>
        <div class="pub-quick-links">
            <a href="<?= site_url('cek-bansos') ?>" class="pub-quick-pill" style="background:#fff;color:#0f172a;">Cek Bansos</a>
            <a href="<?= site_url('cek-penduduk') ?>" class="pub-quick-pill">Cek Identitas Penduduk</a>
            <a href="<?= site_url('verifikasi-surat') ?>" class="pub-quick-pill">Verifikasi QR Surat</a>
        </div>
    </div>
</div>

<div class="pub-container">
    <div class="pub-card">
        <form action="<?= site_url('cek-bansos') ?>" method="post">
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
                           placeholder="Masukkan 16 digit NIK sesuai KTP/KK"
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
                    Pencocokan NIK dan Nomor KK diperlukan untuk menjaga kerahasiaan data pribadi warga.
                </span>
                <button type="submit" class="pub-btn pub-btn-primary">Cek Status Bansos</button>
            </div>
        </form>
    </div>

    <?php if (! empty($pesanError)): ?>
        <div class="pub-alert-err"><?= esc((string) $pesanError) ?></div>
    <?php endif; ?>

    <?php if (! empty($sudahCari) && empty($pesanError) && ! empty($penduduk)): ?>
        <div class="pub-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;border-bottom:1px solid #e2e8f0;padding-bottom:0.9rem;margin-bottom:1rem;">
                <div>
                    <div style="font-size:0.8rem;color:#64748b;font-weight:600;">IDENTITAS TERVERIFIKASI</div>
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;"><?= esc((string) $penduduk['nama_lengkap']) ?></div>
                    <div style="font-size:0.86rem;color:#475569;">
                        NIK: <strong><?= esc((string) $penduduk['nik']) ?></strong> &bull;
                        No. KK: <strong><?= esc((string) $penduduk['no_kk']) ?></strong> &bull;
                        Wilayah: <strong><?= esc((string) $penduduk['dusun']) ?></strong>
                    </div>
                </div>
                <span style="background:#dcfce7;color:#166534;padding:0.35rem 0.85rem;border-radius:999px;font-weight:700;font-size:0.82rem;">
                    <?= esc((string) $penduduk['status_teks']) ?>
                </span>
            </div>

            <?php if (! empty($daftarBansos)): ?>
                <div class="pub-alert-ok">
                    Terdaftar sebagai penerima pada <?= count($daftarBansos) ?> program bantuan sosial.
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                        <thead>
                            <tr style="background:#f1f5f9;text-align:left;">
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">No</th>
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">Program Bantuan</th>
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">Tahun / Periode</th>
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">Nominal</th>
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">Tanggal Salur</th>
                                <th style="padding:0.75rem;border-bottom:1px solid #cbd5e1;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarBansos as $i => $b): ?>
                                <tr>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;"><?= $i + 1 ?></td>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;font-weight:700;"><?= esc((string) $b['program']) ?></td>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;"><?= esc((string) $b['tahun']) ?> <?= $b['tahap'] !== '-' ? '(' . esc((string) $b['tahap']) . ')' : '' ?></td>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;"><?= esc((string) $b['nominal']) ?></td>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;"><?= esc((string) $b['tanggal']) ?></td>
                                    <td style="padding:0.75rem;border-bottom:1px solid #e2e8f0;">
                                        <span style="background:#ccfbf1;color:#115e59;padding:0.25rem 0.65rem;border-radius:999px;font-weight:700;font-size:0.8rem;">
                                            <?= esc((string) $b['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:1rem 1.15rem;border-radius:12px;">
                    <strong>Belum Terdaftar Sebagai Penerima Bansos:</strong> NIK dan Nomor KK Anda valid dan terdaftar di administrasi kependudukan, namun saat ini belum tercatat pada daftar penerima program bantuan sosial aktif.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?= $this->include('publik/partials/shell_end') ?>
