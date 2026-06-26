document.addEventListener('DOMContentLoaded', () => {
    setupProfileMenu();
    setupRevealAnimations();
    setupFilterHelpers();
    setupFileInputFeedback();
    setupHostelGallerySlider();
    setupNavbarState();
});

function setupProfileMenu() {
    const button = document.getElementById('profileBtn');
    const dropdown = document.getElementById('profileDropdown');

    if (!button || !dropdown) {
        return;
    }

    const closeMenu = () => {
        dropdown.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    };

    const openMenu = () => {
        dropdown.hidden = false;
        button.setAttribute('aria-expanded', 'true');
    };

    button.addEventListener('click', () => {
        if (dropdown.hidden) {
            openMenu();
        } else {
            closeMenu();
        }
    });

    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target) && !button.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
            button.focus();
        }
    });
}

function setupRevealAnimations() {
    const revealItems = document.querySelectorAll('.reveal-up');

    if (!revealItems.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        revealItems.forEach((item) => item.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.15,
    });

    revealItems.forEach((item) => observer.observe(item));
}

function setupFilterHelpers() {
    const filterSelects = document.querySelectorAll('.filter-select');

    filterSelects.forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');

            if (form) {
                form.requestSubmit();
            }
        });
    });
}

function setupFileInputFeedback() {
    const fileInput = document.querySelector('.file-input');
    const selection = document.getElementById('roomImagesSelection');
    const previewGrid = document.getElementById('roomImagesPreview');
    const countLabel = document.getElementById('roomImagesCount');

    if (!fileInput) {
        return;
    }

    fileInput.addEventListener('change', () => {
        const files = Array.from(fileInput.files || []);
        const fileName = files[0] ? files[0].name : '';

        if (fileName !== '') {
            fileInput.dataset.selectedFile = files.length > 1 ? `${files.length} files selected` : fileName;
        } else {
            delete fileInput.dataset.selectedFile;
        }

        if (!selection || !previewGrid || !countLabel) {
            return;
        }

        previewGrid.innerHTML = '';

        if (!files.length) {
            selection.hidden = true;
            countLabel.textContent = '0 files';
            return;
        }

        countLabel.textContent = `${files.length} ${files.length === 1 ? 'file' : 'files'}`;
        selection.hidden = false;

        files.forEach((file, index) => {
            const previewItem = document.createElement('div');
            previewItem.className = 'upload-preview-item';

            const image = document.createElement('img');
            image.className = 'upload-preview-thumb';
            image.alt = `${file.name} preview`;
            image.src = URL.createObjectURL(file);
            image.addEventListener('load', () => {
                URL.revokeObjectURL(image.src);
            }, { once: true });

            const name = document.createElement('div');
            name.className = 'upload-preview-name';
            name.textContent = file.name;

            const meta = document.createElement('div');
            meta.className = 'upload-preview-meta';
            meta.textContent = index === 0 ? 'Cover image' : `Image ${index + 1}`;

            previewItem.append(image, name, meta);
            previewGrid.append(previewItem);
        });
    });
}

function setupHostelGallerySlider() {
    const slider = document.querySelector('.detail-slider');

    if (!slider) {
        return;
    }

    const slides = Array.from(slider.querySelectorAll('.detail-slide'));
    const dots = Array.from(slider.querySelectorAll('.detail-slider-dot'));
    const previousButton = slider.querySelector('.detail-slider-prev');
    const nextButton = slider.querySelector('.detail-slider-next');
    const currentSlideLabel = slider.querySelector('[data-current-slide]');

    if (slides.length <= 1) {
        return;
    }

    let activeIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));

    if (activeIndex < 0) {
        activeIndex = 0;
    }

    const renderSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeIndex;
            slide.classList.toggle('is-active', isActive);
            slide.hidden = !isActive;
        });

        dots.forEach((dot, dotIndex) => {
            const isActive = dotIndex === activeIndex;
            dot.classList.toggle('is-active', isActive);
            dot.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        if (currentSlideLabel) {
            currentSlideLabel.textContent = String(activeIndex + 1);
        }
    };

    if (previousButton) {
        previousButton.addEventListener('click', () => {
            renderSlide(activeIndex - 1);
        });
    }

    if (nextButton) {
        nextButton.addEventListener('click', () => {
            renderSlide(activeIndex + 1);
        });
    }

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            const index = Number(dot.dataset.dotIndex || '0');
            renderSlide(index);
        });
    });

    slider.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            renderSlide(activeIndex - 1);
        }

        if (event.key === 'ArrowRight') {
            renderSlide(activeIndex + 1);
        }
    });

    renderSlide(activeIndex);
}

function setupNavbarState() {
    const navbar = document.querySelector('.navbar');

    if (!navbar) {
        return;
    }

    const syncState = () => {
        navbar.classList.toggle('is-scrolled', window.scrollY > 12);
    };

    syncState();
    window.addEventListener('scroll', syncState, { passive: true });
}
