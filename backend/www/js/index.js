document.documentElement.classList.add('js-reveal');

const header = document.getElementById('header');
const logoImg = document.querySelector('.logo img');

window.addEventListener('scroll', () => {
    if (!header) return;
    if (window.scrollY > 40) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

const revealElements = document.querySelectorAll('.animate-on-scroll');

if ('IntersectionObserver' in window) {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('in-view');
            }
        });
    }, observerOptions);

    revealElements.forEach(el => {
        observer.observe(el);
    });
} else {
    revealElements.forEach(el => {
        el.classList.add('in-view');
    });
}

document.querySelectorAll('a[href^="#"]:not(.logo)').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
