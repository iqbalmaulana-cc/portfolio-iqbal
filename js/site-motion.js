/* Interaksi gerak bersama untuk halaman publik dan dashboard admin. */
const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

document.querySelectorAll('[data-stagger]').forEach(parent => {
  Array.from(parent.children)
    .filter(item => item.hasAttribute('data-stagger-item'))
    .forEach((item, index) => {
      item.classList.add('reveal');
      item.style.transitionDelay = motionPreference.matches ? '0ms' : `${index * 40}ms`;
    });
});

const revealItems = document.querySelectorAll('.reveal');
if (motionPreference.matches || !('IntersectionObserver' in window)) {
  revealItems.forEach(item => item.classList.add('show'));
} else {
  const revealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('show');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15 });

  revealItems.forEach(item => revealObserver.observe(item));
}

const previewDialog = document.getElementById('imagePreviewDialog');
const previewContent = document.getElementById('imagePreviewContent');
const previewClose = previewDialog?.querySelector('.image-preview-close');
const previewTriggers = document.querySelectorAll('[data-image-preview]');

if (previewDialog && previewContent && previewClose && typeof previewDialog.showModal === 'function') {
  let activeTrigger = null;
  let transitionIndex = 0;
  let isClosing = false;
  let fallbackAnimation = null;

  const clearPreview = () => {
    if (activeTrigger) {
      activeTrigger.querySelector('img')?.style.removeProperty('view-transition-name');
      activeTrigger = null;
    }
    previewContent.style.removeProperty('view-transition-name');
    previewContent.removeAttribute('src');
    previewContent.alt = '';
  };

  const runViewTransition = callback => {
    if (typeof document.startViewTransition !== 'function' || motionPreference.matches) {
      callback();
      return null;
    }
    try {
      return document.startViewTransition(callback);
    } catch (error) {
      callback();
      return null;
    }
  };

  const animateToTrigger = (trigger, reverse = false) => {
    const sourceImage = trigger?.querySelector('img');
    if (!sourceImage) return Promise.resolve();

    const source = sourceImage.getBoundingClientRect();
    const target = previewContent.getBoundingClientRect();
    if (!source.width || !source.height || !target.width || !target.height) return Promise.resolve();

    const x = source.left - target.left;
    const y = source.top - target.top;
    const scaleX = source.width / target.width;
    const scaleY = source.height / target.height;
    const toTrigger = `translate(${x}px, ${y}px) scale(${scaleX}, ${scaleY})`;
    const frames = reverse
      ? [{ transform: 'translate(0, 0) scale(1, 1)' }, { transform: toTrigger }]
      : [{ transform: toTrigger }, { transform: 'translate(0, 0) scale(1, 1)' }];

    if (typeof previewContent.animate !== 'function') return Promise.resolve();
    fallbackAnimation?.cancel();
    fallbackAnimation = previewContent.animate(frames, {
      duration: 50,
      easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
      fill: 'both'
    });
    return fallbackAnimation.finished.catch(() => {});
  };

  const openPreview = trigger => {
    if (previewDialog.open || isClosing) return;
    const image = trigger.querySelector('img');
    if (!image) return;

    activeTrigger = trigger;
    const transitionName = `preview-image-${transitionIndex++}`;
    image.style.setProperty('view-transition-name', transitionName);
    previewContent.style.setProperty('view-transition-name', transitionName);

    const transition = runViewTransition(() => {
      previewContent.src = image.currentSrc || image.src;
      previewContent.alt = image.alt;
      previewDialog.showModal();
    });
    if (!transition && !motionPreference.matches) {
      previewDialog.classList.remove('is-closing', 'is-fallback-closing');
      previewDialog.classList.add('is-fallback-opening');
      window.requestAnimationFrame(() => {
        if (typeof previewContent.animate !== 'function') {
          previewDialog.classList.add('is-opening');
          return;
        }
        animateToTrigger(trigger).finally(() => {
          if (!isClosing) {
            fallbackAnimation?.cancel();
            fallbackAnimation = null;
            previewDialog.classList.remove('is-fallback-opening');
          }
        });
      });
    }
  };

  previewTriggers.forEach(trigger => {
    trigger.addEventListener('click', () => openPreview(trigger));
  });

  const closePreview = () => {
    if (!previewDialog.open || isClosing) return;
    isClosing = true;
    const trigger = activeTrigger;
    const transition = runViewTransition(() => previewDialog.close());

    if (transition) {
      transition.finished.then(() => {
        clearPreview();
        trigger?.focus();
        isClosing = false;
      }, () => {
        clearPreview();
        trigger?.focus();
        isClosing = false;
      });
      return;
    }

    if (motionPreference.matches) {
      previewDialog.close();
      clearPreview();
      trigger?.focus();
      isClosing = false;
      return;
    }

    previewDialog.classList.remove('is-opening', 'is-fallback-opening');
    previewDialog.classList.add('is-fallback-closing');
    if (typeof previewContent.animate !== 'function') {
      previewDialog.classList.add('is-closing');
      window.setTimeout(() => {
        previewDialog.close();
        previewDialog.classList.remove('is-closing', 'is-fallback-closing');
        clearPreview();
        trigger?.focus();
        isClosing = false;
      }, 30);
      return;
    }
    animateToTrigger(trigger, true).finally(() => {
      previewDialog.close();
      previewDialog.classList.remove('is-fallback-closing');
      fallbackAnimation?.cancel();
      fallbackAnimation = null;
      clearPreview();
      trigger?.focus();
      isClosing = false;
    });
  };

  previewClose.addEventListener('click', closePreview);
  previewDialog.addEventListener('click', event => {
    if (event.target === previewDialog) closePreview();
  });
  previewDialog.addEventListener('cancel', event => {
    event.preventDefault();
    closePreview();
  });
  previewDialog.addEventListener('close', () => {
    previewDialog.classList.remove('is-opening', 'is-closing', 'is-fallback-closing');
  });
}
