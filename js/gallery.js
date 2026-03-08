let galleryData = [];
let currentIndex = 0;

function initGalleryData() {
    const galleryItems = document.querySelectorAll('.gallery-item');
    galleryData = Array.from(galleryItems).map((item, index) => {
        const img = item.querySelector('img');
        const title = item.querySelector('h3')?.textContent || '';
        const subtitle = item.querySelector('p')?.textContent || '';
        
        return {
            index: index,
            src: img.src,
            alt: img.alt,
            title: title,
            subtitle: subtitle,
            element: item
        };
    });
}

function getVisibleGalleryData() {
    return galleryData.filter(item => {
        return window.getComputedStyle(item.element).display !== 'none';
    });
}

function openLightbox(index) {
    const visibleData = getVisibleGalleryData();
    
    if (index < 0 || index >= visibleData.length) return;
    
    currentIndex = index;
    const data = visibleData[index];
    
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxCaption = document.getElementById('lightbox-caption');
    
    if (lightbox && lightboxImg && lightboxCaption) {
        lightboxImg.src = data.src;
        lightboxImg.alt = data.alt;
        lightboxCaption.innerHTML = `
            <h3>${data.title}</h3>
            <p>${data.subtitle}</p>
            <span>${index + 1} / ${visibleData.length}</span>
        `;
        
        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        preloadImages(index, visibleData);
    }
}

function closeLightbox() {
    const lightbox = document.getElementById('lightbox');
    if (lightbox) {
        lightbox.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

function changeLightbox(direction) {
    const visibleData = getVisibleGalleryData();
    currentIndex += direction;
    
    if (currentIndex < 0) {
        currentIndex = visibleData.length - 1;
    } else if (currentIndex >= visibleData.length) {
        currentIndex = 0;
    }
    
    const data = visibleData[currentIndex];
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxCaption = document.getElementById('lightbox-caption');
    
    if (lightboxImg && lightboxCaption) {
        lightboxImg.style.opacity = '0';
        
        setTimeout(() => {
            lightboxImg.src = data.src;
            lightboxImg.alt = data.alt;
            lightboxCaption.innerHTML = `
                <h3>${data.title}</h3>
                <p>${data.subtitle}</p>
                <span>${currentIndex + 1} / ${visibleData.length}</span>
            `;
            lightboxImg.style.opacity = '1';
        }, 150);

        preloadImages(currentIndex, visibleData);
    }
}

function preloadImages(index, visibleData) {
    const preloadIndices = [index - 1, index + 1];
    
    preloadIndices.forEach(i => {
        if (i >= 0 && i < visibleData.length) {
            const img = new Image();
            img.src = visibleData[i].src;
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    initGalleryData();

    const filterButtons = document.querySelectorAll('.filter-btn');
    const galleryGrid = document.getElementById('gallery-grid');
    
    if (filterButtons.length > 0 && galleryGrid) {
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                
            
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
            
                const items = galleryGrid.querySelectorAll('.gallery-item');
                
                items.forEach((item, index) => {
                    const category = item.getAttribute('data-category');
                    
                    if (filter === 'all' || category === filter) {
                        item.style.display = 'block';
                        setTimeout(() => {
                            item.style.opacity = '1';
                            item.style.transform = 'scale(1)';
                        }, index * 50);
                    } else {
                        item.style.opacity = '0';
                        item.style.transform = 'scale(0.8)';
                        setTimeout(() => {
                            item.style.display = 'none';
                        }, 300);
                    }
                });
                setTimeout(() => {
                    initGalleryData();
                }, 400);
            });
        });
    }
    document.addEventListener('keydown', function(e) {
        const lightbox = document.getElementById('lightbox');
        
        if (lightbox && lightbox.classList.contains('active')) {
            switch(e.key) {
                case 'Escape':
                    closeLightbox();
                    break;
                case 'ArrowLeft':
                    changeLightbox(-1);
                    break;
                case 'ArrowRight':
                    changeLightbox(1);
                    break;
            }
        }
    });

    let touchStartX = 0;
    let touchEndX = 0;
    
    const lightbox = document.getElementById('lightbox');
    if (lightbox) {
        lightbox.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, false);
        
        lightbox.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, false);
    }
    
    function handleSwipe() {
        const swipeThreshold = 50;
        const diff = touchStartX - touchEndX;
        
        if (Math.abs(diff) > swipeThreshold) {
            if (diff > 0) {
                
                changeLightbox(1);
            } else {
                
                changeLightbox(-1);
            }
        }
    }
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    const src = img.getAttribute('data-src');
                    
                    if (src) {
                        img.src = src;
                        img.removeAttribute('data-src');
                        img.classList.add('loaded');
                    }
                    
                    imageObserver.unobserve(img);
                }
            });
        }, {
            rootMargin: '50px'
        });
        
        const lazyImages = document.querySelectorAll('.gallery-item img[data-src]');
        lazyImages.forEach(img => imageObserver.observe(img));
    }
    
    const galleryImages = document.querySelectorAll('.gallery-item img');
    galleryImages.forEach(img => {
        if (img.complete) {
            img.classList.add('loaded');
        } else {
            img.addEventListener('load', function() {
                this.classList.add('loaded');
            });
        }
    });
    
    const gallerySection = document.querySelector('.gallery-section');
    if (gallerySection) {
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter();
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });
        
        counterObserver.observe(gallerySection);
    }
});

function animateCounter() {
    const items = document.querySelectorAll('.gallery-item');
    const totalItems = items.length;
    
    console.log(`Gallery loaded with ${totalItems} items`);
}

const style = document.createElement('style');
style.textContent = `
    .gallery-item {
        opacity: 0;
        transform: scale(0.9);
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    
    .gallery-item.loaded,
    .gallery-item[style*="display: block"] {
        opacity: 1;
        transform: scale(1);
    }
    
    .gallery-item img {
        opacity: 0;
        transition: opacity 0.5s ease;
    }
    
    .gallery-item img.loaded {
        opacity: 1;
    }
    
    .lightbox-content img {
        transition: opacity 0.15s ease;
    }
    
    .lightbox-caption {
        animation: slideUp 0.3s ease;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);

window.addEventListener('load', function() {
    const items = document.querySelectorAll('.gallery-item');
    items.forEach((item, index) => {
        setTimeout(() => {
            item.style.opacity = '1';
            item.style.transform = 'scale(1)';
        }, index * 50);
    });
});

console.log('Gallery functionality loaded successfully!');