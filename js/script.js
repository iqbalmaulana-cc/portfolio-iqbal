/* ========== 1. KEPALA HALAMAN: berubah saat halaman digulir ========== */
const header = document.getElementById('header');

window.addEventListener('scroll', () => {
  header.classList.toggle('scrolled', window.scrollY > 40);
});

/* ========== 2. MENU HP: buka/tutup ========== */
const navToggle = document.getElementById('navToggle');
const navMenu = document.getElementById('navMenu');

function closeNavMenu() {
  navMenu.classList.remove('open');
  navToggle.setAttribute('aria-expanded', 'false');
  navToggle.setAttribute('aria-label', 'Buka menu');
}

navToggle.addEventListener('click', () => {
  const isOpen = navMenu.classList.toggle('open');
  navToggle.setAttribute('aria-expanded', String(isOpen));
  navToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
});

// Tutup menu otomatis setelah salah satu link diklik
navMenu.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', closeNavMenu);
});

// Tutup menu saat pengguna mengklik di luar navbar atau menekan tombol Escape
document.addEventListener('click', event => {
  if (navMenu.classList.contains('open') && !header.contains(event.target)) {
    closeNavMenu();
  }
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && navMenu.classList.contains('open')) {
    closeNavMenu();
    navToggle.focus();
  }
});

/* ========== 2A. MARQUEE LOGO AI DI LAYAR MOBILE ========== */
const aiMarquee = document.querySelector('[data-ai-marquee]');

if (aiMarquee) {
  const mobileViewport = window.matchMedia('(max-width: 800px)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const pressedKeys = new Set();
  let activePointerId = null;

  const updateAiMarqueeAccess = () => {
    const isMobileMotionEnabled = mobileViewport.matches && !reducedMotion.matches;
    if (!isMobileMotionEnabled) {
      activePointerId = null;
      pressedKeys.clear();
      aiMarquee.classList.remove('is-paused');
      aiMarquee.removeAttribute('role');
      aiMarquee.removeAttribute('tabindex');
      aiMarquee.removeAttribute('aria-label');
      aiMarquee.removeAttribute('aria-disabled');
      aiMarquee.removeAttribute('aria-pressed');
      return;
    }

    aiMarquee.setAttribute('role', 'button');
    aiMarquee.tabIndex = 0;
    aiMarquee.setAttribute('aria-label', 'Tekan dan tahan untuk menjeda animasi logo AI');
    aiMarquee.setAttribute('aria-pressed', String(aiMarquee.classList.contains('is-paused')));
  };

  const updateAiMarqueePause = () => {
    const shouldPause = mobileViewport.matches
      && !reducedMotion.matches
      && (activePointerId !== null || pressedKeys.size > 0);
    aiMarquee.classList.toggle('is-paused', shouldPause);
    updateAiMarqueeAccess();
  };

  aiMarquee.addEventListener('pointerdown', event => {
    if (!mobileViewport.matches || reducedMotion.matches || !event.isPrimary || event.button !== 0) {
      return;
    }

    activePointerId = event.pointerId;
    updateAiMarqueePause();
  });
  aiMarquee.addEventListener('pointerleave', event => {
    if (event.pointerId !== activePointerId) {
      return;
    }

    activePointerId = null;
    updateAiMarqueePause();
  });
  window.addEventListener('pointerup', event => {
    if (event.pointerId !== activePointerId) {
      return;
    }

    activePointerId = null;
    updateAiMarqueePause();
  });
  window.addEventListener('pointercancel', event => {
    if (event.pointerId !== activePointerId) {
      return;
    }

    activePointerId = null;
    updateAiMarqueePause();
  });
  aiMarquee.addEventListener('keydown', event => {
    if (!mobileViewport.matches || reducedMotion.matches || (event.key !== 'Enter' && event.key !== ' ')) {
      return;
    }

    event.preventDefault();
    pressedKeys.add(event.key);
    updateAiMarqueePause();
  });
  aiMarquee.addEventListener('keyup', event => {
    if (!pressedKeys.delete(event.key)) {
      return;
    }

    event.preventDefault();
    updateAiMarqueePause();
  });

  window.addEventListener('blur', () => {
    activePointerId = null;
    pressedKeys.clear();
    updateAiMarqueePause();
  });
  mobileViewport.addEventListener('change', updateAiMarqueePause);
  reducedMotion.addEventListener('change', updateAiMarqueePause);
  updateAiMarqueeAccess();
}

/* ========== 3. ANIMASI MUNCUL SAAT DIGULIR ========== */
// Anak dari elemen [data-stagger] muncul bergantian (jeda 100ms per item)
document.querySelectorAll('[data-stagger]').forEach(parent => {
  [...parent.children].forEach((child, i) => {
    child.classList.add('reveal');
    child.style.transitionDelay = `${i * 100}ms`;
  });
});

// Pengamat: tambahkan kelas "show" ketika elemen masuk layar
const revealObserver = new IntersectionObserver((entries, observer) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('show');
      observer.unobserve(entry.target);   // Animasi berjalan sekali saja
    }
  });
}, { threshold: 0.15 });

document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

/* ========== 4. MENU AKTIF: menandai bagian yang sedang dilihat ========== */
const sections = document.querySelectorAll('main section[id]');
const navLinks = document.querySelectorAll('.nav-link');

const sectionObserver = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      navLinks.forEach(link => {
        link.classList.toggle('active', link.getAttribute('href') === `#${entry.target.id}`);
      });
    }
  });
}, { rootMargin: '-45% 0px -50% 0px' });

sections.forEach(section => sectionObserver.observe(section));

/* ========== 5. RINCIAN PENCAPAIAN ========== */
const achievementDetailsButtons = document.querySelectorAll('.achievement-details');

function updateAchievementDetails() {
  achievementDetailsButtons.forEach(button => {
    const paragraph = document.getElementById(button.getAttribute('aria-controls'));

    if (!paragraph) {
      return;
    }

    const wasExpanded = button.getAttribute('aria-expanded') === 'true';
    paragraph.classList.remove('is-collapsed');
    const fullHeight = paragraph.getBoundingClientRect().height;
    paragraph.classList.add('is-collapsed');
    const collapsedHeight = paragraph.getBoundingClientRect().height;
    const hasMoreText = fullHeight > collapsedHeight + 1;

    button.hidden = !hasMoreText;
    if (wasExpanded && hasMoreText) {
      paragraph.classList.remove('is-collapsed');
      button.textContent = 'Less';
      return;
    }

    button.setAttribute('aria-expanded', 'false');
    button.textContent = 'Details';
  });
}

achievementDetailsButtons.forEach(button => {
  button.addEventListener('click', () => {
    const isExpanding = button.getAttribute('aria-expanded') !== 'true';

    achievementDetailsButtons.forEach(otherButton => {
      const paragraph = document.getElementById(otherButton.getAttribute('aria-controls'));
      const shouldExpand = otherButton === button && isExpanding;

      otherButton.setAttribute('aria-expanded', String(shouldExpand));
      otherButton.textContent = shouldExpand ? 'Less' : 'Details';
      paragraph.classList.toggle('is-collapsed', !shouldExpand);
    });
  });
});

updateAchievementDetails();
window.addEventListener('resize', updateAchievementDetails);
if (document.fonts && document.fonts.ready) {
  document.fonts.ready.then(updateAchievementDetails);
}

/* ========== 6. CAROUSEL CREATIVE TOOLS ========== */
document.querySelectorAll('[data-soft-carousel]').forEach(carousel => {
  const track = carousel.querySelector('[data-soft-carousel-track]');
  const previousButton = carousel.querySelector('[data-soft-carousel-prev]');
  const nextButton = carousel.querySelector('[data-soft-carousel-next]');
  const pagination = carousel.querySelector('[data-soft-carousel-pagination]');

  if (!track || !previousButton || !nextButton || !pagination) {
    return;
  }

  const cards = Array.from(track.querySelectorAll('.soft-border'));
  const pageButtons = cards.map((card, index) => {
    const title = card.querySelector('.soft-tool-details p');
    const label = title ? title.textContent.replace(/\s+/g, ' ').trim() : `Kartu ${index + 1}`;
    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'soft-carousel-page';
    button.setAttribute('aria-label', `Ke kartu ${index + 1} dari ${cards.length}: ${label}`);
    button.setAttribute('aria-controls', track.id);
    button.setAttribute('aria-current', 'false');
    pagination.append(button);

    button.addEventListener('click', () => {
      const trackLeft = track.getBoundingClientRect().left;
      const cardLeft = card.getBoundingClientRect().left;
      track.scrollTo({
        left: track.scrollLeft + cardLeft - trackLeft,
        behavior: 'smooth'
      });
    });

    return button;
  });

  const updateControls = () => {
    const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
    previousButton.disabled = track.scrollLeft <= 1;
    nextButton.disabled = track.scrollLeft >= maxScroll - 1;

    const trackLeft = track.getBoundingClientRect().left;
    let activeIndex = 0;
    let closestDistance = Infinity;

    cards.forEach((card, index) => {
      const distance = Math.abs(card.getBoundingClientRect().left - trackLeft);
      if (distance < closestDistance) {
        closestDistance = distance;
        activeIndex = index;
      }
    });

    pageButtons.forEach((button, index) => {
      button.setAttribute('aria-current', String(index === activeIndex));
    });
  };

  const scrollDistance = () => {
    const card = track.querySelector('.soft-border');
    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
    return card ? card.getBoundingClientRect().width + gap : track.clientWidth;
  };

  previousButton.addEventListener('click', () => {
    track.scrollBy({ left: -scrollDistance(), behavior: 'smooth' });
  });
  nextButton.addEventListener('click', () => {
    track.scrollBy({ left: scrollDistance(), behavior: 'smooth' });
  });
  track.addEventListener('scroll', () => {
    window.requestAnimationFrame(updateControls);
  }, { passive: true });
  window.addEventListener('resize', updateControls);
  updateControls();
});

/* ========== 7. PENGURUTAN GALERI BERDASARKAN KATEGORI ========== */
const gallerySortToggle = document.querySelector('[data-gallery-sort-toggle]');
const gallerySortMenu = document.querySelector('[data-gallery-sort-menu]');
const gallerySortOptions = document.querySelectorAll('[data-gallery-sort]');
const galleryGrid = document.querySelector('.gallery-grid');
const galleryCards = galleryGrid
  ? Array.from(galleryGrid.querySelectorAll('.gallery-card[data-gallery-category]'))
  : [];

function closeGallerySortMenu() {
  if (!gallerySortToggle || !gallerySortMenu) {
    return;
  }

  gallerySortMenu.hidden = true;
  gallerySortToggle.setAttribute('aria-expanded', 'false');
}

if (gallerySortToggle && gallerySortMenu && galleryGrid) {
  gallerySortToggle.addEventListener('click', () => {
    const isExpanded = gallerySortToggle.getAttribute('aria-expanded') === 'true';
    gallerySortMenu.hidden = isExpanded;
    gallerySortToggle.setAttribute('aria-expanded', String(!isExpanded));
  });

  gallerySortOptions.forEach(button => {
    button.addEventListener('click', () => {
      const category = button.dataset.gallerySort;
      const orderedCards = [
        ...galleryCards.filter(card => card.dataset.galleryCategory === category),
        ...galleryCards.filter(card => card.dataset.galleryCategory !== category)
      ];
      const fragment = document.createDocumentFragment();
      const emptyState = galleryGrid.querySelector('.gallery-empty');

      orderedCards.forEach(card => fragment.append(card));
      galleryGrid.insertBefore(fragment, emptyState);

      gallerySortOptions.forEach(option => {
        option.setAttribute('aria-pressed', String(option === button));
      });

      closeGallerySortMenu();
      gallerySortToggle.focus();
    });
  });

  document.addEventListener('click', event => {
    if (!gallerySortMenu.hidden
      && !gallerySortToggle.contains(event.target)
      && !gallerySortMenu.contains(event.target)) {
      closeGallerySortMenu();
    }
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !gallerySortMenu.hidden) {
      closeGallerySortMenu();
      gallerySortToggle.focus();
    }
  });
}

/* ========== 8. PRATINJAU GAMBAR PENCAPAIAN & GALERI ========== */
const imagePreviewDialog = document.getElementById('imagePreviewDialog');
const imagePreviewContent = document.getElementById('imagePreviewContent');
const imagePreviewClose = document.querySelector('.image-preview-close');
const previewableImages = document.querySelectorAll('.achievement-image img, .gallery-image img');

if (imagePreviewDialog && imagePreviewContent && imagePreviewClose && typeof imagePreviewDialog.showModal === 'function') {
  const openImagePreview = image => {
    imagePreviewContent.src = image.src;
    imagePreviewContent.alt = image.alt;
    imagePreviewDialog.showModal();
  };

  previewableImages.forEach(image => {
    image.setAttribute('role', 'button');
    image.setAttribute('tabindex', '0');
    image.setAttribute('aria-haspopup', 'dialog');
    image.setAttribute('aria-label', `Buka ${image.alt || 'gambar'} dalam pratinjau`);
    image.addEventListener('click', () => openImagePreview(image));
    image.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        openImagePreview(image);
      }
    });
  });

  imagePreviewClose.addEventListener('click', () => imagePreviewDialog.close());
  imagePreviewDialog.addEventListener('click', event => {
    if (event.target === imagePreviewDialog) {
      imagePreviewDialog.close();
    }
  });
  imagePreviewDialog.addEventListener('close', () => {
    imagePreviewContent.removeAttribute('src');
    imagePreviewContent.alt = '';
  });
}
