/* ========== 1. KEPALA HALAMAN: berubah saat halaman digulir ========== */
const header = document.getElementById('header');

window.addEventListener('scroll', () => {
  header.classList.toggle('scrolled', window.scrollY > 40);
});

/* ========== 2. MENU HP: buka/tutup ========== */
const navToggle = document.getElementById('navToggle');
const navMenu = document.getElementById('navMenu');

navToggle.addEventListener('click', () => {
  const isOpen = navMenu.classList.toggle('open');
  navToggle.setAttribute('aria-expanded', String(isOpen));
  navToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
});

// Tutup menu otomatis setelah salah satu link diklik
navMenu.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => {
    navMenu.classList.remove('open');
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.setAttribute('aria-label', 'Buka menu');
  });
});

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

  if (!track || !previousButton || !nextButton) {
    return;
  }

  const updateControls = () => {
    const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
    previousButton.disabled = track.scrollLeft <= 1;
    nextButton.disabled = track.scrollLeft >= maxScroll - 1;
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

/* ========== 7. PENYARING GALERI: klasifikasi sumber edit ========== */
const galleryFilterButtons = document.querySelectorAll('[data-gallery-filter]');
const galleryCards = document.querySelectorAll('.gallery-card[data-sumber-edit]');
const galleryFilterEmpty = document.querySelector('[data-gallery-filter-empty]');

galleryFilterButtons.forEach(button => {
  button.addEventListener('click', () => {
    const filter = button.dataset.galleryFilter;
    let visibleCount = 0;

    galleryCards.forEach(card => {
      const matches = filter === 'all' || card.dataset.sumberEdit === filter;
      card.hidden = !matches;

      if (matches) {
        visibleCount += 1;
        card.classList.add('show');
      }
    });

    galleryFilterButtons.forEach(filterButton => {
      const isActive = filterButton === button;
      filterButton.classList.toggle('active', isActive);
      filterButton.setAttribute('aria-pressed', String(isActive));
    });

    if (galleryFilterEmpty) {
      galleryFilterEmpty.hidden = visibleCount > 0;
    }
  });
});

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
