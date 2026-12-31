/**
 * CampusTrace — Vanilla JavaScript Interactions
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. User Dropdown Menu
  document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
    const trigger = dropdown.querySelector('[data-dropdown-toggle]');
    const menu = dropdown.querySelector('[data-dropdown-menu]');
    if (!trigger || !menu) return;

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !menu.classList.contains('open');
      closeAllDropdowns();
      if (willOpen) {
        menu.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });
  });

  function closeAllDropdowns() {
    document.querySelectorAll('[data-dropdown-menu].open').forEach((menu) => {
      menu.classList.remove('open');
      const toggle = menu.parentElement?.querySelector('[data-dropdown-toggle]');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
    });
  }

  document.addEventListener('click', closeAllDropdowns);

  // 2. Mobile Public Navigation Toggle
  const mobileToggle = document.getElementById('mobileNavToggle');
  const mobileDrawer = document.getElementById('mobileNavDrawer');
  if (mobileToggle && mobileDrawer) {
    mobileToggle.addEventListener('click', () => {
      const open = mobileDrawer.classList.toggle('open');
      mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      mobileDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    });
  }

  // 3. Dashboard Sidebar Mobile Toggle
  const sidebarToggle = document.getElementById('sidebarToggleBtn');
  const dashboardSidebar = document.getElementById('dashboardSidebar');
  if (sidebarToggle && dashboardSidebar) {
    sidebarToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = dashboardSidebar.classList.toggle('open');
      sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
      if (
        dashboardSidebar.classList.contains('open') &&
        !dashboardSidebar.contains(e.target) &&
        e.target !== sidebarToggle
      ) {
        dashboardSidebar.classList.remove('open');
        sidebarToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // 4. Flash Alert Dismiss & Gentle Auto-Hide
  document.querySelectorAll('.alert').forEach((alertEl) => {
    const closeBtn = alertEl.querySelector('.alert-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => alertEl.remove());
    }
    if (alertEl.dataset.autoDismiss === 'true' && alertEl.classList.contains('alert-success')) {
      setTimeout(() => {
        alertEl.style.transition = 'opacity 250ms ease';
        alertEl.style.opacity = '0';
        setTimeout(() => alertEl.remove(), 260);
      }, 6500);
    }
  });

  // 5. Image Upload Dropzone & Live Preview
  document.querySelectorAll('[data-image-upload]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const preview = zone.querySelector('.upload-preview');
    const previewImg = preview?.querySelector('img');
    const previewName = preview?.querySelector('[data-file-name]');
    const previewMeta = preview?.querySelector('[data-file-meta]');

    if (!input) return;

    zone.addEventListener('click', (e) => {
      if (e.target.closest('[data-clear-upload]')) return;
      input.click();
    });

    zone.addEventListener('dragover', (e) => {
      e.preventDefault();
      zone.classList.add('dragover');
    });

    zone.addEventListener('dragleave', () => {
      zone.classList.remove('dragover');
    });

    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer?.files?.length) {
        input.files = e.dataTransfer.files;
        handleFilePreview(input.files[0]);
      }
    });

    input.addEventListener('change', () => {
      if (input.files && input.files[0]) {
        handleFilePreview(input.files[0]);
      }
    });

    const clearBtn = zone.querySelector('[data-clear-upload]');
    if (clearBtn) {
      clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        input.value = '';
        if (preview) preview.classList.remove('visible');
      });
    }

    function handleFilePreview(file) {
      const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!validTypes.includes(file.type)) {
        alert('Please choose a valid JPG, PNG, or WebP image.');
        input.value = '';
        return;
      }
      const mb = (file.size / (1024 * 1024)).toFixed(2);
      if (previewName) previewName.textContent = file.name;
      if (previewMeta) previewMeta.textContent = `${mb} MB • Ready to upload`;

      if (previewImg) {
        const reader = new FileReader();
        reader.onload = (ev) => {
          previewImg.src = ev.target?.result || '';
          if (preview) preview.classList.add('visible');
        };
        reader.readAsDataURL(file);
      }
    }
  });

  // 6. Custom Location Input Toggle on Report Forms
  document.querySelectorAll('[data-location-select]').forEach((select) => {
    const targetId = select.dataset.locationSelect;
    const customGroup = targetId ? document.getElementById(targetId) : null;
    if (!customGroup) return;

    const customInput = customGroup.querySelector('input');
    const syncCustom = () => {
      const isOther = select.value === '__other__';
      customGroup.style.display = isOther ? 'block' : 'none';
      if (customInput) {
        customInput.required = isOther;
      }
    };
    select.addEventListener('change', syncCustom);
    syncCustom();
  });

  // 7. Password Visibility Toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
  });

  // 8. Accessible Modals & Lightbox
  document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const modal = document.getElementById(trigger.dataset.modalOpen);
      if (modal) {
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
      }
    });
  });

  document.querySelectorAll('[data-lightbox-src]').forEach((img) => {
    img.addEventListener('click', () => {
      const modal = document.getElementById('imageLightboxModal');
      const target = document.getElementById('lightboxTargetImg');
      if (modal && target) {
        target.src = img.dataset.lightboxSrc;
        target.alt = img.alt || 'Item Photo';
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
      }
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((modal) => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal || e.target.closest('[data-modal-close]')) {
        modal.classList.remove('open');
        document.body.style.overflow = '';
      }
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
      document.body.style.overflow = '';
      closeAllDropdowns();
    }
  });

  // 9. FAQ Accordion
  document.querySelectorAll('[data-accordion] .faq-trigger').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.faq-item');
      if (item) {
        const isOpen = item.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      }
    });
  });

  // 10. Confirmation Dialogs on Destructive Form Submits
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    const eventName = el.tagName === 'FORM' ? 'submit' : 'click';
    el.addEventListener(eventName, (e) => {
      const msg = el.dataset.confirm || 'Are you sure you want to continue?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
});
