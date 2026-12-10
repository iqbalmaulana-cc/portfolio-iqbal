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

/* ========== 5. PENYARING GALERI: klasifikasi sumber edit ========== */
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