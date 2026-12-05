<?= $this->include('publik/partials/shell_start') ?>

<div class="pub-hero-sub">
    <div class="pub-container">
        <h1>Verifikasi Keaslian QR &amp; Kode Surat</h1>
        <p>Pindai QR Code pada surat menggunakan kamera atau masukkan kode verifikasi surat untuk memastikan keabsahan dokumen yang diterbitkan oleh <?= esc($namaLengkap ?? '') ?>.</p>
        <div class="pub-quick-links">
            <a href="<?= site_url('cek-bansos') ?>" class="pub-quick-pill">Cek Bansos</a>
            <a href="<?= site_url('cek-penduduk') ?>" class="pub-quick-pill">Cek Identitas Penduduk</a>
            <a href="<?= site_url('verifikasi-surat') ?>" class="pub-quick-pill" style="background:#fff;color:#0f172a;">Verifikasi QR Surat</a>
        </div>
    </div>
</div>

<div class="pub-container">
    <div class="pub-grid-2">
        <!-- Kolom Kiri: Scanner Kamera Live QR Code -->
        <div class="pub-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.85rem;">
                <h2 style="margin:0;font-size:1.08rem;">1. Scan QR Code via Kamera</h2>
                <span id="qrCamBadge" style="font-size:0.76rem;font-weight:700;padding:0.22rem 0.6rem;border-radius:999px;background:#e2e8f0;color:#334155;">
                    Kamera Siap
                </span>
            </div>

            <div id="qrCameraBox" style="position:relative;width:100%;aspect-ratio:4/3;background:#0f172a;border-radius:12px;overflow:hidden;display:flex;align-items:center;justify-content:center;margin-bottom:0.85rem;">
                <video id="qrVideo" playsinline muted style="width:100%;height:100%;object-fit:cover;display:none;"></video>
                <canvas id="qrScanCanvas" style="display:none;"></canvas>

                <!-- Bingkai Target Scan -->
                <div id="qrTargetFrame" style="display:none;position:absolute;width:62%;aspect-ratio:1/1;border:3px solid #14b8a6;border-radius:16px;box-shadow:0 0 0 9999px rgba(15,23,42,0.48);pointer-events:none;"></div>

                <div id="qrCamPlaceholder" style="text-align:center;color:#cbd5e1;padding:1.25rem;">
                    <div style="font-size:2rem;margin-bottom:0.4rem;">📷</div>
                    <div style="font-weight:700;color:#fff;margin-bottom:0.25rem;">Arahkan Kamera ke QR Code Surat</div>
                    <div style="font-size:0.8rem;opacity:0.85;">Klik tombol "Nyalakan Kamera" di bawah untuk memindai otomatis.</div>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                <button type="button" id="btnStartScan" class="pub-btn pub-btn-primary" style="flex:1;">
                    Nyalakan Kamera
                </button>
                <button type="button" id="btnSwitchCam" class="pub-btn pub-btn-outline" style="display:none;">
                    Ganti Kamera
                </button>
                <button type="button" id="btnStopScan" class="pub-btn pub-btn-outline" style="display:none;">
                    Hentikan
                </button>
            </div>

            <div style="margin-top:0.85rem;padding-top:0.85rem;border-top:1px dashed #cbd5e1;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                <span style="font-size:0.8rem;color:#64748b;">Punya foto / tangkapan layar QR?</span>
                <label class="pub-btn pub-btn-outline" style="padding:0.45rem 0.85rem;font-size:0.82rem;cursor:pointer;">
                    Scan dari Gambar QR
                    <input type="file" id="qrImageFile" accept="image/*" style="display:none;">
                </label>
            </div>
        </div>

        <!-- Kolom Kanan: Input Manual Kode / Nomor Surat -->
        <div class="pub-card" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <h2 style="margin:0 0 0.85rem;font-size:1.08rem;">2. Cek dengan Kode / Nomor Surat</h2>
                <form id="formVerifikasiSurat" action="<?= site_url('verifikasi-surat') ?>" method="post">
                    <?= csrf_field() ?>
                    <label class="pub-label" for="kode_surat">Kode Verifikasi QR atau Nomor Surat</label>
                    <input type="text"
                           id="kode_surat"
                           name="kode_surat"
                           class="pub-input"
                           placeholder="Contoh: 470/125/GP-BB/2026 atau Token QR"
                           value="<?= esc((string) ($kodeInput ?? '')) ?>"
                           required>
                    <div style="font-size:0.8rem;color:#64748b;margin-top:0.4rem;">
                        Anda dapat memasukkan kode token QR, kode resi surat, atau nomor registrasi surat yang tertera pada dokumen cetak.
                    </div>

                    <div style="margin-top:1rem;">
                        <button type="submit" class="pub-btn pub-btn-primary" style="width:100%;">
                            Verifikasi Keaslian Surat
                        </button>
                    </div>
                </form>
            </div>

            <div style="margin-top:1.25rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:0.9rem;font-size:0.82rem;color:#475569;">
                <strong>Catatan Keamanan Dokumen:</strong> Setiap surat resmi yang diterbitkan melalui sistem administrasi <?= esc($namaLengkap ?? '') ?> memiliki kode identifikasi unik yang tercatat pada basis data server.
            </div>
        </div>
    </div>

    <!-- Hasil Verifikasi Surat -->
    <?php if (! empty($sudahCek)): ?>
        <?php if (! empty($valid) && ! empty($hasilSurat)): ?>
            <div class="pub-card" style="border:2px solid #16a34a;background:#f0fdf4;">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;border-bottom:1px solid #bbf7d0;padding-bottom:1rem;margin-bottom:1.1rem;">
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                        <div style="width:46px;height:46px;border-radius:12px;background:#16a34a;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;">
                            ✓
                        </div>
                        <div>
                            <div style="font-size:0.78rem;font-weight:800;color:#15803d;letter-spacing:0.05em;">DOKUMEN TERVERIFIKASI ASLI</div>
                            <h2 style="margin:0;font-size:1.25rem;color:#14532d;"><?= esc((string) $hasilSurat['jenis_surat']) ?></h2>
                        </div>
                    </div>
                    <span style="background:#16a34a;color:#fff;padding:0.4rem 0.95rem;border-radius:999px;font-weight:700;font-size:0.82rem;">
                        <?= esc((string) $hasilSurat['status_dokumen']) ?>
                    </span>
                </div>

                <div class="pub-grid-2" style="font-size:0.92rem;">
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">Nomor Surat Resmi</div>
                        <div style="font-weight:800;color:#0f172a;"><?= esc((string) $hasilSurat['nomor_surat']) ?></div>
                    </div>
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">Kode / Token Verifikasi</div>
                        <div style="font-weight:800;color:#0f172a;"><?= esc((string) $hasilSurat['kode_verifikasi']) ?></div>
                    </div>
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">Nama Pemohon / Subjek Surat</div>
                        <div style="font-weight:700;color:#0f172a;"><?= esc((string) $hasilSurat['nama_pemohon']) ?></div>
                    </div>
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">NIK Pemohon (Terlindungi)</div>
                        <div style="font-weight:700;color:#0f172a;"><?= esc((string) $hasilSurat['nik_samaran']) ?></div>
                    </div>
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">Tanggal Penerbitan</div>
                        <div style="font-weight:700;color:#0f172a;"><?= esc((string) $hasilSurat['tanggal_terbit']) ?></div>
                    </div>
                    <div style="background:#fff;padding:0.75rem 0.95rem;border-radius:10px;border:1px solid #dcfce7;">
                        <div style="font-size:0.78rem;color:#64748b;">Instansi / Pejabat Penerbit</div>
                        <div style="font-weight:700;color:#0f172a;"><?= esc((string) $hasilSurat['penandatangan']) ?></div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="pub-alert-err">
                ✕ <?= esc((string) ($pesanError ?: 'Surat tidak ditemukan atau kode verifikasi tidak valid.')) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
(function () {
    'use strict';

    const video       = document.getElementById('qrVideo');
    const canvas      = document.getElementById('qrScanCanvas');
    const ctx         = canvas.getContext('2d', { willReadFrequently: true });
    const placeholder = document.getElementById('qrCamPlaceholder');
    const targetFrame = document.getElementById('qrTargetFrame');
    const camBadge    = document.getElementById('qrCamBadge');
    const btnStart    = document.getElementById('btnStartScan');
    const btnSwitch   = document.getElementById('btnSwitchCam');
    const btnStop     = document.getElementById('btnStopScan');
    const inputKode   = document.getElementById('kode_surat');
    const formVerif   = document.getElementById('formVerifikasiSurat');
    const fileInput   = document.getElementById('qrImageFile');

    let mediaStream  = null;
    let scanTimer    = null;
    let facingMode   = 'environment';
    let barcodeDet   = null;

    if ('BarcodeDetector' in window) {
        try {
            barcodeDet = new BarcodeDetector({ formats: ['qr_code'] });
        } catch (e) {
            barcodeDet = null;
        }
    }

    function prosesHasilQr(rawText) {
        const hasil = String(rawText || '').trim();
        if (!hasil) return;

        hentikanKamera();
        camBadge.textContent = 'QR Terbaca!';
        camBadge.style.background = '#dcfce7';
        camBadge.style.color = '#166534';

        inputKode.value = hasil;
        formVerif.submit();
    }

    function hentikanKamera() {
        if (scanTimer) {
            cancelAnimationFrame(scanTimer);
            scanTimer = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(function (t) { t.stop(); });
            mediaStream = null;
        }
        video.style.display = 'none';
        targetFrame.style.display = 'none';
        placeholder.style.display = 'block';
        btnStop.style.display = 'none';
        btnSwitch.style.display = 'none';
        btnStart.style.display = 'inline-flex';
        camBadge.textContent = 'Kamera Nonaktif';
        camBadge.style.background = '#e2e8f0';
        camBadge.style.color = '#334155';
    }

    async function pindaiFrame() {
        if (!mediaStream || video.readyState < 2) {
            scanTimer = requestAnimationFrame(pindaiFrame);
            return;
        }

        if (barcodeDet) {
            try {
                const codes = await barcodeDet.detect(video);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                    prosesHasilQr(codes[0].rawValue);
                    return;
                }
            } catch (e) {}
        }

        if (typeof window.jsQR === 'function') {
            canvas.width  = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code    = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
            if (code && code.data) {
                prosesHasilQr(code.data);
                return;
            }
        }

        scanTimer = requestAnimationFrame(pindaiFrame);
    }

    async function nyalakanKamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Browser Anda tidak mendukung akses kamera langsung. Silakan gunakan tombol "Scan dari Gambar QR" atau ketik kode surat.');
            return;
        }

        hentikanKamera();
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode } },
                audio: false
            });
            video.srcObject = mediaStream;
            await video.play();

            placeholder.style.display = 'none';
            video.style.display = 'block';
            targetFrame.style.display = 'block';
            btnStart.style.display = 'none';
            btnStop.style.display = 'inline-flex';
            btnSwitch.style.display = 'inline-flex';
            camBadge.textContent = 'Memindai QR...';
            camBadge.style.background = '#ccfbf1';
            camBadge.style.color = '#115e59';

            scanTimer = requestAnimationFrame(pindaiFrame);
        } catch (err) {
            alert('Tidak dapat mengakses kamera. Pastikan izin kamera pada browser telah diizinkan.');
        }
    }

    btnStart.addEventListener('click', nyalakanKamera);
    btnStop.addEventListener('click', hentikanKamera);
    btnSwitch.addEventListener('click', function () {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        nyalakanKamera();
    });

    // Scan QR dari file gambar / screenshot
    fileInput.addEventListener('change', function () {
        if (!this.files || !this.files[0]) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            const img = new Image();
            img.onload = async function () {
                canvas.width  = img.naturalWidth;
                canvas.height = img.naturalHeight;
                ctx.drawImage(img, 0, 0);

                if (barcodeDet) {
                    try {
                        const codes = await barcodeDet.detect(canvas);
                        if (codes && codes.length > 0 && codes[0].rawValue) {
                            prosesHasilQr(codes[0].rawValue);
                            return;
                        }
                    } catch (e) {}
                }

                if (typeof window.jsQR === 'function') {
                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code    = window.jsQR(imgData.data, imgData.width, imgData.height);
                    if (code && code.data) {
                        prosesHasilQr(code.data);
                        return;
                    }
                }

                alert('QR Code tidak terdeteksi pada gambar tersebut. Silakan ketik kode surat secara manual.');
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(this.files[0]);
    });
})();
</script>

<?= $this->include('publik/partials/shell_end') ?>
