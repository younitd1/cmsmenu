// Frontend JavaScript - Main functionality

class FrontendCMS {
    constructor() {
        this.init();
    }

    init() {
        this.setupMobileMenu();
        this.setupSmoothScrolling();
        this.setupGoToTop();
        this.setupSlideshows();
        this.setupStickyMenu();
        this.setupImageLazyLoading();
        this.setupAnimations();
    }

    setupMobileMenu() {
        const hamburgerMenu = document.querySelector('.hamburger-menu');
        const menuList = document.querySelector('.menu-list');

        if (hamburgerMenu && menuList) {
            hamburgerMenu.addEventListener('click', () => {
                hamburgerMenu.classList.toggle('active');
                menuList.classList.toggle('active');
            });

            // Close menu when clicking on a link
            const menuLinks = document.querySelectorAll('.menu-link');
            menuLinks.forEach(link => {
                link.addEventListener('click', () => {
                    hamburgerMenu.classList.remove('active');
                    menuList.classList.remove('active');
                });
            });

            // Close menu when clicking outside
            document.addEventListener('click', (e) => {
                if (!hamburgerMenu.contains(e.target) && !menuList.contains(e.target)) {
                    hamburgerMenu.classList.remove('active');
                    menuList.classList.remove('active');
                }
            });
        }
    }

    setupSmoothScrolling() {
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = anchor.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                
                if (targetElement) {
                    const offset = 80; // Account for sticky header
                    const targetPosition = targetElement.offsetTop - offset;
                    
                    window.scrollTo({
                        top: targetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });
    }

    setupGoToTop() {
        const goToTopBtn = document.getElementById('goToTop');
        
        if (goToTopBtn) {
            // Show/hide button based on scroll position
            window.addEventListener('scroll', () => {
                if (window.scrollY > 300) {
                    goToTopBtn.classList.add('show');
                } else {
                    goToTopBtn.classList.remove('show');
                }
            });

            // Scroll to top functionality
            goToTopBtn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
    }

    setupSlideshows() {
        document.querySelectorAll('.slideshow-container').forEach(slideshow => {
            const slides = slideshow.querySelectorAll('.slide');
            const dots = slideshow.querySelectorAll('.dot');
            let currentSlide = 0;
            let slideInterval;

            // Auto-advance slides
            const startSlideshow = () => {
                slideInterval = setInterval(() => {
                    this.changeSlide(slideshow.id, 1);
                }, 5000); // Change slide every 5 seconds
            };

            const stopSlideshow = () => {
                if (slideInterval) {
                    clearInterval(slideInterval);
                }
            };

            // Pause on hover
            slideshow.addEventListener('mouseenter', stopSlideshow);
            slideshow.addEventListener('mouseleave', startSlideshow);

            // Start slideshow if there are multiple slides
            if (slides.length > 1) {
                startSlideshow();
            }
        });
    }

    setupStickyMenu() {
        const navigationMenu = document.getElementById('navigation-menu');
        
        if (navigationMenu) {
            let lastScrollY = window.scrollY;
            
            window.addEventListener('scroll', () => {
                const currentScrollY = window.scrollY;
                
                // Add background when scrolling
                if (currentScrollY > 50) {
                    navigationMenu.classList.add('scrolled');
                } else {
                    navigationMenu.classList.remove('scrolled');
                }
                
                // Hide menu when scrolling down, show when scrolling up
                if (currentScrollY > lastScrollY && currentScrollY > 100) {
                    navigationMenu.style.transform = 'translateY(-100%)';
                } else {
                    navigationMenu.style.transform = 'translateY(0)';
                }
                
                lastScrollY = currentScrollY;
            });
        }
    }

    setupImageLazyLoading() {
        // Lazy loading for images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            img.classList.remove('lazy-load');
                            observer.unobserve(img);
                        }
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    }

    setupAnimations() {
        // Animate elements when they come into view
        if ('IntersectionObserver' in window) {
            const animateObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            // Observe elements for animation
            document.querySelectorAll('.product-item, .module, .category-section').forEach(el => {
                el.classList.add('animate-element');
                animateObserver.observe(el);
            });
        }
    }

    // Slideshow controls
    changeSlide(slideshowId, direction) {
        const slideshow = document.getElementById(slideshowId);
        if (!slideshow) return;

        const slides = slideshow.querySelectorAll('.slide');
        const dots = slideshow.querySelectorAll('.dot');
        const activeSlide = slideshow.querySelector('.slide.active');
        const activeDot = slideshow.querySelector('.dot.active');
        
        let currentIndex = Array.from(slides).indexOf(activeSlide);
        let nextIndex = currentIndex + direction;

        if (nextIndex >= slides.length) {
            nextIndex = 0;
        } else if (nextIndex < 0) {
            nextIndex = slides.length - 1;
        }

        // Update slides
        activeSlide.classList.remove('active');
        slides[nextIndex].classList.add('active');

        // Update dots
        if (activeDot) {
            activeDot.classList.remove('active');
        }
        if (dots[nextIndex]) {
            dots[nextIndex].classList.add('active');
        }
    }

    currentSlide(slideshowId, slideNumber) {
        const slideshow = document.getElementById(slideshowId);
        if (!slideshow) return;

        const slides = slideshow.querySelectorAll('.slide');
        const dots = slideshow.querySelectorAll('.dot');
        const activeSlide = slideshow.querySelector('.slide.active');
        const activeDot = slideshow.querySelector('.dot.active');
        
        const targetIndex = slideNumber - 1;

        if (targetIndex >= 0 && targetIndex < slides.length) {
            // Update slides
            if (activeSlide) {
                activeSlide.classList.remove('active');
            }
            slides[targetIndex].classList.add('active');

            // Update dots
            if (activeDot) {
                activeDot.classList.remove('active');
            }
            if (dots[targetIndex]) {
                dots[targetIndex].classList.add('active');
            }
        }
    }

    // Utility methods
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Public API
    scrollToElement(selector) {
        const element = document.querySelector(selector);
        if (element) {
            const offset = 80;
            const targetPosition = element.offsetTop - offset;
            
            window.scrollTo({
                top: targetPosition,
                behavior: 'smooth'
            });
        }
    }

    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span class="notification-message">${message}</span>
            <button type="button" class="notification-close" onclick="this.parentElement.remove()">&times;</button>
        `;

        // Add to page
        let container = document.querySelector('.notifications-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'notifications-container';
            document.body.appendChild(container);
        }

        container.appendChild(notification);

        // Auto-remove
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    }
}

// Global functions for slideshow controls
function changeSlide(slideshowId, direction) {
    if (window.frontendCMS) {
        window.frontendCMS.changeSlide(slideshowId, direction);
    }
}

function currentSlide(slideshowId, slideNumber) {
    if (window.frontendCMS) {
        window.frontendCMS.currentSlide(slideshowId, slideNumber);
    }
}

function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

function toggleMobileMenu() {
    const hamburgerMenu = document.querySelector('.hamburger-menu');
    const menuList = document.querySelector('.menu-list');
    
    if (hamburgerMenu && menuList) {
        hamburgerMenu.classList.toggle('active');
        menuList.classList.toggle('active');
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.frontendCMS = new FrontendCMS();
});

// Additional CSS for animations
const animationStyles = `
<style>
.animate-element {
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.6s ease, transform 0.6s ease;
}

.animate-element.animate-in {
    opacity: 1;
    transform: translateY(0);
}

.navigation-menu {
    transition: transform 0.3s ease, background-color 0.3s ease;
}

.navigation-menu.scrolled {
    background: rgba(255, 255, 255, 0.98);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.lazy-load {
    opacity: 0.3;
    transition: opacity 0.3s;
}

.notifications-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    pointer-events: none;
}

.notification {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    padding: 16px 20px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-width: 300px;
    pointer-events: auto;
    animation: slideInRight 0.3s ease;
}

.notification-success {
    border-left: 4px solid #10b981;
}

.notification-error {
    border-left: 4px solid #ef4444;
}

.notification-warning {
    border-left: 4px solid #f59e0b;
}

.notification-info {
    border-left: 4px solid #3b82f6;
}

.notification-message {
    flex: 1;
    font-weight: 500;
    color: #374151;
}

.notification-close {
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: #9ca3af;
    padding: 0;
    margin-left: 12px;
}

.notification-close:hover {
    color: #374151;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@media (max-width: 768px) {
    .notifications-container {
        top: 10px;
        right: 10px;
        left: 10px;
    }
    
    .notification {
        min-width: auto;
    }
}

/* Loading states */
.loading {
    opacity: 0.6;
    pointer-events: none;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid #f3f3f3;
    border-top: 2px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>
`;

// Inject additional styles
document.head.insertAdjacentHTML('beforeend', animationStyles);