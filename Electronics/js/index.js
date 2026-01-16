// Mobile Menu Toggle
const mobileMenu = document.getElementById('mobile-menu');
const navLinks = document.querySelector('.nav-links');

if (mobileMenu) {
    mobileMenu.addEventListener('click', () => {
        navLinks.classList.toggle('active');
        mobileMenu.classList.toggle('is-active');
    });
}

// Close mobile menu when clicking on links
const navLinksItems = document.querySelectorAll('.nav-links a');
navLinksItems.forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth <= 900) {
            navLinks.classList.remove('active');
            mobileMenu.classList.remove('is-active');
        }
    });
});

// Horizontal Scroll Functionality
document.addEventListener('DOMContentLoaded', function() {
    const scrollWrapper = document.getElementById('scrollWrapper');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const scrollIndicators = document.getElementById('scrollIndicators');
    
    if (!scrollWrapper || !prevBtn || !nextBtn || !scrollIndicators) {
        console.log('Horizontal scroll elements not found');
        return;
    }
    
    // Dynamic section counting
    const sections = document.querySelectorAll('.section');
    const sectionsCount = sections.length;
    
    if (sectionsCount === 0) {
        console.log('No sections found for horizontal scroll');
        return;
    }
    
    const sectionWidth = sections[0].offsetWidth + 20; // width + margin
    const visibleSections = Math.max(1, Math.floor(scrollWrapper.offsetWidth / sectionWidth));
    
    let currentPosition = 0;
    let autoScrollInterval;
    
    // Function to create dynamic indicators
    function createIndicators() {
        scrollIndicators.innerHTML = '';
        const totalIndicators = Math.max(1, sectionsCount - visibleSections + 1);
        
        for (let i = 0; i < totalIndicators; i++) {
            const indicator = document.createElement('div');
            indicator.className = `indicator ${i === 0 ? 'active' : ''}`;
            indicator.setAttribute('data-index', i);
            indicator.addEventListener('click', () => {
                scrollToPosition(i);
            });
            scrollIndicators.appendChild(indicator);
        }
    }
    
    // Function to scroll to a specific position
    function scrollToPosition(position) {
        currentPosition = position;
        
        // Ensure position is within bounds
        if (currentPosition < 0) {
            currentPosition = 0;
        } else if (currentPosition > sectionsCount - visibleSections) {
            currentPosition = Math.max(0, sectionsCount - visibleSections);
        }
        
        // Scroll to the position
        scrollWrapper.scrollTo({
            left: currentPosition * sectionWidth,
            behavior: 'smooth'
        });
        
        // Update active indicators
        updateIndicators();
    }
    
    // Function to update active indicators
    function updateIndicators() {
        const activeIndex = Math.min(currentPosition, sectionsCount - visibleSections);
        const indicators = document.querySelectorAll('.indicator');
        indicators.forEach((indicator, index) => {
            indicator.classList.toggle('active', index === activeIndex);
        });
    }
    
    // Event listeners for buttons
    prevBtn.addEventListener('click', () => {
        scrollToPosition(currentPosition - 1);
    });
    
    nextBtn.addEventListener('click', () => {
        scrollToPosition(currentPosition + 1);
    });
    
    // Update current position on scroll
    scrollWrapper.addEventListener('scroll', () => {
        const scrollPosition = scrollWrapper.scrollLeft;
        currentPosition = Math.round(scrollPosition / sectionWidth);
        updateIndicators();
    });
    
    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            scrollToPosition(currentPosition - 1);
        } else if (e.key === 'ArrowRight') {
            scrollToPosition(currentPosition + 1);
        }
    });
    
    // Auto-scroll functionality
    function startAutoScroll() {
        autoScrollInterval = setInterval(() => {
            if (currentPosition >= sectionsCount - visibleSections) {
                scrollToPosition(0);
            } else {
                scrollToPosition(currentPosition + 1);
            }
        }, 4000); // Change section every 4 seconds
    }
    
    function stopAutoScroll() {
        if (autoScrollInterval) {
            clearInterval(autoScrollInterval);
        }
    }
    
    // Initialize
    createIndicators();
    startAutoScroll();
    
    // Pause auto-scroll on hover
    scrollWrapper.addEventListener('mouseenter', stopAutoScroll);
    scrollWrapper.addEventListener('mouseleave', startAutoScroll);
    
    // Handle window resize
    let resizeTimeout;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            const newSectionWidth = sections[0].offsetWidth + 20;
            const newVisibleSections = Math.max(1, Math.floor(scrollWrapper.offsetWidth / newSectionWidth));
            
            createIndicators();
            updateIndicators();
            
            // Restart auto-scroll
            stopAutoScroll();
            startAutoScroll();
        }, 250);
    });
});

// Features Animation
document.addEventListener('DOMContentLoaded', function() {
    const featureCards = document.querySelectorAll('.feature-card');
    
    if (featureCards.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        // Initially pause all animations
        featureCards.forEach(card => {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    }
    
    // Counter animation for stats
    const statNumbers = document.querySelectorAll('.stat-number');
    const statsSection = document.querySelector('.stats-section');
    
    if (statsSection && statNumbers.length > 0) {
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    statNumbers.forEach(stat => {
                        const originalText = stat.textContent;
                        const isPercentage = originalText.includes('%');
                        const isPlus = originalText.includes('+');
                        const target = parseInt(originalText.replace(/[^\d]/g, ''));
                        let current = 0;
                        const increment = target / 50;
                        const timer = setInterval(() => {
                            current += increment;
                            if (current >= target) {
                                clearInterval(timer);
                                stat.textContent = originalText;
                            } else {
                                let displayText = Math.floor(current).toString();
                                if (isPercentage) displayText += '%';
                                if (isPlus) displayText += '+';
                                stat.textContent = displayText;
                            }
                        }, 30);
                    });
                    statsObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        statsObserver.observe(statsSection);
    }
});

// Products Animation and Tabs
document.addEventListener('DOMContentLoaded', function() {
    const productCards = document.querySelectorAll('.product-card');
    
    if (productCards.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        // Initially pause all animations
        productCards.forEach(card => {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    }
    
    // Category tabs functionality
    const categoryTabs = document.querySelectorAll('.category-tab');
    
    categoryTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // Remove active class from all tabs
            categoryTabs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked tab
            tab.classList.add('active');
            
            // In a real implementation, this would filter the products
            const category = tab.textContent.trim();
            console.log(`Showing ${category} products`);
        });
    });
});

// Brands Interaction
document.addEventListener('DOMContentLoaded', function() {
    const brandItems = document.querySelectorAll('.brand-item');
    
    brandItems.forEach(item => {
        item.addEventListener('click', function() {
            const brandName = this.querySelector('.brand-name').textContent;
            console.log(`You clicked on ${brandName} logo!`);
        });
    });
});

// Testimonials Animation
document.addEventListener('DOMContentLoaded', function() {
    const reviewCards = document.querySelectorAll('.review-card');
    
    if (reviewCards.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        // Initially pause all animations
        reviewCards.forEach(card => {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    }
});

// Contact Form Handling
document.addEventListener('DOMContentLoaded', function() {
    const feedbackForm = document.getElementById('feedbackForm');
    
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form values
            const name = document.getElementById('customerName').value;
            const email = document.getElementById('customerEmail').value;
            const message = document.getElementById('customerMessage').value;
            
            // Basic validation
            if (!name || !email || !message) {
                alert('Please fill in all fields');
                return;
            }
            
            // Create success message
            const successMessage = document.createElement('div');
            successMessage.style.cssText = `
                background: #06d6a0;
                color: white;
                padding: 12px 16px;
                border-radius: 8px;
                margin-top: 15px;
                text-align: center;
                font-weight: 600;
                font-size: 0.9rem;
                animation: fadeInUp 0.4s ease;
            `;
            successMessage.innerHTML = `
                <i class="fas fa-check-circle"></i> Thank you, ${name}! Your message has been sent.
            `;
            
            // Remove existing success message if any
            const existingMessage = feedbackForm.nextElementSibling;
            if (existingMessage && existingMessage.style.background === 'rgb(6, 214, 160)') {
                existingMessage.remove();
            }
            
            // Insert success message after the form
            feedbackForm.parentNode.insertBefore(successMessage, feedbackForm.nextSibling);
            
            // Reset form
            feedbackForm.reset();
            
            // Remove success message after 4 seconds
            setTimeout(() => {
                successMessage.remove();
            }, 4000);
        });
    }
    
    // Add animation on scroll for contact sections
    const animatedElements = document.querySelectorAll('.form-section, .business-hours-section, .map-section, .contact-details-section');
    
    if (animatedElements.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        // Initially pause all animations
        animatedElements.forEach(element => {
            element.style.animationPlayState = 'paused';
            observer.observe(element);
        });
    }
});

// Buy Now buttons functionality
document.addEventListener('DOMContentLoaded', function() {
    const buyButtons = document.querySelectorAll('.buy-button');
    
    buyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productCard = this.closest('.product-card');
            const productName = productCard.querySelector('.product-name').textContent;
            const productPrice = productCard.querySelector('.product-price').textContent;
            
            alert(`Added ${productName} (${productPrice}) to cart!`);
        });
    });
});

// Preview buttons functionality
document.addEventListener('DOMContentLoaded', function() {
    const previewButtons = document.querySelectorAll('.btn-secondary');
    
    previewButtons.forEach(button => {
        if (button.textContent.includes('Preview')) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.closest('.section');
                const sectionTitle = section.querySelector('.section-title').textContent;
                
                alert(`Previewing: ${sectionTitle}`);
            });
        }
    });
});




  // Add animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const footerElements = document.querySelectorAll('.footer-brand, .footer-links, .footer-contact');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animationPlayState = 'running';
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            
            // Initially pause all animations
            footerElements.forEach(element => {
                element.style.animationPlayState = 'paused';
                observer.observe(element);
            });
        });