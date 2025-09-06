// Frontend Tracking JavaScript - Analytics and Click Tracking

class AnalyticsTracker {
    constructor() {
        this.init();
    }

    init() {
        this.setupClickTracking();
        this.setupScrollTracking();
        this.setupTimeTracking();
        this.setupFormTracking();
    }

    setupClickTracking() {
        // Track order button clicks
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('order-now-btn')) {
                const productElement = e.target.closest('.product-item');
                const productTitle = productElement ? productElement.querySelector('.product-title')?.textContent : 'Unknown Product';
                
                this.trackEvent('order_button_click', {
                    product_name: productTitle,
                    timestamp: new Date().toISOString()
                });
            }
            
            // Track menu clicks
            if (e.target.classList.contains('menu-link')) {
                const linkText = e.target.textContent;
                const linkHref = e.target.getAttribute('href');
                
                this.trackEvent('menu_click', {
                    link_text: linkText,
                    link_href: linkHref,
                    timestamp: new Date().toISOString()
                });
            }
            
            // Track module interactions
            if (e.target.closest('.module')) {
                const module = e.target.closest('.module');
                const moduleType = this.getModuleType(module);
                
                this.trackEvent('module_interaction', {
                    module_type: moduleType,
                    element_type: e.target.tagName.toLowerCase(),
                    timestamp: new Date().toISOString()
                });
            }
        });
    }

    setupScrollTracking() {
        let scrollDepth = 0;
        let scrollMilestones = [25, 50, 75, 100];
        let trackedMilestones = [];

        const trackScrollDepth = this.debounce(() => {
            const windowHeight = window.innerHeight;
            const documentHeight = document.documentElement.scrollHeight - windowHeight;
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            scrollDepth = Math.round((scrollTop / documentHeight) * 100);
            
            scrollMilestones.forEach(milestone => {
                if (scrollDepth >= milestone && !trackedMilestones.includes(milestone)) {
                    trackedMilestones.push(milestone);
                    this.trackEvent('scroll_depth', {
                        depth_percentage: milestone,
                        timestamp: new Date().toISOString()
                    });
                }
            });
        }, 100);

        window.addEventListener('scroll', trackScrollDepth);
    }

    setupTimeTracking() {
        let startTime = Date.now();
        let timeSpentMilestones = [10, 30, 60, 120, 300]; // seconds
        let trackedTimeMillestones = [];

        const trackTimeSpent = setInterval(() => {
            const timeSpent = Math.round((Date.now() - startTime) / 1000);
            
            timeSpentMilestones.forEach(milestone => {
                if (timeSpent >= milestone && !trackedTimeMillestones.includes(milestone)) {
                    trackedTimeMillestones.push(milestone);
                    this.trackEvent('time_on_page', {
                        seconds: milestone,
                        timestamp: new Date().toISOString()
                    });
                }
            });
        }, 5000); // Check every 5 seconds

        // Track when user leaves page
        window.addEventListener('beforeunload', () => {
            const totalTimeSpent = Math.round((Date.now() - startTime) / 1000);
            this.trackEvent('page_exit', {
                total_time_seconds: totalTimeSpent,
                timestamp: new Date().toISOString()
            });
        });

        // Track when page becomes visible/hidden (tab switching)
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.trackEvent('page_hidden', {
                    timestamp: new Date().toISOString()
                });
            } else {
                this.trackEvent('page_visible', {
                    timestamp: new Date().toISOString()
                });
            }
        });
    }

    setupFormTracking() {
        // Track any form interactions
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.tagName === 'FORM') {
                this.trackEvent('form_submit', {
                    form_id: form.id || 'unknown',
                    form_class: form.className || 'unknown',
                    timestamp: new Date().toISOString()
                });
            }
        });

        // Track input focus events
        document.addEventListener('focus', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') {
                this.trackEvent('input_focus', {
                    input_type: e.target.type || e.target.tagName.toLowerCase(),
                    input_name: e.target.name || 'unknown',
                    timestamp: new Date().toISOString()
                });
            }
        }, true);
    }

    getModuleType(moduleElement) {
        const classList = Array.from(moduleElement.classList);
        const moduleTypeClass = classList.find(className => className.startsWith('module-'));
        return moduleTypeClass ? moduleTypeClass.replace('module-', '') : 'unknown';
    }

    trackEvent(eventType, data) {
        // Send tracking data to server
        const trackingData = {
            event_type: eventType,
            page_url: window.location.href,
            page_title: document.title,
            user_agent: navigator.userAgent,
            screen_resolution: `${screen.width}x${screen.height}`,
            viewport_size: `${window.innerWidth}x${window.innerHeight}`,
            referrer: document.referrer,
            timestamp: new Date().toISOString(),
            session_id: this.getSessionId(),
            ...data
        };

        // Send via fetch API (non-blocking)
        this.sendTrackingData(trackingData);
        
        // Also log to console in development
        if (this.isDevelopment()) {
            console.log('Analytics Event:', eventType, data);
        }
    }

    sendTrackingData(data) {
        // Use sendBeacon for better reliability
        if (navigator.sendBeacon) {
            const blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
            navigator.sendBeacon('/api/track', blob);
        } else {
            // Fallback to fetch
            fetch('/api/track', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            }).catch(error => {
                console.log('Tracking error:', error);
            });
        }
    }

    getSessionId() {
        let sessionId = sessionStorage.getItem('analytics_session_id');
        if (!sessionId) {
            sessionId = 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            sessionStorage.setItem('analytics_session_id', sessionId);
        }
        return sessionId;
    }

    isDevelopment() {
        return window.location.hostname === 'localhost' || 
               window.location.hostname === '127.0.0.1' || 
               window.location.hostname === '';
    }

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

    // Public methods for manual tracking
    trackCustomEvent(eventName, data = {}) {
        this.trackEvent('custom_' + eventName, data);
    }

    trackProductView(productName, productId = null) {
        this.trackEvent('product_view', {
            product_name: productName,
            product_id: productId,
            timestamp: new Date().toISOString()
        });
    }

    trackCategoryView(categoryName, categoryId = null) {
        this.trackEvent('category_view', {
            category_name: categoryName,
            category_id: categoryId,
            timestamp: new Date().toISOString()
        });
    }

    trackSearch(searchTerm, resultsCount = null) {
        this.trackEvent('search', {
            search_term: searchTerm,
            results_count: resultsCount,
            timestamp: new Date().toISOString()
        });
    }
}

// Global function for tracking order clicks (called from HTML)
function trackOrderClick(productSlug) {
    if (window.analyticsTracker) {
        // Send specific order button click tracking
        fetch('/admin/ajax/track_click.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                element_id: productSlug,
                element_type: 'order_button',
                timestamp: new Date().toISOString()
            })
        }).then(response => response.json())
        .then(data => {
            if (window.frontendCMS && data.success) {
                window.frontendCMS.showNotification('Thank you for your interest!', 'success', 3000);
            }
        }).catch(error => {
            console.log('Order click tracking error:', error);
        });

        // Also track via analytics system
        window.analyticsTracker.trackEvent('order_click', {
            product_slug: productSlug,
            timestamp: new Date().toISOString()
        });
    }
}

// Performance monitoring
class PerformanceMonitor {
    constructor() {
        this.init();
    }

    init() {
        // Wait for page load to get accurate metrics
        window.addEventListener('load', () => {
            setTimeout(() => {
                this.trackPagePerformance();
            }, 1000);
        });
    }

    trackPagePerformance() {
        if ('performance' in window) {
            const perfData = performance.getEntriesByType('navigation')[0];
            const paintData = performance.getEntriesByType('paint');
            
            const performanceMetrics = {
                dns_lookup: perfData.domainLookupEnd - perfData.domainLookupStart,
                tcp_connection: perfData.connectEnd - perfData.connectStart,
                server_response: perfData.responseStart - perfData.requestStart,
                page_download: perfData.responseEnd - perfData.responseStart,
                dom_processing: perfData.domContentLoadedEventStart - perfData.responseEnd,
                page_load_complete: perfData.loadEventEnd - perfData.navigationStart,
            };

            // Add paint timing if available
            paintData.forEach(paint => {
                performanceMetrics[paint.name.replace('-', '_')] = Math.round(paint.startTime);
            });

            // Track Core Web Vitals if available
            if ('PerformanceObserver' in window) {
                this.trackWebVitals();
            }

            // Send performance data
            if (window.analyticsTracker) {
                window.analyticsTracker.trackEvent('page_performance', performanceMetrics);
            }
        }
    }

    trackWebVitals() {
        // Track Largest Contentful Paint (LCP)
        new PerformanceObserver((entryList) => {
            const entries = entryList.getEntries();
            const lastEntry = entries[entries.length - 1];
            if (window.analyticsTracker) {
                window.analyticsTracker.trackEvent('web_vitals_lcp', {
                    value: Math.round(lastEntry.startTime),
                    timestamp: new Date().toISOString()
                });
            }
        }).observe({ entryTypes: ['largest-contentful-paint'] });

        // Track First Input Delay (FID)
        new PerformanceObserver((entryList) => {
            for (const entry of entryList.getEntries()) {
                if (window.analyticsTracker) {
                    window.analyticsTracker.trackEvent('web_vitals_fid', {
                        value: Math.round(entry.processingStart - entry.startTime),
                        timestamp: new Date().toISOString()
                    });
                }
            }
        }).observe({ entryTypes: ['first-input'] });

        // Track Cumulative Layout Shift (CLS)
        let clsScore = 0;
        new PerformanceObserver((entryList) => {
            for (const entry of entryList.getEntries()) {
                if (!entry.hadRecentInput) {
                    clsScore += entry.value;
                }
            }
            
            if (window.analyticsTracker) {
                window.analyticsTracker.trackEvent('web_vitals_cls', {
                    value: Math.round(clsScore * 1000) / 1000,
                    timestamp: new Date().toISOString()
                });
            }
        }).observe({ entryTypes: ['layout-shift'] });
    }
}

// Error tracking
class ErrorTracker {
    constructor() {
        this.init();
    }

    init() {
        // Track JavaScript errors
        window.addEventListener('error', (event) => {
            this.trackError({
                type: 'javascript_error',
                message: event.message,
                filename: event.filename,
                line: event.lineno,
                column: event.colno,
                stack: event.error?.stack,
                timestamp: new Date().toISOString()
            });
        });

        // Track unhandled promise rejections
        window.addEventListener('unhandledrejection', (event) => {
            this.trackError({
                type: 'unhandled_promise_rejection',
                message: event.reason?.message || 'Unhandled promise rejection',
                stack: event.reason?.stack,
                timestamp: new Date().toISOString()
            });
        });

        // Track resource loading errors
        window.addEventListener('error', (event) => {
            if (event.target !== window) {
                this.trackError({
                    type: 'resource_error',
                    element_type: event.target.tagName?.toLowerCase(),
                    source: event.target.src || event.target.href,
                    timestamp: new Date().toISOString()
                });
            }
        }, true);
    }

    trackError(errorData) {
        if (window.analyticsTracker) {
            window.analyticsTracker.trackEvent('error', errorData);
        }
        
        console.error('Tracked error:', errorData);
    }
}

// Initialize tracking when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.analyticsTracker = new AnalyticsTracker();
    window.performanceMonitor = new PerformanceMonitor();
    window.errorTracker = new ErrorTracker();
});

// Export global functions for manual tracking
window.trackCustomEvent = function(eventName, data) {
    if (window.analyticsTracker) {
        window.analyticsTracker.trackCustomEvent(eventName, data);
    }
};

window.trackProductView = function(productName, productId) {
    if (window.analyticsTracker) {
        window.analyticsTracker.trackProductView(productName, productId);
    }
};

window.trackCategoryView = function(categoryName, categoryId) {
    if (window.analyticsTracker) {
        window.analyticsTracker.trackCategoryView(categoryName, categoryId);
    }
};