document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.srk-gallery-wrap').forEach(function (galleryWrap) {
        const filterButtons = galleryWrap.querySelectorAll('.srk-filter-btn');
        const items = galleryWrap.querySelectorAll('.srk-gallery-item');
        const lightbox = galleryWrap.querySelector('.srk-lightbox');
        const lightboxImage = galleryWrap.querySelector('.srk-lightbox-image');
        const closeBtn = galleryWrap.querySelector('.srk-lightbox-close');
        const prevBtn = galleryWrap.querySelector('.srk-lightbox-prev');
        const nextBtn = galleryWrap.querySelector('.srk-lightbox-next');
        const backdrop = galleryWrap.querySelector('.srk-lightbox-backdrop');

        let currentFilter = 'all';
        let currentItems = [];
        let currentIndex = 0;

        function getVisibleItems() {
            return Array.from(items).filter(function (item) {
                return !item.classList.contains('srk-hidden');
            });
        }

        function updateLightbox() {
            if (!currentItems.length || !lightboxImage) {
                return;
            }

            const item = currentItems[currentIndex];
            const imageUrl = item.getAttribute('data-image') || '';
            const title = item.getAttribute('data-title') || '';

            lightboxImage.src = imageUrl;
            lightboxImage.alt = title;
        }

        function openLightbox(clickedItem) {
            currentItems = getVisibleItems();
            currentIndex = currentItems.indexOf(clickedItem);

            if (currentIndex < 0 || !lightbox) {
                return;
            }

            updateLightbox();
            lightbox.classList.add('active');
            lightbox.setAttribute('aria-hidden', 'false');
            document.body.classList.add('srk-lightbox-open');
        }

        function closeLightbox() {
            if (!lightbox || !lightboxImage) {
                return;
            }

            lightbox.classList.remove('active');
            lightbox.setAttribute('aria-hidden', 'true');
            lightboxImage.src = '';
            lightboxImage.alt = '';
            document.body.classList.remove('srk-lightbox-open');
        }

        function nextSlide() {
            if (!currentItems.length) {
                return;
            }

            currentIndex = (currentIndex + 1) % currentItems.length;
            updateLightbox();
        }

        function prevSlide() {
            if (!currentItems.length) {
                return;
            }

            currentIndex = (currentIndex - 1 + currentItems.length) % currentItems.length;
            updateLightbox();
        }

        function applyFilter(filter) {
            currentFilter = filter;

            items.forEach(function (item) {
                const cats = (item.getAttribute('data-cats') || '').split(' ').filter(Boolean);
                const shouldShow = filter === 'all' || cats.includes(filter);

                item.classList.remove('srk-showing');

                if (shouldShow) {
                    item.classList.remove('srk-hidden');
                    requestAnimationFrame(function () {
                        item.classList.add('srk-showing');
                    });
                } else {
                    item.classList.add('srk-hidden');
                }
            });

            currentItems = getVisibleItems();
        }

        filterButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                filterButtons.forEach(function (btn) {
                    btn.classList.remove('active');
                });

                button.classList.add('active');
                applyFilter(button.getAttribute('data-filter') || 'all');
            });
        });

        items.forEach(function (item) {
            item.addEventListener('click', function () {
                openLightbox(item);
            });
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeLightbox);
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeLightbox);
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', nextSlide);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', prevSlide);
        }

        document.addEventListener('keydown', function (event) {
            if (!lightbox || !lightbox.classList.contains('active')) {
                return;
            }

            if (event.key === 'Escape') {
                closeLightbox();
            }

            if (event.key === 'ArrowRight') {
                nextSlide();
            }

            if (event.key === 'ArrowLeft') {
                prevSlide();
            }
        });

        applyFilter(currentFilter);
    });
});
