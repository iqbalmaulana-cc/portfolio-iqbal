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

/* ========== 7. FILTER GALERI BERDASARKAN KATEGORI & ORIENTASI ========== */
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
  const jumpSortToggle = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    gallerySortToggle.classList.remove('is-jumping');
    void gallerySortToggle.offsetWidth;
    gallerySortToggle.classList.add('is-jumping');
  };

  gallerySortToggle.addEventListener('animationend', () => {
    gallerySortToggle.classList.remove('is-jumping');
  });

  gallerySortToggle.addEventListener('click', () => {
    const isExpanded = gallerySortToggle.getAttribute('aria-expanded') === 'true';
    gallerySortMenu.hidden = isExpanded;
    gallerySortToggle.setAttribute('aria-expanded', String(!isExpanded));
    jumpSortToggle();
  });

  gallerySortOptions.forEach(button => {
    button.addEventListener('click', () => {
      const sortGallery = () => {
        jumpSortToggle();
        const previousPositions = new Map(
          galleryCards.filter(card => !card.hidden).map(card => [card, card.getBoundingClientRect()])
        );
        galleryCards.forEach(card => card.getAnimations?.().forEach(animation => animation.cancel()));
        const sortBy = button.dataset.gallerySortBy;
        const isPressed = button.getAttribute('aria-pressed') === 'true';

        gallerySortOptions.forEach(option => {
          if (option.dataset.gallerySortBy === sortBy) {
            option.setAttribute('aria-pressed', 'false');
          }
        });
        button.setAttribute('aria-pressed', String(!isPressed));

        const activeOrientations = Array.from(gallerySortOptions)
          .filter(option => option.dataset.gallerySortBy === 'orientation'
            && option.getAttribute('aria-pressed') === 'true')
          .map(option => option.dataset.gallerySort);
        const activeCategories = Array.from(gallerySortOptions)
          .filter(option => option.dataset.gallerySortBy === 'category'
            && option.getAttribute('aria-pressed') === 'true')
          .map(option => option.dataset.gallerySort);
        let visibleCards = 0;

        galleryCards.forEach(card => {
          const matchesOrientation = activeOrientations.length === 0
            || activeOrientations.includes(card.dataset.orientasi);
          const matchesCategory = activeCategories.length === 0
            || activeCategories.includes(card.dataset.galleryCategory);
          card.hidden = !(matchesOrientation && matchesCategory);
          if (!card.hidden) visibleCards += 1;
        });

        const noResults = galleryGrid.querySelector('[data-gallery-no-results]');
        if (noResults) noResults.hidden = visibleCards > 0;

        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches
          && typeof Element.prototype.animate === 'function') {
          galleryCards.filter(card => !card.hidden).forEach(card => {
            const previous = previousPositions.get(card);
            const current = card.getBoundingClientRect();
            if (!previous) {
              card.animate([{ opacity: 0.2 }, { opacity: 1 }], {
                duration: 180,
                easing: 'ease-out'
              });
              return;
            }

            const deltaX = previous.left - current.left;
            const deltaY = previous.top - current.top;
            if (deltaX || deltaY) {
              card.animate([
                { transform: `translate(${deltaX}px, ${deltaY}px)` },
                { transform: 'translate(0, 0)' }
              ], { duration: 180, easing: 'ease-out' });
            }
          });
        }
      };

      sortGallery();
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
