/**
 * JavaScript Khusus Halaman Beranda Portal Publik
 * Terisolasi hanya untuk elemen di dalam body.pb-body
 */
(function () {
    'use strict';

    const root = document.querySelector('body.pb-body');
    if (!root) {
        return;
    }

    /* ----------------------------------------------------------------------
       1. Sticky Navbar & Tombol Kembali ke Atas
       ---------------------------------------------------------------------- */
    const navbar = root.querySelector('#pbNavbar');
    const backTopBtn = root.querySelector('#pbBackTop');

    function handleScroll() {
        const y = window.scrollY || window.pageYOffset || 0;
        if (navbar) {
            navbar.classList.toggle('is-scrolled', y > 16);
        }
        if (backTopBtn) {
            backTopBtn.classList.toggle('is-visible', y > 380);
        }
    }

    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    if (backTopBtn) {
        backTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ----------------------------------------------------------------------
       2. Drawer Menu Seluler & Akordeon Submenu (Android & iOS)
       ---------------------------------------------------------------------- */
    const openBtn = root.querySelector('#pbOpenDrawer');
    const closeBtn = root.querySelector('#pbCloseDrawer');
    const drawer = root.querySelector('#pbMobileDrawer');
    const backdrop = root.querySelector('#pbDrawerBackdrop');

    function setDrawerState(buka) {
        if (!drawer || !backdrop) {
            return;
        }
        drawer.classList.toggle('is-open', buka);
        backdrop.classList.toggle('is-open', buka);
        root.classList.toggle('pb-drawer-open', buka);
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        }
    }

    if (openBtn) {
        openBtn.addEventListener('click', function () {
            setDrawerState(true);
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setDrawerState(false);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setDrawerState(false);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) {
            setDrawerState(false);
        }
    });

    const subToggles = root.querySelectorAll('.pb-mob-toggle');
    subToggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const panel = targetId ? root.querySelector('#' + targetId) : null;
            if (!panel) {
                return;
            }
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel.classList.toggle('is-open', !expanded);
        });
    });

    /* ----------------------------------------------------------------------
       3. Slider Banner Event & Berita Duka (Tombol, Dot, Autoplay, Touch Swipe)
       ---------------------------------------------------------------------- */
    const sliderCard = root.querySelector('#pbEventSlider');
    const slides = root.querySelectorAll('.pb-event-slide');
    const dots = root.querySelectorAll('.pb-dot');
    const counter = root.querySelector('#pbSlideCounter');
    const prevBtn = root.querySelector('#pbSlidePrev');
    const nextBtn = root.querySelector('#pbSlideNext');

    if (slides.length > 1) {
        let activeIdx = 0;
        let autoTimer = null;
        let touchStartX = 0;
        let touchStartY = 0;

        function goToSlide(index) {
            slides[activeIdx].classList.remove('is-active');
            if (dots[activeIdx]) {
                dots[activeIdx].classList.remove('is-active');
            }

            activeIdx = (index + slides.length) % slides.length;

            slides[activeIdx].classList.add('is-active');
            if (dots[activeIdx]) {
                dots[activeIdx].classList.add('is-active');
            }
            if (counter) {
                counter.textContent = 'Banner ' + (activeIdx + 1) + ' dari ' + slides.length;
            }
        }

        function startAutoplay() {
            stopAutoplay();
            autoTimer = window.setInterval(function () {
                goToSlide(activeIdx + 1);
            }, 7000);
        }

        function stopAutoplay() {
            if (autoTimer !== null) {
                window.clearInterval(autoTimer);
                autoTimer = null;
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goToSlide(activeIdx - 1);
                startAutoplay();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goToSlide(activeIdx + 1);
                startAutoplay();
            });
        }

        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                goToSlide(idx);
                startAutoplay();
            });
        });

        if (sliderCard) {
            sliderCard.addEventListener('mouseenter', stopAutoplay);
            sliderCard.addEventListener('mouseleave', startAutoplay);

            sliderCard.addEventListener('touchstart', function (e) {
                if (e.touches.length === 1) {
                    touchStartX = e.touches[0].clientX;
                    touchStartY = e.touches[0].clientY;
                    stopAutoplay();
                }
            }, { passive: true });

            sliderCard.addEventListener('touchend', function (e) {
                if (e.changedTouches.length === 1) {
                    const dx = e.changedTouches[0].clientX - touchStartX;
                    const dy = e.changedTouches[0].clientY - touchStartY;
                    if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy)) {
                        goToSlide(dx < 0 ? activeIdx + 1 : activeIdx - 1);
                    }
                }
                startAutoplay();
            }, { passive: true });
        }

        startAutoplay();
    }

    /* ----------------------------------------------------------------------
       4. Animasi Hitung Angka Statistik Kependudukan
       ---------------------------------------------------------------------- */
    const statElements = root.querySelectorAll('.pb-stat-num[data-target]');

    function formatRibuan(angka) {
        return Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function animateCounter(el) {
        const target = parseInt(el.getAttribute('data-target') || '0', 10);
        if (isNaN(target) || target <= 0) {
            el.textContent = '0';
            return;
        }
        const duration = 950;
        const startTime = performance.now();

        function step(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = formatRibuan(target * eased);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                el.textContent = formatRibuan(target);
            }
        }

        window.requestAnimationFrame(step);
    }

    if (statElements.length > 0) {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries, obs) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.25 });

            statElements.forEach(function (el) {
                observer.observe(el);
            });
        } else {
            statElements.forEach(animateCounter);
        }
    }
})();
