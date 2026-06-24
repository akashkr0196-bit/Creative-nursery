// Admin Dashboard JavaScript

document.addEventListener('DOMContentLoaded', () => {

    // 1. Sidebar Toggler for Mobile
    const toggleSidebarBtn = document.getElementById('toggle-sidebar');
    const adminSidebar = document.querySelector('.admin-sidebar');

    if (toggleSidebarBtn && adminSidebar) {
        toggleSidebarBtn.addEventListener('click', () => {
            adminSidebar.classList.toggle('active');
        });
    }

    // 2. Modal Helper Functions
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
        }
    };

    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
        }
    };

    // Close modal on click outside modal content
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    });

    // 3. Image File Live Preview Helper
    window.previewImage = function(fileInput, previewId) {
        const preview = document.getElementById(previewId);
        if (fileInput.files && fileInput.files[0] && preview) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.add('active');
            };
            
            reader.readAsDataURL(fileInput.files[0]);
        }
    };

    // 4. Delete Confirmation - Now handled by notifications.js (styled dialog)
    // window.confirmDelete is defined in notifications.js

    // 5. Populate Edit Notice Modal
    window.editNotice = function(id, title, content, isPinned) {
        const form = document.getElementById('editNoticeForm');
        if (form) {
            form.querySelector('[name="id"]').value = id;
            form.querySelector('[name="title"]').value = title;
            form.querySelector('[name="content"]').value = content;
            form.querySelector('[name="is_pinned"]').value = isPinned;
            openModal('editNoticeModal');
        }
    };

    // 6. Populate Edit Staff Modal
    window.editStaff = function(id, name, designation, qualification, currentImage) {
        const form = document.getElementById('editStaffForm');
        if (form) {
            form.querySelector('[name="id"]').value = id;
            form.querySelector('[name="name"]').value = name;
            form.querySelector('[name="designation"]').value = designation;
            form.querySelector('[name="qualification"]').value = qualification;
            
            // Image Preview
            const preview = document.getElementById('edit-staff-preview');
            if (preview && currentImage) {
                preview.src = '../' + currentImage;
                preview.classList.add('active');
            }
            openModal('editStaffModal');
        }
    };

    // 7. Populate Edit Student Modal
    window.editStudent = function(id, rollNo, name, studentClass, email, phone, fatherName, motherName, whatsappNo, aadharNo, address, status, photoPath) {
        const form = document.getElementById('editStudentForm');
        if (form) {
            form.querySelector('[name="id"]').value = id;
            form.querySelector('[name="roll_no"]').value = rollNo;
            form.querySelector('[name="name"]').value = name;
            form.querySelector('[name="class"]').value = studentClass;
            form.querySelector('[name="email"]').value = email;
            form.querySelector('[name="phone"]').value = phone;
            form.querySelector('[name="father_name"]').value = fatherName;
            form.querySelector('[name="mother_name"]').value = motherName;
            form.querySelector('[name="whatsapp_no"]').value = whatsappNo;
            form.querySelector('[name="aadhar_no"]').value = aadharNo;
            form.querySelector('[name="address"]').value = address;
            form.querySelector('[name="status"]').value = status;
            
            // Photo preview setup
            const preview = document.getElementById('edit-photo-preview');
            if (preview) {
                preview.src = photoPath ? '../' + photoPath : '../assets/images/default-avatar.png';
            }
            openModal('editStudentModal');
        }
    };

    // 8. Alert auto-fadeout - Now handled by notifications.js (toast conversion)

    // 9. Persist sidebar scroll position across page reloads
    const sidebarMenuWrapper = document.querySelector('.sidebar-menu-wrapper');
    if (sidebarMenuWrapper) {
        // Restore scroll position
        const savedScrollTop = localStorage.getItem('sidebarScrollTop');
        if (savedScrollTop) {
            sidebarMenuWrapper.scrollTop = parseInt(savedScrollTop, 10);
        }

        // Save scroll position on scroll event (robustly handles click, refresh, and form submissions)
        sidebarMenuWrapper.addEventListener('scroll', () => {
            localStorage.setItem('sidebarScrollTop', sidebarMenuWrapper.scrollTop);
        });
    }

    // 10. Persist window scroll position across reloads on the same page
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    const pageKey = window.location.pathname + window.location.search;
    const savedPageKey = localStorage.getItem('adminLastPageKey');
    const savedWindowScroll = localStorage.getItem('adminWindowScrollTop');

    let isAdminRestoringScroll = false;
    let isAdminUnloading = false;
    
    if (savedPageKey === pageKey && savedWindowScroll) {
        isAdminRestoringScroll = true;
        const scrollTarget = parseInt(savedWindowScroll, 10);
        
        // Scroll once instantly if not already there
        if (window.scrollY !== scrollTarget) {
            window.scrollTo(0, scrollTarget);
        }
        
        // Scroll again on load to catch dynamic height renders
        window.addEventListener('load', () => {
            if (window.scrollY !== scrollTarget) {
                window.scrollTo(0, scrollTarget);
            }
            setTimeout(() => {
                isAdminRestoringScroll = false;
            }, 50);
        });
        
        setTimeout(() => {
            isAdminRestoringScroll = false;
        }, 150);
    } else {
        isAdminRestoringScroll = false;
    }
    
    window.addEventListener('beforeunload', () => {
        isAdminUnloading = true;
    });

    // 11. Modern Loading System Logic
    const preloader = document.getElementById('preloader');
    
    // Hide preloader and transition skeletons to real content
    const stopLoading = () => {
        if (preloader) {
            preloader.classList.add('fade-out');
            setTimeout(() => {
                preloader.style.display = 'none';
            }, 350);
        }
        // Grace period for skeleton shimmer display
        setTimeout(() => {
            document.body.classList.remove('loading-active');
        }, 300);
    };

    // Trigger load stop on window load (or DOMContentLoaded + minor delay)
    if (document.readyState === 'complete') {
        stopLoading();
    } else {
        window.addEventListener('load', stopLoading);
        // Fallback: don't stay loading forever if some asset fails
        setTimeout(stopLoading, 2000);
    }

    // Handle smooth page transition transitions on link clicks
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
            isAdminUnloading = true;
            const targetUrl = link.href;
            if (preloader) {
                preloader.style.display = 'flex';
                // Force layout reflow
                preloader.offsetHeight;
                preloader.classList.remove('fade-out');
            }
            document.body.classList.add('loading-active');
            setTimeout(() => {
                window.location.href = targetUrl;
            }, 200);
        }
    });

    // Handle browser back/forward buttons (bfcache recovery)
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.body.classList.remove('loading-active');
            if (preloader) {
                preloader.classList.add('fade-out');
            }
        }
    });

    // Form submission loaders and button loading states
    document.addEventListener('submit', (e) => {
        const form = e.target;
        
        // Prevent double submit and apply loaders
        if (form.classList.contains('form-submitting')) {
            e.preventDefault();
            return;
        }
        
        isAdminUnloading = true;
        form.classList.add('form-submitting');
        
        // Add form submitting container wrapper helper
        form.classList.add('form-submitting-container');
        
        // Inject submitting overlay spinner
        let overlay = form.querySelector('.form-submitting-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'form-submitting-overlay';
            overlay.innerHTML = '<div class="form-submitting-spinner"></div>';
            form.appendChild(overlay);
        }
        
        // Add loading state to submit buttons inside this form
        const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        submitBtns.forEach(btn => {
            btn.classList.add('btn-loading');
        });
    });

    window.addEventListener('scroll', () => {
        if (isAdminRestoringScroll || isAdminUnloading) return; // Do not overwrite while restoring or unloading!
        localStorage.setItem('adminLastPageKey', pageKey);
        localStorage.setItem('adminWindowScrollTop', window.scrollY);
    });
});
