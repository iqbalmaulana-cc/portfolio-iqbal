/* ========== 2. MENU HP: buka/tutup ========== */
const header = document.getElementById('header');
const navToggle = document.getElementById('navToggle');
const navMenu = document.getElementById('navMenu');

// Pergeseran foto hero mengikuti pointer secara halus pada perangkat desktop.
const hero = document.querySelector('.hero');
const heroImage = document.querySelector('.hero-image');
const heroMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointerQuery = window.matchMedia('(pointer: fine)');

if (hero && heroImage) {
  const resetHeroImage = () => {
    heroImage.style.setProperty('--hero-shift-x', '0px');
    heroImage.style.setProperty('--hero-shift-y', '0px');
  };

  const updateHeroParallax = event => {
    if (heroMotionQuery.matches || !finePointerQuery.matches) {
      resetHeroImage();
      return;
    }

    const bounds = hero.getBoundingClientRect();
    const x = ((event.clientX - bounds.left) / bounds.width - 0.5) * 12;
    const y = ((event.clientY - bounds.top) / bounds.height - 0.5) * 10;
    heroImage.style.setProperty('--hero-shift-x', `${x.toFixed(2)}px`);
    heroImage.style.setProperty('--hero-shift-y', `${y.toFixed(2)}px`);
  };

  hero.addEventListener('pointermove', updateHeroParallax, { passive: true });
  hero.addEventListener('pointerleave', resetHeroImage);
  heroMotionQuery.addEventListener('change', resetHeroImage);
}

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
// Anak dari elemen [data-stagger] muncul bergantian (jeda 50ms per item)
document.querySelectorAll('[data-stagger]').forEach(parent => {
  [...parent.children].forEach((child, i) => {
    child.classList.add('reveal');
    child.style.transitionDelay = `${i * 50}ms`;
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

  const AUTO_SLIDE_INTERVAL_MS = 3000;
  const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
  let autoSlideTimer = null;
  let isPointerInside = false;
  let isFocusInside = false;
  let isPointerDown = false;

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
      resetAutoSlide();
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

  // Hentikan timer pergeseran otomatis saat sedang dijeda atau nonaktif
  const stopAutoSlide = () => {
    if (autoSlideTimer !== null) {
      window.clearInterval(autoSlideTimer);
      autoSlideTimer = null;
    }
  };

  const canAutoSlide = () => (
    !reducedMotionQuery.matches
    && !document.hidden
    && !isPointerInside
    && !isFocusInside
    && !isPointerDown
  );

  // Geser satu kartu ke kanan, atau kembali ke awal setelah kartu terakhir
  const advanceCarousel = () => {
    const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
    if (maxScroll <= 1) {
      return;
    }

    if (track.scrollLeft >= maxScroll - 1) {
      track.scrollTo({ left: 0, behavior: 'smooth' });
      return;
    }

    track.scrollBy({ left: scrollDistance(), behavior: 'smooth' });
  };

  const startAutoSlide = () => {
    stopAutoSlide();
    if (!canAutoSlide()) {
      return;
    }

    autoSlideTimer = window.setInterval(advanceCarousel, AUTO_SLIDE_INTERVAL_MS);
  };

  const resetAutoSlide = () => {
    startAutoSlide();
  };

  previousButton.addEventListener('click', () => {
    track.scrollBy({ left: -scrollDistance(), behavior: 'smooth' });
    resetAutoSlide();
  });
  nextButton.addEventListener('click', () => {
    track.scrollBy({ left: scrollDistance(), behavior: 'smooth' });
    resetAutoSlide();
  });
  carousel.addEventListener('mouseenter', () => {
    isPointerInside = true;
    stopAutoSlide();
  });
  carousel.addEventListener('mouseleave', () => {
    isPointerInside = false;
    startAutoSlide();
  });
  carousel.addEventListener('focusin', () => {
    isFocusInside = true;
    stopAutoSlide();
  });
  carousel.addEventListener('focusout', event => {
    if (!carousel.contains(event.relatedTarget)) {
      isFocusInside = false;
      startAutoSlide();
    }
  });
  track.addEventListener('pointerdown', () => {
    isPointerDown = true;
    stopAutoSlide();
  });
  window.addEventListener('pointerup', () => {
    if (isPointerDown) {
      isPointerDown = false;
      startAutoSlide();
    }
  });
  window.addEventListener('pointercancel', () => {
    if (isPointerDown) {
      isPointerDown = false;
      startAutoSlide();
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stopAutoSlide();
    } else {
      startAutoSlide();
    }
  });
  reducedMotionQuery.addEventListener('change', startAutoSlide);
  track.addEventListener('scroll', () => {
    window.requestAnimationFrame(updateControls);
  }, { passive: true });
  window.addEventListener('resize', updateControls);
  updateControls();
  startAutoSlide();
});

/* ========== 7. PENGURUTAN GALERI BERDASARKAN KATEGORI ========== */
const gallerySortToggle = document.querySelector('[data-gallery-sort-toggle]');
const gallerySortMenu = document.querySelector('[data-gallery-sort-menu]');
const gallerySortOptions = document.querySelectorAll('[data-gallery-sort]');
const galleryGrid = document.querySelector('.gallery-grid');
const galleryCards = galleryGrid
  ? Array.from(galleryGrid.querySelectorAll('.gallery-card[data-gallery-category]'))
  : [];
const galleryTransitionElements = galleryCards.flatMap((card, index) => {
  const image = card.querySelector('.gallery-image img');
  return [
    { element: card, name: `gallery-card-${index}` },
    ...(image ? [{ element: image, name: `gallery-image-${index}` }] : [])
  ];
});
const originalGalleryTransitionNames = galleryTransitionElements.map(({ element }) => (
  element.style.getPropertyValue('view-transition-name')
));
let galleryTransitionVersion = 0;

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
      const sortGallery = () => {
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
      };

      if (typeof document.startViewTransition !== 'function'
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        sortGallery();
        return;
      }

      const transitionVersion = ++galleryTransitionVersion;

      galleryTransitionElements.forEach(({ element, name }) => {
        element.style.setProperty('view-transition-name', name);
      });

      const clearTransitionNames = () => {
        if (transitionVersion !== galleryTransitionVersion) {
          return;
        }

        galleryTransitionElements.forEach(({ element }, index) => {
          const previousName = originalGalleryTransitionNames[index];
          if (previousName) {
            element.style.setProperty('view-transition-name', previousName);
          } else {
            element.style.removeProperty('view-transition-name');
          }
        });
      };

      let transition;
      try {
        transition = document.startViewTransition(sortGallery);
      } catch (error) {
        clearTransitionNames();
        throw error;
      }
      transition.finished.then(clearTransitionNames, clearTransitionNames);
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
  let activePreviewImage = null;
  let viewTransitionNameIndex = 0;

  const runSharedImageTransition = callback => {
    if (typeof document.startViewTransition === 'function'
      && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      try {
        return document.startViewTransition(callback);
      } catch (error) {
        callback();
      }
    } else {
      callback();
    }

    return null;
  };

  const clearPreview = () => {
    if (activePreviewImage) {
      activePreviewImage.style.removeProperty('view-transition-name');
      activePreviewImage = null;
    }
    imagePreviewContent.style.removeProperty('view-transition-name');
    imagePreviewContent.removeAttribute('src');
    imagePreviewContent.alt = '';
  };

  const openImagePreview = image => {
    activePreviewImage = image;
    const transitionName = 'preview-image-' + viewTransitionNameIndex++;
    image.style.setProperty('view-transition-name', transitionName);
    imagePreviewContent.style.setProperty('view-transition-name', transitionName);

    runSharedImageTransition(() => {
      imagePreviewContent.src = image.src;
      imagePreviewContent.alt = image.alt;
      imagePreviewDialog.showModal();
    });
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

  const closeImagePreview = () => {
    const transition = runSharedImageTransition(() => imagePreviewDialog.close());
    if (transition) {
      transition.finished.then(clearPreview, clearPreview);
    } else {
      clearPreview();
    }
  };

  imagePreviewClose.addEventListener('click', closeImagePreview);
  imagePreviewDialog.addEventListener('click', event => {
    if (event.target === imagePreviewDialog) {
      closeImagePreview();
    }
  });
  imagePreviewDialog.addEventListener('cancel', event => {
    event.preventDefault();
    closeImagePreview();
  });
}
