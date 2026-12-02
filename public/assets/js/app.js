(function () {
    'use strict';

    const KOLEKSI_IKON = {
        'beranda': '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'penduduk': '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'keluarga': '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'mutasi': '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
        'surat': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'bansos': '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        'umkm': '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'pengaduan': '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'kalender': '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'berita': '<path d="M19 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1m2 13a2 2 0 0 1-2-2V7m2 13a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"/>',
        'perangkat': '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>',
        'notifikasi': '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'akun-perangkat': '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'akun-warga': '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'super-admin': '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'sistem': '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'log': '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'server': '<rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/>',
        'globe': '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'pengaturan': '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'menu': '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'tutup': '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'chevron-bawah': '<polyline points="6 9 12 15 18 9"/>',
        'masuk': '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>',
        'keluar': '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'perisai': '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'peta': '<polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/>',
        'centang': '<polyline points="20 6 9 17 4 12"/>',
        'panah-kanan': '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'panah-kiri': '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'jam': '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'lokasi': '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'telepon': '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'email': '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'mata': '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'mata-tutup': '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
        'info': '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'peringatan': '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>'
    };

    const KAMUS_GELAR = {
        'dr': 'Dr.', 'drs': 'Drs.', 'dra': 'Dra.', 'ir': 'Ir.', 'prof': 'Prof.',
        'h': 'H.', 'hj': 'Hj.', 'tgk': 'Tgk.', 't': 'T.', 'cut': 'Cut', 'pocut': 'Pocut',
        'ust': 'Ust.', 'kh': 'K.H.', 'ns': 'Ns.', 'apt': 'Apt.',
        'sh': 'S.H.', 'se': 'S.E.', 'st': 'S.T.', 'si': 'S.I.', 'ss': 'S.S.',
        'spd': 'S.Pd.', 'spdi': 'S.Pd.I.', 'skom': 'S.Kom.', 'ssos': 'S.Sos.',
        'skep': 'S.Kep.', 'skm': 'S.K.M.', 'sag': 'S.Ag.', 'sip': 'S.I.P.',
        'sikom': 'S.I.Kom.', 'sp': 'S.P.', 'spi': 'S.Pi.', 'spt': 'S.Pt.',
        'sfarm': 'S.Farm.', 'spsi': 'S.Psi.', 'sgz': 'S.Gz.', 'sei': 'S.E.I.',
        'ssy': 'S.Sy.', 'shi': 'S.H.I.', 'sak': 'S.Ak.', 'sm': 'S.M.',
        'sstat': 'S.Stat.', 'smat': 'S.Mat.', 'ssi': 'S.Si.', 'sked': 'S.Ked.', 'skeb': 'S.Keb.',
        'mh': 'M.H.', 'mm': 'M.M.', 'mt': 'M.T.', 'msi': 'M.Si.', 'mpd': 'M.Pd.', 'mpdi': 'M.Pd.I.',
        'mkom': 'M.Kom.', 'mkes': 'M.Kes.', 'mag': 'M.Ag.', 'map': 'M.A.P.', 'mak': 'M.Ak.',
        'me': 'M.E.', 'mei': 'M.E.I.', 'msy': 'M.Sy.', 'mhi': 'M.H.I.', 'msos': 'M.Sos.',
        'mikom': 'M.I.Kom.', 'mkn': 'M.Kn.', 'mpsi': 'M.Psi.', 'mfarm': 'M.Farm.',
        'mhum': 'M.Hum.', 'mhan': 'M.Han.', 'phd': 'Ph.D.', 'msc': 'M.Sc.', 'mba': 'M.B.A.',
        'amd': 'A.Md.', 'amdkeb': 'A.Md.Keb.', 'amdkep': 'A.Md.Kep.', 'amdpd': 'A.Md.Pd.',
        'amdkom': 'A.Md.Kom.', 'amdak': 'A.Md.Ak.', 'amdfarm': 'A.Md.Farm.', 'amdgz': 'A.Md.Gz.',
        'ama': 'A.Ma.', 'amapd': 'A.Ma.Pd.', 'ners': 'Ners'
    };

    function formatTitleCase(teks) {
        return teks.toLowerCase().replace(/(^|[\s\-\/(\.])([a-z\u00C0-\u017F])/g, function (_, pemisah, huruf) {
            return pemisah + huruf.toUpperCase();
        });
    }

    function formatNamaGelar(teks, paksaSemua) {
        const bagianList = teks.split(/(\s+|,)/);
        return bagianList.map(function (bagian, idx) {
            if (!bagian || /^(\s+|,)+$/.test(bagian)) return bagian;
            const kataSudahSelesai = paksaSemua || idx < bagianList.length - 1;
            const kunci = bagian.replace(/\./g, '').toLowerCase();
            if (kataSudahSelesai && KAMUS_GELAR[kunci]) {
                return KAMUS_GELAR[kunci];
            }
            return formatTitleCase(bagian);
        }).join('');
    }

    function adalahKolomNamaGelar(el) {
        if (el.hasAttribute('data-nama-gelar') || el.classList.contains('input-nama-gelar')) return true;
        const identitas = ((el.name || '') + ' ' + (el.id || '')).toLowerCase();
        return identitas.includes('nama');
    }

    function dikecualikanFormat(el, sedangDiHalamanLogin) {
        if (!el || sedangDiHalamanLogin) return true;
        if (el.tagName !== 'INPUT' && el.tagName !== 'TEXTAREA') return true;

        const tipeSkip = ['password', 'email', 'number', 'url', 'date', 'hidden', 'file', 'tel'];
        if (tipeSkip.includes(el.type)) return true;

        const formInduk = el.closest('form');
        if (formInduk && (formInduk.getAttribute('method') || '').toLowerCase() === 'get') {
            return true;
        }

        return Boolean(
            el.closest('.input-sandi-grup') ||
            el.hasAttribute('data-no-format') ||
            el.hasAttribute('data-tanggal') ||
            el.hasAttribute('data-nik') ||
            el.hasAttribute('data-kk') ||
            el.hasAttribute('data-kapital') ||
            el.classList.contains('input-kapital')
        );
    }

    window.FormatTeksDesa = {
        titleCase: formatTitleCase,
        namaGelar: function (teks) {
            return formatNamaGelar(teks, true);
        }
    };

    function renderIkonDalam(root) {
        const elemenIkon = (root || document).querySelectorAll('[data-ikon]');
        elemenIkon.forEach(function (el) {
            const nama = el.getAttribute('data-ikon');
            if (!nama || !KOLEKSI_IKON[nama]) return;
            if (el.dataset.ikonAktif === nama) return;

            el.classList.add('ikon-wadah');
            el.innerHTML = '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' + KOLEKSI_IKON[nama] + '</svg>';
            el.dataset.ikonAktif = nama;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderIkonDalam(document);

        const sedangDiHalamanLogin =
            window.location.pathname.toLowerCase().includes('/login') ||
            document.querySelector('.auth-pembungkus') !== null;

        if (sedangDiHalamanLogin) {
            document.querySelectorAll('input').forEach(function (inp) {
                inp.setAttribute('autocapitalize', 'none');
                inp.setAttribute('autocorrect', 'off');
                inp.setAttribute('spellcheck', 'false');
            });
        }

        function terapkanFormatLive(target, e) {
            if (!target) return;

            if (target.hasAttribute('data-nik') || target.hasAttribute('data-kk')) {
                target.value = target.value.replace(/\D/g, '').slice(0, 16);
                return;
            }

            if (target.hasAttribute('data-kapital') || target.classList.contains('input-kapital')) {
                const posisiKursor = target.selectionStart;
                const teksKapital = target.value.toUpperCase();
                if (target.value !== teksKapital) {
                    target.value = teksKapital;
                    if (typeof posisiKursor === 'number') {
                        target.setSelectionRange(posisiKursor, posisiKursor);
                    }
                }
                return;
            }

            if (dikecualikanFormat(target, sedangDiHalamanLogin)) return;

            const sedangMenghapus = e && e.inputType && e.inputType.startsWith('delete');
            const posKursor = typeof target.selectionStart === 'number' ? target.selectionStart : target.value.length;
            const sebelum   = target.value.slice(0, posKursor);
            const sesudah   = target.value.slice(posKursor);

            const sebelumBaru = adalahKolomNamaGelar(target)
                ? (sedangMenghapus ? formatTitleCase(sebelum) : formatNamaGelar(sebelum, false))
                : formatTitleCase(sebelum);
            const sesudahBaru = formatTitleCase(sesudah);
            const hasil       = sebelumBaru + sesudahBaru;

            target.style.textTransform = 'none';
            if (target.value !== hasil) {
                target.value = hasil;
                if (typeof target.selectionStart === 'number') {
                    target.setSelectionRange(sebelumBaru.length, sebelumBaru.length);
                }
            }
        }

        document.addEventListener('input', function (e) {
            terapkanFormatLive(e.target, e);
        });

        document.addEventListener('focusout', function (e) {
            const target = e.target;
            if (dikecualikanFormat(target, sedangDiHalamanLogin)) return;
            const bersih = target.value.trim();
            if (bersih !== '') {
                target.value = adalahKolomNamaGelar(target)
                    ? formatNamaGelar(bersih, true)
                    : formatTitleCase(bersih);
            }
        });

        function rapikanFormSebelumKirim(form) {
            if (!form) return;
            form.querySelectorAll('input[type="text"], input:not([type]), textarea').forEach(function (el) {
                if (dikecualikanFormat(el, sedangDiHalamanLogin)) return;
                const nilai = el.value.trim();
                if (nilai !== '') {
                    el.value = adalahKolomNamaGelar(el)
                        ? formatNamaGelar(nilai, true)
                        : formatTitleCase(nilai);
                }
            });
        }

        // Navigasi Panel Samping Admin & Warga serta Submenu Sidebar
        const btnSidebar = document.getElementById('btnToggleSidebar');
        const btnTutupSidebar = document.getElementById('btnTutupSidebar');
        const sidebar = document.getElementById('panelSidebar');
        const overlaySidebar = document.getElementById('sidebarOverlay');

        function tutupSidebar() {
            if (sidebar) sidebar.classList.remove('terbuka');
            if (overlaySidebar) overlaySidebar.classList.remove('aktif');
            document.body.classList.remove('kunci-gulir');
        }

        if (btnSidebar && sidebar && overlaySidebar) {
            btnSidebar.addEventListener('click', function () {
                const terbuka = sidebar.classList.toggle('terbuka');
                overlaySidebar.classList.toggle('aktif', terbuka);
                document.body.classList.toggle('kunci-gulir', terbuka);
            });

            overlaySidebar.addEventListener('click', tutupSidebar);
            if (btnTutupSidebar) {
                btnTutupSidebar.addEventListener('click', tutupSidebar);
            }
        }

        document.querySelectorAll('[data-toggle-sidebar-sub]').forEach(function (tombolInduk) {
            tombolInduk.addEventListener('click', function () {
                const grupItem = tombolInduk.closest('.sidebar-grup-item');
                if (!grupItem) return;
                const terbuka = grupItem.classList.toggle('terbuka');
                tombolInduk.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            });
        });

        // Navigasi Atas, Submenu Kategori & Menu Bawah Seluler Portal Publik
        const btnMenuPublik = document.getElementById('btnToggleMenuPublik');
        const btnMenuBawahMobile = document.getElementById('btnMenuBawahMobile');
        const menuPublik = document.getElementById('menuPublik');

        function tutupSemuaSubmenu() {
            document.querySelectorAll('.nav-item.terbuka').forEach(function (item) {
                item.classList.remove('terbuka');
            });
        }

        function setStatusMenuPublik(buka) {
            if (!menuPublik) return;
            menuPublik.classList.toggle('terbuka', buka);
            if (!buka) tutupSemuaSubmenu();

            if (btnMenuPublik) {
                const ikonMenu = btnMenuPublik.querySelector('[data-ikon]');
                if (ikonMenu) {
                    ikonMenu.setAttribute('data-ikon', buka ? 'tutup' : 'menu');
                    renderIkonDalam(btnMenuPublik);
                }
            }

            if (btnMenuBawahMobile) {
                btnMenuBawahMobile.classList.toggle('aktif', buka);
                const ikonBawah = btnMenuBawahMobile.querySelector('[data-ikon]');
                if (ikonBawah) {
                    ikonBawah.setAttribute('data-ikon', buka ? 'tutup' : 'menu');
                    renderIkonDalam(btnMenuBawahMobile);
                }
            }
        }

        if (btnMenuPublik && menuPublik) {
            btnMenuPublik.addEventListener('click', function (e) {
                e.stopPropagation();
                setStatusMenuPublik(!menuPublik.classList.contains('terbuka'));
            });
        }

        if (btnMenuBawahMobile && menuPublik) {
            btnMenuBawahMobile.addEventListener('click', function (e) {
                e.stopPropagation();
                const akanBuka = !menuPublik.classList.contains('terbuka');
                setStatusMenuPublik(akanBuka);
                if (akanBuka) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        }

        document.querySelectorAll('[data-toggle-submenu]').forEach(function (tombolSub) {
            tombolSub.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const induk = tombolSub.closest('.nav-item');
                if (!induk) return;
                const sedangTerbuka = induk.classList.contains('terbuka');
                tutupSemuaSubmenu();
                if (!sedangTerbuka) {
                    induk.classList.add('terbuka');
                }
            });
        });

        if (menuPublik) {
            menuPublik.querySelectorAll('a').forEach(function (tautan) {
                tautan.addEventListener('click', function () {
                    setStatusMenuPublik(false);
                });
            });
        }

        document.querySelectorAll('.navigasi-bawah-mobile a.item-bawah-mobile').forEach(function (item) {
            item.addEventListener('click', function () {
                document.querySelectorAll('.navigasi-bawah-mobile .item-bawah-mobile').forEach(function (el) {
                    el.classList.remove('aktif');
                });
                item.classList.add('aktif');
                setStatusMenuPublik(false);
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.nav-item')) {
                tutupSemuaSubmenu();
            }
        });

        // Tombol Tampilkan / Sembunyikan Kata Sandi & Penutup Peringatan
        document.addEventListener('click', function (e) {
            const btnSandi = e.target.closest('[data-toggle-sandi]');
            if (btnSandi) {
                const inputTarget = document.getElementById(btnSandi.getAttribute('data-toggle-sandi'));
                if (inputTarget) {
                    const tampil = inputTarget.type === 'password';
                    inputTarget.type = tampil ? 'text' : 'password';
                    const ikonSandi = btnSandi.querySelector('[data-ikon]');
                    if (ikonSandi) {
                        ikonSandi.setAttribute('data-ikon', tampil ? 'mata-tutup' : 'mata');
                        renderIkonDalam(btnSandi);
                    }
                }
                return;
            }

            const btnTutupAlert = e.target.closest('[data-tutup-alert]');
            if (btnTutupAlert) {
                const alertBox = btnTutupAlert.closest('.pemberitahuan');
                if (alertBox) alertBox.remove();
            }
        });

        // Kotak Dialog Konfirmasi Anti Salah Klik Global
        const dialogHtml = `
            <div id="dialogKonfirmasiGlobal" class="dialog-latar" role="dialog" aria-modal="true">
                <div class="dialog-kotak">
                    <div id="dialogJudul" class="dialog-judul">Konfirmasi Tindakan</div>
                    <div id="dialogPesan" class="dialog-pesan">Apakah Anda yakin ingin melanjutkan tindakan ini?</div>
                    <div class="dialog-aksi">
                        <button type="button" id="dialogBatal" class="tombol tombol-netral">
                            <span data-ikon="tutup" class="ikon-kecil"></span>
                            <span>Batal</span>
                        </button>
                        <button type="button" id="dialogSetuju" class="tombol tombol-utama">
                            <span data-ikon="centang" class="ikon-kecil"></span>
                            <span id="dialogTeksYa">Ya, Lanjutkan</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', dialogHtml);

        const overlayDialog = document.getElementById('dialogKonfirmasiGlobal');
        const elJudul = document.getElementById('dialogJudul');
        const elPesan = document.getElementById('dialogPesan');
        const btnBatal = document.getElementById('dialogBatal');
        const btnSetuju = document.getElementById('dialogSetuju');
        const elTeksYa = document.getElementById('dialogTeksYa');
        let aksiTerpilih = null;

        renderIkonDalam(overlayDialog);

        const apiDialog = {
            konfirmasi: function (opsi) {
                elJudul.textContent = opsi.judul || 'Konfirmasi Tindakan';
                elPesan.textContent = opsi.pesan || 'Pastikan data yang Anda masukkan sudah benar.';
                elTeksYa.textContent = opsi.teksYa || 'Ya, Lanjutkan';
                btnSetuju.className = 'tombol ' + (opsi.bahaya ? 'tombol-bahaya' : 'tombol-utama');
                btnBatal.style.display = opsi.hanyaInfo ? 'none' : 'inline-flex';
                aksiTerpilih = opsi.onConfirm || null;
                overlayDialog.classList.add('aktif');
            },
            tutup: function () {
                overlayDialog.classList.remove('aktif');
                aksiTerpilih = null;
            }
        };

        window.DialogDesa = apiDialog;

        btnBatal.addEventListener('click', apiDialog.tutup);
        btnSetuju.addEventListener('click', function () {
            if (typeof aksiTerpilih === 'function') {
                aksiTerpilih();
            }
            apiDialog.tutup();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (overlayDialog.classList.contains('aktif')) {
                    apiDialog.tutup();
                }
                tutupSidebar();
                setStatusMenuPublik(false);
            }
        });

        // Perlindungan Anti Salah Klik & Anti Kirim Ganda pada Formulir
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form) return;

            rapikanFormSebelumKirim(form);

            if (form.hasAttribute('data-konfirmasi') && !form.dataset.terkonfirmasi) {
                e.preventDefault();
                apiDialog.konfirmasi({
                    judul: form.getAttribute('data-judul') || 'Konfirmasi Penyimpanan Data',
                    pesan: form.getAttribute('data-konfirmasi'),
                    bahaya: form.hasAttribute('data-bahaya'),
                    onConfirm: function () {
                        form.dataset.terkonfirmasi = 'true';
                        form.submit();
                    }
                });
                return;
            }

            const tombolKirim = form.querySelector('button[type="submit"]');
            if (tombolKirim && !tombolKirim.disabled) {
                tombolKirim.disabled = true;
            }
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('button[type="submit"]:disabled').forEach(function (btn) {
                btn.disabled = false;
            });
            document.querySelectorAll('form[data-terkonfirmasi]').forEach(function (f) {
                delete f.dataset.terkonfirmasi;
            });
        });

        // Penanganan Tautan Konfirmasi & Pemberitahuan Modul Tahap Berikutnya
        document.addEventListener('click', function (e) {
            const tautanInfo = e.target.closest('[data-tahap-berikutnya]');
            if (tautanInfo) {
                e.preventDefault();
                tutupSidebar();
                setStatusMenuPublik(false);
                apiDialog.konfirmasi({
                    judul: 'Modul Dalam Tahap Pembangunan',
                    pesan: tautanInfo.getAttribute('data-tahap-berikutnya'),
                    teksYa: 'Mengerti',
                    hanyaInfo: true
                });
                return;
            }

            const tautanKonfirmasi = e.target.closest('a[data-konfirmasi]');
            if (tautanKonfirmasi) {
                e.preventDefault();
                const tujuan = tautanKonfirmasi.getAttribute('href');
                apiDialog.konfirmasi({
                    judul: tautanKonfirmasi.getAttribute('data-judul') || 'Konfirmasi Tindakan',
                    pesan: tautanKonfirmasi.getAttribute('data-konfirmasi'),
                    bahaya: tautanKonfirmasi.hasAttribute('data-bahaya'),
                    onConfirm: function () {
                        window.location.href = tujuan;
                    }
                });
            }
        });
    });
})();
