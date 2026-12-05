/**
 * PORTAL PUBLIK GAMPONG — SCRIPT TUNGGAL RINGAN
 * Menangani tema dinamis, navigasi seluler, drawer, modal popup banner,
 * animasi statistik, pencarian identitas otomatis, pemindaian & verifikasi QR surat,
 * serta proteksi form.
 */
(function (window, document) {
    'use strict';

    const PortalPublik = {
        /**
         * Terapkan variabel warna tema dari atribut data-* pada <body>
         */
        initTheme: function () {
            const body = document.body;
            if (!body) return;

            const map = {
                utama: '--pb-utama',
                utamaRgb: '--pb-utama-rgb',
                aksen: '--pb-aksen',
                utamaTeks: '--pb-utama-teks',
                aksenTeks: '--pb-aksen-teks'
            };

            Object.keys(map).forEach(function (key) {
                const val = body.dataset[key];
                if (val) {
                    body.style.setProperty(map[key], val);
                }
            });
        },

        /**
         * Gulir halus menuju elemen target dengan memperhitungkan tinggi navbar
         */
        scrollToElement: function (target, extraOffset) {
            const el = typeof target === 'string' ? document.querySelector(target) : target;
            if (!el) return;

            const navbar = document.querySelector('.pb-navbar');
            const navHeight = navbar ? navbar.offsetHeight : 68;
            const offset = typeof extraOffset === 'number' ? extraOffset : 16;

            requestAnimationFrame(function () {
                const rect = el.getBoundingClientRect();
                const top = Math.max(0, window.pageYOffset + rect.top - navHeight - offset);
                window.scrollTo({
                    top: top,
                    behavior: 'smooth'
                });
            });
        },

        /**
         * Inisialisasi Navbar Lengket, Menu Mobile & Drawer Seluler
         */
        initNavbar: function () {
            const navbar = document.querySelector('.pb-navbar');
            const toggleBtn = document.querySelector('.pb-nav-toggle');
            const navMenu = document.querySelector('.pb-nav-menu');

            if (navbar) {
                let ticking = false;
                const onScroll = function () {
                    if (!ticking) {
                        window.requestAnimationFrame(function () {
                            navbar.classList.toggle('is-scrolled', window.scrollY > 12);
                            ticking = false;
                        });
                        ticking = true;
                    }
                };
                window.addEventListener('scroll', onScroll, { passive: true });
                onScroll();
            }

            if (toggleBtn && navMenu) {
                const tutupMenu = function () {
                    navMenu.classList.remove('is-open');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('pb-nav-locked');
                };

                toggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const akanBuka = !navMenu.classList.contains('is-open');
                    navMenu.classList.toggle('is-open', akanBuka);
                    toggleBtn.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
                    document.body.classList.toggle('pb-nav-locked', akanBuka);
                });

                const dropdownItems = navMenu.querySelectorAll('.pb-nav-item');
                dropdownItems.forEach(function (item) {
                    const submenu = item.querySelector('.pb-submenu');
                    const trigger = item.querySelector('.pb-nav-link');
                    if (!submenu || !trigger) return;

                    trigger.addEventListener('click', function (e) {
                        if (window.innerWidth <= 991) {
                            e.preventDefault();
                            const sedangBuka = item.classList.contains('is-open');
                            dropdownItems.forEach(function (lain) {
                                lain.classList.remove('is-open');
                            });
                            if (!sedangBuka) {
                                item.classList.add('is-open');
                            }
                        }
                    });
                });

                document.addEventListener('click', function (e) {
                    if (navMenu.classList.contains('is-open') && navbar && !navbar.contains(e.target)) {
                        tutupMenu();
                    }
                });

                window.addEventListener('resize', function () {
                    if (window.innerWidth > 991 && navMenu.classList.contains('is-open')) {
                        tutupMenu();
                    }
                });
            }

            /* Drawer Navigasi Seluler pada Beranda */
            const openDrawerBtn = document.getElementById('pbOpenDrawer');
            const closeDrawerBtn = document.getElementById('pbCloseDrawer');
            const mobileDrawer = document.getElementById('pbMobileDrawer');
            const drawerBackdrop = document.getElementById('pbDrawerBackdrop');
            const welcomeModal = document.getElementById('pbWelcomeModal');

            if (openDrawerBtn && mobileDrawer && drawerBackdrop) {
                const setDrawerState = function (buka) {
                    mobileDrawer.classList.toggle('is-open', buka);
                    drawerBackdrop.classList.toggle('is-open', buka);
                    openDrawerBtn.setAttribute('aria-expanded', buka ? 'true' : 'false');
                    if (buka) {
                        document.body.classList.add('pb-nav-locked');
                    } else if (!welcomeModal || !welcomeModal.classList.contains('is-open')) {
                        document.body.classList.remove('pb-nav-locked');
                    }
                };

                openDrawerBtn.addEventListener('click', function () {
                    setDrawerState(true);
                });

                if (closeDrawerBtn) {
                    closeDrawerBtn.addEventListener('click', function () {
                        setDrawerState(false);
                    });
                }

                drawerBackdrop.addEventListener('click', function () {
                    setDrawerState(false);
                });

                document.querySelectorAll('.pb-mob-toggle[data-target]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const targetId = btn.getAttribute('data-target');
                        const subList = targetId ? document.getElementById(targetId) : null;
                        if (!subList) return;
                        const akanBuka = !subList.classList.contains('is-open');
                        subList.classList.toggle('is-open', akanBuka);
                        btn.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
                    });
                });

                document.querySelectorAll('.pb-mob-link-btn').forEach(function (labelBtn) {
                    labelBtn.addEventListener('click', function () {
                        const toggle = labelBtn.parentElement ? labelBtn.parentElement.querySelector('.pb-mob-toggle') : null;
                        if (toggle) toggle.click();
                    });
                });

                window.addEventListener('resize', function () {
                    if (window.innerWidth > 1040 && mobileDrawer.classList.contains('is-open')) {
                        setDrawerState(false);
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && mobileDrawer.classList.contains('is-open')) {
                        setDrawerState(false);
                    }
                });
            }
        },

        /**
         * Modal Popup Banner Sambutan Portal Publik
         */
        initWelcomeModal: function () {
            const overlay = document.getElementById('pbWelcomeModal');
            const dialog = document.getElementById('pbWelcomeDialog');
            const btnTutup = document.getElementById('pbWelcomeClose');
            const mobileDrawer = document.getElementById('pbMobileDrawer');

            if (!overlay || !dialog) return;

            const tutupBanner = function () {
                overlay.classList.remove('is-open');
                if (!mobileDrawer || !mobileDrawer.classList.contains('is-open')) {
                    document.body.classList.remove('pb-nav-locked');
                }
            };

            if (overlay.classList.contains('is-open')) {
                document.body.classList.add('pb-nav-locked');
            }

            overlay.addEventListener('click', function (e) {
                if (!dialog.contains(e.target)) {
                    tutupBanner();
                }
            });

            if (btnTutup) {
                btnTutup.addEventListener('click', tutupBanner);
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
                    tutupBanner();
                }
            });

            const slides = overlay.querySelectorAll('.pb-welcome-slide');
            const topTitle = document.getElementById('pbWelcomeTopTitle');
            const counter = document.getElementById('pbWelcomeCounter');
            const btnPrev = document.getElementById('pbWelcomePrev');
            const btnNext = document.getElementById('pbWelcomeNext');

            if (slides.length > 1) {
                let idxAktif = 0;

                const tampilkanSlide = function (indexBaru) {
                    idxAktif = (indexBaru + slides.length) % slides.length;
                    slides.forEach(function (el, i) {
                        el.classList.toggle('is-active', i === idxAktif);
                    });
                    if (topTitle) {
                        topTitle.textContent = slides[idxAktif].getAttribute('data-popup-title') || '';
                    }
                    if (counter) {
                        counter.textContent = (idxAktif + 1) + ' / ' + slides.length;
                    }
                };

                if (btnPrev) {
                    btnPrev.addEventListener('click', function () {
                        tampilkanSlide(idxAktif - 1);
                    });
                }
                if (btnNext) {
                    btnNext.addEventListener('click', function () {
                        tampilkanSlide(idxAktif + 1);
                    });
                }
            }
        },

        /**
         * Animasi Penghitung Statistik, Progress Bar Bansos & Fallback Gambar
         */
        initVisualHelpers: function () {
            document.querySelectorAll('.pb-bansos-bar-fill[data-progress]').forEach(function (bar) {
                const persen = Math.max(0, Math.min(100, parseInt(bar.getAttribute('data-progress') || '0', 10)));
                bar.style.width = persen + '%';
            });

            document.querySelectorAll('img[data-has-fallback]').forEach(function (img) {
                const fallback = img.nextElementSibling;
                const showFallback = function () {
                    img.classList.add('pb-hidden');
                    if (fallback) {
                        fallback.classList.remove('pb-hidden');
                    }
                };
                img.addEventListener('error', showFallback);
                if (img.complete && img.naturalWidth === 0) {
                    showFallback();
                }
            });

            const statEls = document.querySelectorAll('.pb-stat-num[data-target]');
            if (statEls.length > 0 && 'IntersectionObserver' in window) {
                const formatAngka = new Intl.NumberFormat('id-ID');
                const observer = new IntersectionObserver(function (entries, obs) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;
                        const el = entry.target;
                        const target = parseInt(el.getAttribute('data-target') || '0', 10);
                        obs.unobserve(el);
                        if (target <= 0) return;

                        const durasi = 850;
                        const mulai = performance.now();
                        const langkah = function (sekarang) {
                            const progres = Math.min((sekarang - mulai) / durasi, 1);
                            const ease = 1 - Math.pow(1 - progres, 3);
                            el.textContent = formatAngka.format(Math.round(target * ease));
                            if (progres < 1) {
                                requestAnimationFrame(langkah);
                            } else {
                                el.textContent = formatAngka.format(target);
                            }
                        };
                        requestAnimationFrame(langkah);
                    });
                }, { threshold: 0.25 });

                statEls.forEach(function (el) {
                    observer.observe(el);
                });
            }
        },

        /**
         * Tombol Hapus Input Otomatis, Filter Angka & Proteksi Double-Submit
         */
        initFormHelpers: function () {
            document.querySelectorAll('[data-clear-target]').forEach(function (btn) {
                const targetSel = btn.getAttribute('data-clear-target');
                const input = targetSel ? document.querySelector(targetSel) : null;
                if (!input) return;

                const syncBtn = function () {
                    btn.classList.toggle('is-visible', input.value.trim().length > 0);
                };

                input.addEventListener('input', syncBtn);
                btn.addEventListener('click', function () {
                    input.value = '';
                    syncBtn();
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });

                syncBtn();
            });

            document.querySelectorAll('[data-numeric-only]').forEach(function (input) {
                input.addEventListener('input', function () {
                    const max = parseInt(input.getAttribute('maxlength') || '0', 10);
                    let bersih = input.value.replace(/\D/g, '');
                    if (max > 0) bersih = bersih.slice(0, max);
                    if (input.value !== bersih) {
                        input.value = bersih;
                    }
                });
            });

            document.querySelectorAll('form[data-single-submit]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn && !btn.disabled) {
                        const loadingTxt = btn.getAttribute('data-loading-text') || 'Memproses...';
                        btn.disabled = true;
                        btn.textContent = loadingTxt;
                    }
                });
            });
        },

        /**
         * Pencarian Otomatis 16 Digit NIK / Nomor KK pada Halaman Cek Identitas
         */
        initCekIdentitas: function () {
            const form = document.getElementById('formCekIdentitas');
            const inputEl = document.getElementById('inputNomorIdentitas');
            const counterEl = document.getElementById('ciDigitCounter');
            const clearBtn = document.getElementById('btnClearIdentitas');
            const loadingEl = document.getElementById('ciLoadingBox');
            const resultEl = document.getElementById('ciResultContainer');

            if (!form || !inputEl || !counterEl || !clearBtn || !loadingEl || !resultEl) {
                return;
            }

            const self = this;
            const desaNama = form.getAttribute('data-desa') || '';
            const endpoint = form.getAttribute('data-endpoint') || form.getAttribute('action') || window.location.pathname;
            const nilaiAwal = inputEl.value.replace(/\D/g, '');
            let nomorTerakhirDicek = nilaiAwal.length === 16 ? nilaiAwal : '';
            let controllerAbort = null;

            const escHtml = function (str) {
                const div = document.createElement('div');
                div.textContent = str == null ? '' : String(str);
                return div.innerHTML;
            };

            const arahkanLayarKeHasil = function () {
                if (!resultEl || resultEl.innerHTML.trim() === '') return;
                if (document.activeElement === inputEl) {
                    inputEl.blur();
                }
                self.scrollToElement(resultEl, 16);
            };

            const perbaruiCounter = function () {
                const bersih = inputEl.value.replace(/\D/g, '').slice(0, 16);
                if (inputEl.value !== bersih) {
                    inputEl.value = bersih;
                }
                counterEl.textContent = bersih.length + ' / 16 Digit';
                counterEl.classList.toggle('is-ready', bersih.length === 16);
                clearBtn.classList.toggle('is-visible', bersih.length > 0);
                return bersih;
            };

            const renderHasil = function (res) {
                if (!res || !res.status || !res.data || !res.data.ditemukan) {
                    const pesan = (res && res.pesan) ? res.pesan : 'Data tidak ditemukan dalam database kependudukan.';
                    resultEl.innerHTML =
                        '<div class="ci-empty-box">' +
                            '<div class="ci-empty-icon">⚠️</div>' +
                            '<div>' +
                                '<div class="ci-empty-title">Data Tidak Ditemukan</div>' +
                                '<div class="ci-empty-desc">' + escHtml(pesan) + '</div>' +
                            '</div>' +
                        '</div>';
                    arahkanLayarKeHasil();
                    return;
                }

                const data = res.data;
                if (data.tipe === 'NIK' && data.profil) {
                    const p = data.profil;
                    const inisial = (p.nama_lengkap || 'W').charAt(0).toUpperCase();
                    const isWarn = (p.status_dasar || 'HIDUP') !== 'HIDUP';
                    const kpmBadge = p.is_kpm
                        ? '<span class="ci-kpm-badge" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>'
                        : '';

                    resultEl.innerHTML =
                        '<div class="ci-id-card">' +
                            '<div class="ci-id-card-banner">' +
                                '<div>' +
                                    '<div class="ci-id-chip">🪪 HASIL VERIFIKASI IDENTITAS (NIK)</div>' +
                                    '<div class="ci-banner-sub">Pemerintah ' + escHtml(desaNama) + '</div>' +
                                '</div>' +
                                '<span class="ci-status-pill ' + (isWarn ? 'is-warn' : '') + '">' +
                                    (isWarn ? 'ℹ ' : '✔ ') + escHtml(p.status_label) +
                                '</span>' +
                            '</div>' +
                            '<div class="ci-id-main">' +
                                '<div class="ci-person-hero">' +
                                    '<div class="ci-avatar">' + escHtml(inisial) + '</div>' +
                                    '<div class="ci-person-main">' +
                                        '<div class="ci-name-row">' +
                                            '<h2 class="ci-person-name">' + escHtml(p.nama_lengkap) + '</h2>' +
                                            kpmBadge +
                                        '</div>' +
                                        '<div class="ci-masked-row">' +
                                            '<span class="ci-masked-badge"><span class="ci-masked-key">NIK:</span> ' + escHtml(p.nik_sensor) + '</span>' +
                                            '<span class="ci-masked-badge"><span class="ci-masked-key">KK:</span> ' + escHtml(p.kk_sensor) + '</span>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                                '<div class="ci-detail-grid">' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Jenis Kelamin</div><div class="ci-detail-val">' + escHtml(p.jenis_kelamin) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Tempat, Tanggal Lahir</div><div class="ci-detail-val">' + escHtml(p.ttl) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Status Hubungan Keluarga</div><div class="ci-detail-val">' + escHtml(p.hubungan_keluarga) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Status Perkawinan</div><div class="ci-detail-val">' + escHtml(p.status_perkawinan) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Pekerjaan</div><div class="ci-detail-val">' + escHtml(p.pekerjaan) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Wilayah / Alamat</div><div class="ci-detail-val">' + escHtml(p.alamat_lengkap) + '</div></div>' +
                                '</div>' +
                            '</div>' +
                        '</div>';
                    arahkanLayarKeHasil();
                    return;
                }

                if (data.tipe === 'KK' && data.keluarga) {
                    const kk = data.keluarga;
                    const anggotaHtml = (kk.anggota || []).map(function (ag, idx) {
                        const kpmBadge = ag.is_kpm
                            ? '<span class="ci-kpm-badge is-sm" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>'
                            : '';

                        return (
                            '<div class="ci-member-card">' +
                                '<div class="ci-member-top">' +
                                    '<div class="ci-member-name">' +
                                        '<span>' + (idx + 1) + '. ' + escHtml(ag.nama_lengkap) + '</span>' +
                                        kpmBadge +
                                    '</div>' +
                                    '<span class="ci-member-role">' + escHtml(ag.hubungan_keluarga) + '</span>' +
                                '</div>' +
                                '<div class="ci-masked-badge is-fit"><span class="ci-masked-key">NIK:</span> ' + escHtml(ag.nik_sensor) + '</div>' +
                                '<div class="ci-member-meta">' +
                                    '<span>👤 ' + escHtml(ag.jenis_kelamin) + '</span>' +
                                    '<span>📅 ' + escHtml(ag.tanggal_lahir) + '</span>' +
                                    '<span>💼 ' + escHtml(ag.pekerjaan) + '</span>' +
                                '</div>' +
                            '</div>'
                        );
                    }).join('');

                    resultEl.innerHTML =
                        '<div class="ci-id-card">' +
                            '<div class="ci-id-card-banner">' +
                                '<div>' +
                                    '<div class="ci-id-chip">👨‍👩‍👧‍👦 HASIL VERIFIKASI KARTU KELUARGA (KK)</div>' +
                                    '<div class="ci-banner-sub">KK: <strong>' + escHtml(kk.kk_sensor) + '</strong></div>' +
                                '</div>' +
                                '<span class="ci-status-pill">✔ ' + Number(kk.jumlah_anggota || 0) + ' Anggota Aktif</span>' +
                            '</div>' +
                            '<div class="ci-id-main">' +
                                '<div class="ci-detail-grid">' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Kepala Keluarga</div><div class="ci-detail-val">' + escHtml(kk.kepala_keluarga) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Nomor Kartu Keluarga</div><div class="ci-detail-val is-mono">' + escHtml(kk.kk_sensor) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Alamat / Dusun</div><div class="ci-detail-val">' + escHtml(kk.alamat_lengkap) + '</div></div>' +
                                '</div>' +
                                '<div class="ci-family-grid">' + anggotaHtml + '</div>' +
                            '</div>' +
                        '</div>';
                    arahkanLayarKeHasil();
                }


                if (data.tipe === 'KK' && data.keluarga) {
                    const kk = data.keluarga;
                    const anggotaHtml = (kk.anggota || []).map(function (ag, idx) {
                        const kpmBadge = ag.is_kpm
                            ? '<span class="ci-kpm-badge is-sm" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>'
                            : '';

                        return (
                            '<div class="ci-member-card">' +
                                '<div class="ci-member-top">' +
                                    '<div class="ci-member-name">' +
                                        '<span>' + (idx + 1) + '. ' + escHtml(ag.nama_lengkap) + '</span>' +
                                        kpmBadge +
                                    '</div>' +
                                    '<span class="ci-member-role">' + escHtml(ag.hubungan_keluarga) + '</span>' +
                                '</div>' +
                                '<div class="ci-masked-badge is-fit">NIK: ' + escHtml(ag.nik_sensor) + '</div>' +
                                '<div class="ci-member-meta">' +
                                    '<span>👤 ' + escHtml(ag.jenis_kelamin) + '</span>' +
                                    '<span>📅 ' + escHtml(ag.tanggal_lahir) + '</span>' +
                                    '<span>💼 ' + escHtml(ag.pekerjaan) + '</span>' +
                                '</div>' +
                            '</div>'
                        );
                    }).join('');

                    resultEl.innerHTML =
                        '<div class="ci-id-card">' +
                            '<div class="ci-id-card-banner">' +
                                '<div>' +
                                    '<div class="ci-id-chip">👨‍👩‍👧‍👦 HASIL VERIFIKASI KARTU KELUARGA (KK)</div>' +
                                    '<div class="ci-banner-sub">Nomor KK: <strong>' + escHtml(kk.kk_sensor) + '</strong></div>' +
                                '</div>' +
                                '<span class="ci-status-pill">✔ ' + Number(kk.jumlah_anggota || 0) + ' Anggota Aktif</span>' +
                            '</div>' +
                            '<div class="ci-id-main">' +
                                '<div class="ci-detail-grid">' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Kepala Keluarga</div><div class="ci-detail-val">' + escHtml(kk.kepala_keluarga) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Nomor Kartu Keluarga</div><div class="ci-detail-val is-mono">' + escHtml(kk.kk_sensor) + '</div></div>' +
                                    '<div class="ci-detail-item"><div class="ci-detail-lbl">Alamat / Dusun</div><div class="ci-detail-val">' + escHtml(kk.alamat_lengkap) + '</div></div>' +
                                '</div>' +
                                '<div class="ci-family-grid">' + anggotaHtml + '</div>' +
                            '</div>' +
                        '</div>';
                    arahkanLayarKeHasil();
                }
            };

            const jalankanPencarianOtomatis = async function (nomor16, paksa) {
                if (nomor16.length !== 16) return;
                if (!paksa && nomor16 === nomorTerakhirDicek) return;

                nomorTerakhirDicek = nomor16;
                if (controllerAbort) {
                    controllerAbort.abort();
                }
                controllerAbort = new AbortController();

                loadingEl.classList.add('is-active');

                try {
                    const urlCari = endpoint + '?nomor=' + encodeURIComponent(nomor16);
                    const resp = await fetch(urlCari, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: controllerAbort.signal
                    });
                    const json = await resp.json();
                    loadingEl.classList.remove('is-active');
                    renderHasil(json);
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    loadingEl.classList.remove('is-active');
                    renderHasil({
                        status: false,
                        pesan: 'Terjadi gangguan koneksi saat memeriksa data. Silakan coba kembali.'
                    });
                }
            };

            perbaruiCounter();

            inputEl.addEventListener('input', function () {
                const bersih = perbaruiCounter();
                if (bersih.length === 16) {
                    jalankanPencarianOtomatis(bersih, false);
                } else if (bersih.length === 0) {
                    nomorTerakhirDicek = '';
                    resultEl.innerHTML = '';
                }
            });

            clearBtn.addEventListener('click', function () {
                inputEl.value = '';
                nomorTerakhirDicek = '';
                perbaruiCounter();
                resultEl.innerHTML = '';
                inputEl.focus();
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const bersih = perbaruiCounter();
                if (bersih.length !== 16) {
                    renderHasil({
                        status: false,
                        pesan: 'Masukkan tepat 16 digit NIK atau Nomor KK terlebih dahulu.'
                    });
                    inputEl.focus();
                    return;
                }
                jalankanPencarianOtomatis(bersih, true);
            });

            if (resultEl.innerHTML.trim() !== '') {
                arahkanLayarKeHasil();
            }
        },

        /**
         * Pemindaian QR Kamera, Upload Gambar QR & Validasi Keaslian Surat
         */
        initVerifikasiSurat: function () {
            const cardBox = document.getElementById('vsCardBox');
            const form = document.getElementById('formVerifikasiSurat');
            const inputEl = document.getElementById('inputKodeSurat');
            const clearBtn = document.getElementById('btnClearKodeSurat');
            const loadingEl = document.getElementById('vsLoadingBox');
            const resultEl = document.getElementById('vsResultContainer');
            const btnCam = document.getElementById('btnToggleKameraQr');
            const btnClose = document.getElementById('btnTutupKameraQr');
            const panelScan = document.getElementById('vsScannerPanel');
            const videoEl = document.getElementById('vsQrVideo');
            const scanStatus = document.getElementById('vsScanStatus');
            const fileQrEl = document.getElementById('inputFileQr');

            if (!form || !inputEl || !cardBox || !loadingEl || !resultEl) {
                return;
            }

            const self = this;
            const endpoint = form.getAttribute('data-endpoint') || form.getAttribute('action') || window.location.pathname;
            let mediaStream = null;
            let scanTimer = null;
            let jsQrLoading = null;

            const escHtml = function (str) {
                const div = document.createElement('div');
                div.textContent = str == null ? '' : String(str);
                return div.innerHTML;
            };

            const arahkanLayarKeHasil = function () {
                if (!resultEl || resultEl.innerHTML.trim() === '') return;
                if (document.activeElement === inputEl) {
                    inputEl.blur();
                }
                self.scrollToElement(resultEl, 16);
            };

            const perbaruiTombolClear = function () {
                if (!clearBtn) return;
                clearBtn.classList.toggle('is-visible', inputEl.value.trim().length > 0);
            };

            const pastikanPemindaiQrTersedia = function () {
                if ('BarcodeDetector' in window) {
                    return Promise.resolve('native');
                }
                if (window.jsQR) {
                    return Promise.resolve('jsqr');
                }
                if (jsQrLoading) {
                    return jsQrLoading;
                }
                jsQrLoading = new Promise(function (resolve, reject) {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
                    script.async = true;
                    script.onload = function () {
                        resolve(window.jsQR ? 'jsqr' : null);
                    };
                    script.onerror = function () {
                        reject(new Error('Gagal memuat pembaca QR.'));
                    };
                    document.head.appendChild(script);
                });
                return jsQrLoading;
            };

            const bacaQrDariCanvas = function (canvas) {
                if (!window.jsQR) return '';
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                if (!ctx) return '';
                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = window.jsQR(imgData.data, imgData.width, imgData.height, {
                    inversionAttempts: 'dontInvert'
                });
                return code && code.data ? String(code.data).trim() : '';
            };

            const muatGambarDariFile = function (file) {
                return new Promise(function (resolve, reject) {
                    const objectUrl = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function () {
                        URL.revokeObjectURL(objectUrl);
                        resolve(img);
                    };
                    img.onerror = function () {
                        URL.revokeObjectURL(objectUrl);
                        reject(new Error('Gambar tidak valid.'));
                    };
                    img.src = objectUrl;
                });
            };

            const arahkanLayarKeKamera = function () {
                if (!panelScan) return;
                panelScan.focus({ preventScroll: true });
                self.scrollToElement(panelScan, 14);
            };

            const bukaTampilanKamera = function () {
                cardBox.classList.add('vs-is-camera-open');
                if (panelScan) {
                    panelScan.classList.add('is-open');
                }
                arahkanLayarKeKamera();
            };

            const tutupTampilanKamera = function () {
                if (scanTimer) {
                    clearInterval(scanTimer);
                    scanTimer = null;
                }
                if (mediaStream) {
                    mediaStream.getTracks().forEach(function (t) {
                        t.stop();
                    });
                    mediaStream = null;
                }
                if (videoEl) {
                    videoEl.srcObject = null;
                }
                if (panelScan) {
                    panelScan.classList.remove('is-open');
                }
                cardBox.classList.remove('vs-is-camera-open');
            };

            const renderVerifikasi = function (res) {
                const v = (res && res.data) ? res.data : {
                    valid: false,
                    pesan: (res && res.pesan) ? res.pesan : 'Kode verifikasi surat tidak ditemukan.',
                    jenis_surat: 'Dokumen Tidak Terdaftar',
                    status_label: 'Dokumen Tidak Terdaftar',
                    nomor_surat: '-'
                };

                const isValid = Boolean(v.valid);
                const keperluanHtml = (v.keperluan && String(v.keperluan).trim() !== '')
                    ? '<div class="vs-meta-item is-full">' +
                          '<div class="vs-meta-lbl">Keperluan</div>' +
                          '<div class="vs-meta-val">' + escHtml(v.keperluan) + '</div>' +
                      '</div>'
                    : '';

                const gridHtml = (isValid || (v.nomor_surat && v.nomor_surat !== '-'))
                    ? '<div class="vs-meta-grid">' +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">Nomor Surat</div>' +
                              '<div class="vs-meta-val">' + escHtml(v.nomor_surat) + '</div>' +
                          '</div>' +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">Tanggal Diterbitkan</div>' +
                              '<div class="vs-meta-val">' + escHtml(v.tanggal_surat) + '</div>' +
                          '</div>' +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">Nama Pemohon</div>' +
                              '<div class="vs-meta-val">' + escHtml(v.nama_pemohon) + '</div>' +
                          '</div>' +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">NIK Pemohon</div>' +
                              '<div class="vs-meta-val is-mono">' + escHtml(v.nik_sensor) + '</div>' +
                          '</div>' +
                          keperluanHtml +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">Pejabat Penanda Tangan</div>' +
                              '<div class="vs-meta-val">' + escHtml(v.penandatangan) + ' (' + escHtml(v.jabatan_ttd) + ')</div>' +
                          '</div>' +
                          '<div class="vs-meta-item">' +
                              '<div class="vs-meta-lbl">Instansi Penerbit</div>' +
                              '<div class="vs-meta-val">' + escHtml(v.penerbit) + '</div>' +
                          '</div>' +
                      '</div>'
                    : '';

                resultEl.innerHTML =
                    '<div class="vs-cert-card ' + (isValid ? '' : 'is-invalid') + '">' +
                        '<div class="vs-cert-head">' +
                            '<div>' +
                                '<div class="vs-cert-kicker">Hasil Pemeriksaan Keabsahan Dokumen</div>' +
                                '<h2 class="vs-cert-title">' + escHtml(v.jenis_surat) + '</h2>' +
                            '</div>' +
                            '<span class="vs-seal-badge">' + (isValid ? '✔ ' : '✖ ') + escHtml(v.status_label) + '</span>' +
                        '</div>' +
                        '<div class="vs-cert-body">' +
                            '<p class="vs-cert-msg">' + escHtml(v.pesan) + '</p>' +
                            gridHtml +
                        '</div>' +
                    '</div>';

                arahkanLayarKeHasil();
            };

            const jalankanVerifikasi = async function (kodeRaw) {
                const kode = (kodeRaw || inputEl.value).trim();
                if (!kode) {
                    renderVerifikasi({
                        status: false,
                        pesan: 'Masukkan kode verifikasi QR atau nomor surat terlebih dahulu.'
                    });
                    inputEl.focus();
                    return;
                }

                loadingEl.classList.add('is-active');
                try {
                    const resp = await fetch(endpoint + '?kode=' + encodeURIComponent(kode), {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const json = await resp.json();
                    loadingEl.classList.remove('is-active');
                    if (json && json.data && json.data.kode_verif) {
                        inputEl.value = json.data.kode_verif;
                        perbaruiTombolClear();
                    }
                    renderVerifikasi(json);
                } catch (err) {
                    loadingEl.classList.remove('is-active');
                    renderVerifikasi({
                        status: false,
                        pesan: 'Gagal memeriksa dokumen. Periksa koneksi internet Anda.'
                    });
                }
            };

            const mulaiKameraQr = async function () {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    alert('Peramban ini tidak mendukung akses kamera langsung. Silakan gunakan tombol "Upload QR" atau masukkan kode surat secara manual.');
                    return;
                }

                bukaTampilanKamera();
                if (scanStatus) {
                    scanStatus.textContent = 'Mengaktifkan kamera perangkat...';
                }

                try {
                    const modeDetektor = await pastikanPemindaiQrTersedia();
                    mediaStream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: { ideal: 'environment' }
                        },
                        audio: false
                    });

                    videoEl.srcObject = mediaStream;
                    await videoEl.play();
                    arahkanLayarKeKamera();
                    if (scanStatus) {
                        scanStatus.textContent = 'Arahkan kotak hijau tepat ke QR Barcode pada surat...';
                    }

                    const nativeDetector = (modeDetektor === 'native')
                        ? new window.BarcodeDetector({ formats: ['qr_code'] })
                        : null;
                    const canvasScan = document.createElement('canvas');

                    scanTimer = setInterval(async function () {
                        if (videoEl.readyState !== videoEl.HAVE_ENOUGH_DATA) return;
                        try {
                            let hasilQr = '';
                            if (nativeDetector) {
                                const barcodes = await nativeDetector.detect(videoEl);
                                if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                                    hasilQr = barcodes[0].rawValue.trim();
                                }
                            } else if (window.jsQR && videoEl.videoWidth > 0 && videoEl.videoHeight > 0) {
                                canvasScan.width = videoEl.videoWidth;
                                canvasScan.height = videoEl.videoHeight;
                                const ctx = canvasScan.getContext('2d', { willReadFrequently: true });
                                ctx.drawImage(videoEl, 0, 0, canvasScan.width, canvasScan.height);
                                hasilQr = bacaQrDariCanvas(canvasScan);
                            }

                            if (hasilQr !== '') {
                                tutupTampilanKamera();
                                inputEl.value = hasilQr;
                                perbaruiTombolClear();
                                jalankanVerifikasi(hasilQr);
                            }
                        } catch (e) {
                            // Lanjutkan pemindaian pada frame berikutnya
                        }
                    }, 320);
                } catch (err) {
                    tutupTampilanKamera();
                    alert('Izin kamera ditolak atau kamera tidak tersedia pada perangkat ini.');
                }
            };

            if (btnCam) {
                btnCam.addEventListener('click', mulaiKameraQr);
            }

            if (btnClose) {
                btnClose.addEventListener('click', tutupTampilanKamera);
            }

            window.addEventListener('pagehide', tutupTampilanKamera);

            if (fileQrEl) {
                fileQrEl.addEventListener('change', async function () {
                    const file = fileQrEl.files && fileQrEl.files[0];
                    if (!file) return;

                    loadingEl.classList.add('is-active');
                    try {
                        const modeDetektor = await pastikanPemindaiQrTersedia();
                        const imgSumber = await muatGambarDariFile(file);
                        let hasilQr = '';

                        if (modeDetektor === 'native') {
                            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                            const barcodes = await detector.detect(imgSumber);
                            if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                                hasilQr = barcodes[0].rawValue.trim();
                            }
                        } else if (window.jsQR) {
                            const canvasImg = document.createElement('canvas');
                            canvasImg.width = imgSumber.naturalWidth || imgSumber.width;
                            canvasImg.height = imgSumber.naturalHeight || imgSumber.height;
                            const ctx = canvasImg.getContext('2d', { willReadFrequently: true });
                            ctx.drawImage(imgSumber, 0, 0);
                            hasilQr = bacaQrDariCanvas(canvasImg);
                        }

                        fileQrEl.value = '';
                        loadingEl.classList.remove('is-active');

                        if (hasilQr !== '') {
                            inputEl.value = hasilQr;
                            perbaruiTombolClear();
                            jalankanVerifikasi(hasilQr);
                        } else {
                            renderVerifikasi({
                                status: false,
                                pesan: 'QR Barcode tidak terbaca pada gambar tersebut. Pastikan gambar jelas dan tidak terpotong.'
                            });
                        }
                    } catch (e) {
                        fileQrEl.value = '';
                        loadingEl.classList.remove('is-active');
                        renderVerifikasi({
                            status: false,
                            pesan: 'Gagal memproses gambar QR. Silakan masukkan kode verifikasi secara manual.'
                        });
                    }
                });
            }

            perbaruiTombolClear();
            inputEl.addEventListener('input', perbaruiTombolClear);

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    inputEl.value = '';
                    perbaruiTombolClear();
                    resultEl.innerHTML = '';
                    inputEl.focus();
                });
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                jalankanVerifikasi(inputEl.value);
            });

            if (resultEl.innerHTML.trim() !== '') {
                arahkanLayarKeHasil();
            }
        },

        /**
         * Bungkus tabel di dalam konten artikel agar otomatis dapat digeser horizontal di HP
         */
        initResponsiveTables: function () {
            document.querySelectorAll('.pb-prose table').forEach(function (tbl) {
                if (tbl.parentElement && tbl.parentElement.classList.contains('pb-table-wrap')) {
                    return;
                }
                const wrapper = document.createElement('div');
                wrapper.className = 'pb-table-wrap';
                tbl.parentNode.insertBefore(wrapper, tbl);
                wrapper.appendChild(tbl);
            });
        },

        /**
         * Tombol Mengambang Kembali ke Atas
         */
        initBackToTop: function () {
            let btn = document.getElementById('pbBackToTop');
            if (!btn) {
                btn = document.createElement('button');
                btn.id = 'pbBackToTop';
                btn.type = 'button';
                btn.className = 'pb-back-top';
                btn.setAttribute('aria-label', 'Kembali ke atas halaman');
                btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>';
                document.body.appendChild(btn);
            }

            btn.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            let ticking = false;
            window.addEventListener('scroll', function () {
                if (!ticking) {
                    window.requestAnimationFrame(function () {
                        btn.classList.toggle('is-visible', window.scrollY > 360);
                        ticking = false;
                    });
                    ticking = true;
                }
            }, { passive: true });
        },

        init: function () {
            this.initTheme();
            this.initNavbar();
            this.initWelcomeModal();
            this.initVisualHelpers();
            this.initFormHelpers();
            this.initCekIdentitas();
            this.initVerifikasiSurat();
            this.initResponsiveTables();
            this.initBackToTop();
        }
    };

    window.PortalPublik = PortalPublik;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            PortalPublik.init();
        });
    } else {
        PortalPublik.init();
    }
})(window, document);
