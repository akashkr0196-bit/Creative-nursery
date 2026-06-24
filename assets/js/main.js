// Public JavaScript - Creative Nursery School

// 1. Safe LocalStorage Wrapper to prevent SecurityErrors in restricted environments
const safeStorage = {
    getItem(key) {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            console.warn("Storage access denied: ", e);
            return null;
        }
    },
    setItem(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (e) {
            console.warn("Storage write denied: ", e);
        }
    }
};

// 2. Modern Loading System Logic - Handled immediately to prevent stuck preloader
(function() {
    const preloader = document.getElementById('preloader');
    
    const stopLoading = () => {
        if (preloader) {
            preloader.classList.add('fade-out');
            setTimeout(() => {
                preloader.style.display = 'none';
            }, 350);
        }
        setTimeout(() => {
            document.body.classList.remove('loading-active');
        }, 300);
    };

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        stopLoading();
    } else {
        window.addEventListener('load', stopLoading);
        // Fallback: remove preloader after 1.5s anyway to make sure site is accessible
        setTimeout(stopLoading, 1500);
    }
})();

// 3. Application Core Initialization
const initApp = () => {
    // Wrap component scripts in individual try-catch blocks to prevent cascading failures

    // --- Sticky Header scroll effect ---
    try {
        const navbar = document.querySelector('.navbar');
        const hasTransparentHeader = navbar ? navbar.classList.contains('navbar-transparent') : false;
        
        window.addEventListener('scroll', () => {
            if (!navbar) return;
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
                if (hasTransparentHeader) {
                    navbar.classList.remove('navbar-transparent');
                }
            } else {
                navbar.classList.remove('scrolled');
                if (hasTransparentHeader) {
                    navbar.classList.add('navbar-transparent');
                }
            }
        });
    } catch (e) {
        console.error("Sticky header initialization failed:", e);
    }

    // --- Mobile Menu Toggle ---
    try {
        const hamburger = document.querySelector('.hamburger');
        const menuWrapper = document.querySelector('.nav-menu-wrapper');

        if (hamburger && menuWrapper) {
            const closeMenu = () => {
                hamburger.classList.remove('active');
                menuWrapper.classList.remove('open');
                document.body.style.overflow = '';
            };

            hamburger.addEventListener('click', (e) => {
                e.stopPropagation();
                hamburger.classList.toggle('active');
                menuWrapper.classList.toggle('open');
                if (menuWrapper.classList.contains('open')) {
                    document.body.style.overflow = 'hidden';
                } else {
                    document.body.style.overflow = '';
                }
            });

            // Close on outside click
            document.addEventListener('click', (e) => {
                if (menuWrapper.classList.contains('open') && !menuWrapper.contains(e.target) && !hamburger.contains(e.target)) {
                    closeMenu();
                }
            });

            // Close on resize above mobile breakpoint
            window.addEventListener('resize', () => {
                if (window.innerWidth > 1200 && menuWrapper.classList.contains('open')) {
                    closeMenu();
                }
            });
        }
    } catch (e) {
        console.error("Mobile menu toggle initialization failed:", e);
    }

    // --- Mobile Sub-dropdowns Toggles ---
    try {
        const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
        dropdownToggles.forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                if (window.innerWidth > 1200) return; // Desktop uses CSS hover (updated breakpoint to 1200)
                
                // For links that also act as parent toggle
                e.preventDefault();
                
                const parentDropdown = toggle.closest('.nav-dropdown') || toggle.closest('.login-portal-dropdown');
                if (parentDropdown) {
                    parentDropdown.classList.toggle('open');
                }
            });
        });
    } catch (e) {
        console.error("Dropdown toggles initialization failed:", e);
    }

    // --- Search Overlay popup ---
    try {
        const searchTrigger = document.getElementById('searchTriggerBtn');
        const searchOverlay = document.getElementById('searchOverlay');
        const searchClose = document.getElementById('searchCloseBtn');
        const searchInput = document.getElementById('searchInputField');

        if (searchTrigger && searchOverlay) {
            searchTrigger.addEventListener('click', () => {
                searchOverlay.classList.add('open');
                setTimeout(() => {
                    if (searchInput) searchInput.focus();
                }, 100);
            });
        }

        if (searchClose && searchOverlay) {
            searchClose.addEventListener('click', () => {
                searchOverlay.classList.remove('open');
            });
        }

        if (searchOverlay) {
            searchOverlay.addEventListener('click', (e) => {
                if (e.target === searchOverlay) {
                    searchOverlay.classList.remove('open');
                }
            });
        }
    } catch (e) {
        console.error("Search overlay initialization failed:", e);
    }

    // --- Hero Slider Logic ---
    try {
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.dot');
        let currentSlide = 0;
        let slideInterval;

        if (slides.length > 0) {
            const showSlide = (n) => {
                slides.forEach(slide => slide.classList.remove('active'));
                dots.forEach(dot => dot.classList.remove('active'));
                
                currentSlide = (n + slides.length) % slides.length;
                slides[currentSlide].classList.add('active');
                if (dots[currentSlide]) {
                    dots[currentSlide].classList.add('active');
                }
            };

            const nextSlide = () => {
                showSlide(currentSlide + 1);
            };

            const startSlideShow = () => {
                slideInterval = setInterval(nextSlide, 5000);
            };

            const resetSlideShow = () => {
                clearInterval(slideInterval);
                startSlideShow();
            };

            showSlide(0);
            startSlideShow();

            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    showSlide(index);
                    resetSlideShow();
                });
            });
        }
    } catch (e) {
        console.error("Hero slider initialization failed:", e);
    }

    // --- Gallery Filtering Logic ---
    try {
        const filterButtons = document.querySelectorAll('.filter-btn');
        const galleryItems = document.querySelectorAll('.gallery-item');

        if (filterButtons.length > 0 && galleryItems.length > 0) {
            filterButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    const filterValue = btn.getAttribute('data-filter');

                    galleryItems.forEach(item => {
                        const category = item.getAttribute('data-category');
                        if (filterValue === 'all' || category === filterValue) {
                            item.style.display = 'block';
                            item.style.opacity = '0';
                            setTimeout(() => {
                                item.style.transition = 'opacity 0.4s ease';
                                item.style.opacity = '1';
                            }, 50);
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
        }
    } catch (e) {
        console.error("Gallery filtering initialization failed:", e);
    }

    // --- Image Lightbox Logic ---
    try {
        const galleryItems = document.querySelectorAll('.gallery-item');
        const lightbox = document.getElementById('lightbox');
        const lightboxImg = document.getElementById('lightbox-img');
        const lightboxCaption = document.getElementById('lightbox-caption');
        const lightboxClose = document.getElementById('lightbox-close');

        if (galleryItems.length > 0 && lightbox && lightboxImg) {
            galleryItems.forEach(item => {
                item.addEventListener('click', () => {
                    const img = item.querySelector('img');
                    if (img) {
                        lightboxImg.src = img.src;
                        const title = item.querySelector('h4') ? item.querySelector('h4').textContent : '';
                        if (lightboxCaption) {
                            lightboxCaption.textContent = title;
                        }
                        lightbox.style.display = 'flex';
                    }
                });
            });

            if (lightboxClose) {
                lightboxClose.addEventListener('click', () => {
                    lightbox.style.display = 'none';
                });
            }

            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    lightbox.style.display = 'none';
                }
            });
        }
    } catch (e) {
        console.error("Lightbox initialization failed:", e);
    }

    // --- Number Counter Animation ---
    try {
        const counters = document.querySelectorAll('.counter');
        const speed = 200;

        if (counters.length > 0) {
            const runCounter = () => {
                counters.forEach(counter => {
                    const updateCount = () => {
                        const target = +counter.getAttribute('data-target') || 0;
                        const count = +counter.innerText || 0;
                        const inc = target / speed || 1;

                        if (count < target) {
                            counter.innerText = Math.ceil(count + inc);
                            setTimeout(updateCount, 15);
                        } else {
                            counter.innerText = target;
                        }
                    };
                    updateCount();
                });
            };

            let animated = false;
            const checkScroll = () => {
                const statsSection = document.querySelector('.stats-section');
                if (statsSection) {
                    const rect = statsSection.getBoundingClientRect();
                    const viewHeight = Math.max(document.documentElement.clientHeight, window.innerHeight);
                    
                    if (rect.top <= viewHeight && rect.bottom >= 0 && !animated) {
                        runCounter();
                        animated = true;
                    }
                }
            };

            window.addEventListener('scroll', checkScroll);
            checkScroll();
        }
    } catch (e) {
        console.error("Counters initialization failed:", e);
    }

    // --- Portal Sidebar Scroll Position Persistence ---
    try {
        const sidebarPortal = document.querySelector('.sidebar-portal');
        if (sidebarPortal) {
            const savedScroll = safeStorage.getItem('portalSidebarScrollTop');
            if (savedScroll) {
                sidebarPortal.scrollTop = parseInt(savedScroll, 10);
            }
            sidebarPortal.addEventListener('scroll', () => {
                safeStorage.setItem('portalSidebarScrollTop', sidebarPortal.scrollTop);
            });
        }
    } catch (e) {
        console.error("Sidebar scroll persistence initialization failed:", e);
    }

    // --- Window Scroll Position Persistence ---
    let isRestoringScroll = false;
    let isUnloading = false;
    let pageKey = "";
    
    try {
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        pageKey = window.location.pathname + window.location.search;
        const savedPageKey = safeStorage.getItem('lastPageKey');
        const savedWindowScroll = safeStorage.getItem('windowScrollTop');

        if (savedPageKey === pageKey && savedWindowScroll) {
            isRestoringScroll = true;
            const scrollTarget = parseInt(savedWindowScroll, 10);
            
            if (window.scrollY !== scrollTarget) {
                window.scrollTo(0, scrollTarget);
            }
            
            window.addEventListener('load', () => {
                if (window.scrollY !== scrollTarget) {
                    window.scrollTo(0, scrollTarget);
                }
                setTimeout(() => {
                    isRestoringScroll = false;
                }, 50);
            });
            
            setTimeout(() => {
                isRestoringScroll = false;
            }, 150);
        }
    } catch (e) {
        console.error("Scroll restoration logic failed:", e);
    }
    
    window.addEventListener('beforeunload', () => {
        isUnloading = true;
    });

    window.addEventListener('scroll', () => {
        try {
            if (isRestoringScroll || isUnloading || !pageKey) return;
            safeStorage.setItem('lastPageKey', pageKey);
            safeStorage.setItem('windowScrollTop', window.scrollY);
        } catch (e) {}
    });

    // --- Smooth Transition on Link Clicks ---
    try {
        const preloader = document.getElementById('preloader');
        
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (link && 
                link.href && 
                !link.href.startsWith('javascript:') && 
                !link.href.startsWith('tel:') && 
                !link.href.startsWith('mailto:') && 
                !link.hash && 
                link.target !== '_blank' &&
                link.hostname === window.location.hostname
            ) {
                e.preventDefault();
                isUnloading = true;
                const targetUrl = link.href;
                if (preloader) {
                    preloader.style.display = 'flex';
                    preloader.offsetHeight; // Force reflow
                    preloader.classList.remove('fade-out');
                }
                document.body.classList.add('loading-active');
                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 200);
            }
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                document.body.classList.remove('loading-active');
                if (preloader) {
                    preloader.classList.add('fade-out');
                }
            }
        });
    } catch (e) {
        console.error("Link transition click handler initialization failed:", e);
    }

    // --- Form Submission Loaders ---
    try {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            
            if (form.classList.contains('form-submitting')) {
                e.preventDefault();
                return;
            }
            
            isUnloading = true;
            form.classList.add('form-submitting');
            form.classList.add('form-submitting-container');
            
            let overlay = form.querySelector('.form-submitting-overlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.className = 'form-submitting-overlay';
                overlay.innerHTML = '<div class="form-submitting-spinner"></div>';
                form.appendChild(overlay);
            }
            
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach(btn => {
                btn.classList.add('btn-loading');
            });
        });
    } catch (e) {
        console.error("Form submit loaders initialization failed:", e);
    }
};

// Safe bulletproof execution
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
} else {
    initApp();
}
