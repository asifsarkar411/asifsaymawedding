/**
 * Main Frontend Interactions:
 * - GSAP + ScrollTrigger & AOS initialization
 * - Lottie Hero Avatar (if configured)
 * - Live Countdown Timer
 * - Falling Petals / Sparkles in Hero
 * - Gallery Lightbox
 * - RSVP AJAX Submission
 * - Add to Calendar (.ics) & Web Share
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Initialize AOS
    if (typeof AOS !== 'undefined') {
        document.body.classList.add('aos-enabled');
        AOS.init({
            duration: 900,
            once: true,
            offset: 40,
            easing: 'ease-out-cubic'
        });
    } else {
        document.querySelectorAll('[data-aos]').forEach(el => el.classList.add('aos-animate'));
    }

    // 2. GSAP ScrollTrigger Animations
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);

        // Hero parallax avatars
        gsap.to('.hero-parallax', {
            yPercent: -12,
            ease: 'none',
            scrollTrigger: {
                trigger: '#section-hero',
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });

        // Timeline items stagger
        gsap.utils.toArray('.timeline-item').forEach((item) => {
            gsap.from(item, {
                opacity: 0,
                y: 40,
                scale: 0.96,
                duration: 0.75,
                immediateRender: false,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: item,
                    start: 'top 88%',
                    once: true
                }
            });
        });

        // Royal cards subtle scroll reveal
        gsap.utils.toArray('.royal-card').forEach((card) => {
            gsap.from(card, {
                y: 24,
                duration: 0.65,
                immediateRender: false,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: card,
                    start: 'top 90%',
                    once: true
                }
            });
        });
    }

    // 3. Lottie Hero Animation (if URL provided)
    const lottieContainer = document.getElementById('hero-lottie');
    if (lottieContainer && lottieContainer.dataset.lottieUrl && typeof lottie !== 'undefined') {
        lottie.loadAnimation({
            container: lottieContainer,
            renderer: 'svg',
            loop: true,
            autoplay: true,
            path: lottieContainer.dataset.lottieUrl
        });
    }

    // 4. Live Countdown Timer
    const countdownEl = document.getElementById('wedding-countdown');
    if (countdownEl) {
        const targetStr = countdownEl.dataset.targetDate;
        const targetTime = new Date(targetStr.replace(' ', 'T')).getTime();

        const daysEl = document.getElementById('cd-days');
        const hoursEl = document.getElementById('cd-hours');
        const minsEl = document.getElementById('cd-mins');
        const secsEl = document.getElementById('cd-secs');

        function updateCountdown() {
            const now = Date.now();
            const diff = targetTime - now;

            if (isNaN(targetTime) || diff <= 0) {
                if (daysEl) daysEl.textContent = '00';
                if (hoursEl) hoursEl.textContent = '00';
                if (minsEl) minsEl.textContent = '00';
                if (secsEl) secsEl.textContent = '00';
                return;
            }

            const d = Math.floor(diff / (1000 * 60 * 60 * 24));
            const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
            const m = Math.floor((diff / (1000 * 60)) % 60);
            const s = Math.floor((diff / 1000) % 60);

            if (daysEl) daysEl.textContent = String(d).padStart(2, '0');
            if (hoursEl) hoursEl.textContent = String(h).padStart(2, '0');
            if (minsEl) minsEl.textContent = String(m).padStart(2, '0');
            if (secsEl) secsEl.textContent = String(s).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // 5. Falling Petals (GPU transform only)
    const petalsBox = document.getElementById('petals-container');
    if (petalsBox) {
        const colors = ['#E8B4B8', '#C9A227', '#f7d6d9', '#6B0F1A'];
        const count = window.innerWidth < 640 ? 12 : 20;

        for (let i = 0; i < count; i++) {
            const petal = document.createElement('span');
            petal.className = 'petal';
            const size = 10 + Math.random() * 10;
            petal.style.width = size + 'px';
            petal.style.height = size + 'px';
            petal.style.left = Math.random() * 100 + 'vw';
            petal.style.backgroundColor = colors[i % colors.length];
            petalsBox.appendChild(petal);

            if (typeof gsap !== 'undefined') {
                gsap.to(petal, {
                    y: window.innerHeight + 80,
                    x: (Math.random() - 0.5) * 140,
                    rotation: 360 * (Math.random() > 0.5 ? 1 : -1),
                    duration: 7 + Math.random() * 6,
                    delay: Math.random() * 6,
                    repeat: -1,
                    ease: 'none'
                });
            }
        }
    }

    // 6. Gallery Lightbox
    const lightbox = document.getElementById('gallery-lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxCaption = document.getElementById('lightbox-caption');
    const lightboxClose = document.getElementById('lightbox-close');

    document.querySelectorAll('.gallery-trigger').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = btn.dataset.src;
            if (lightboxCaption) lightboxCaption.textContent = btn.dataset.caption || '';
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
        });
    });

    if (lightboxClose && lightbox) {
        lightboxClose.addEventListener('click', () => {
            lightbox.classList.add('hidden');
            lightbox.classList.remove('flex');
        });
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) {
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
            }
        });
    }

    // 7. RSVP AJAX Form Submission
    const rsvpForm = document.getElementById('rsvp-form');
    if (rsvpForm) {
        rsvpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('rsvp-submit-btn');
            const errorBox = document.getElementById('rsvp-error');
            const successBox = document.getElementById('rsvp-success');

            if (errorBox) errorBox.classList.add('hidden');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-70');
            }

            try {
                const formData = new FormData(rsvpForm);
                const res = await fetch(rsvpForm.action, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.ok) {
                    rsvpForm.classList.add('hidden');
                    if (successBox) {
                        successBox.classList.remove('hidden');
                        if (typeof gsap !== 'undefined') {
                            gsap.from(successBox, { scale: 0.85, opacity: 0, duration: 0.5, ease: 'back.out(1.7)' });
                        }
                    }
                } else {
                    if (errorBox) {
                        errorBox.textContent = data.error || 'Could not submit RSVP. Please try again.';
                        errorBox.classList.remove('hidden');
                    }
                }
            } catch (err) {
                if (errorBox) {
                    errorBox.textContent = 'Network error. Please try again.';
                    errorBox.classList.remove('hidden');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-70');
                }
            }
        });
    }

    // 8. Add to Calendar (.ics download)
    const calBtn = document.getElementById('add-to-calendar-btn');
    if (calBtn) {
        calBtn.addEventListener('click', () => {
            const title = calBtn.dataset.title || 'Wedding Celebration';
            const dateStr = calBtn.dataset.date || '2026-12-25 18:30:00';
            const location = calBtn.dataset.location || '';
            const start = new Date(dateStr.replace(' ', 'T'));
            const end = new Date(start.getTime() + 4 * 60 * 60 * 1000);

            function toIcsDate(d) {
                return d.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
            }

            const ics = [
                'BEGIN:VCALENDAR',
                'VERSION:2.0',
                'PRODID:-//Royal Wedding Invitation//EN',
                'BEGIN:VEVENT',
                'DTSTART:' + toIcsDate(start),
                'DTEND:' + toIcsDate(end),
                'SUMMARY:' + title,
                'LOCATION:' + location,
                'DESCRIPTION:We look forward to celebrating with you!',
                'END:VEVENT',
                'END:VCALENDAR'
            ].join('\r\n');

            const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'wedding-invitation.ics';
            a.click();
            URL.revokeObjectURL(url);
        });
    }

    // 9. Share Button (Web Share API with clipboard fallback)
    const shareBtn = document.getElementById('share-invite-btn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            const shareData = {
                title: document.title,
                text: shareBtn.dataset.text || 'You are invited to our wedding!',
                url: window.location.href
            };
            if (navigator.share) {
                try { await navigator.share(shareData); } catch (e) {}
            } else if (navigator.clipboard) {
                await navigator.clipboard.writeText(window.location.href);
                const orig = shareBtn.textContent;
                shareBtn.textContent = 'Link Copied!';
                setTimeout(() => { shareBtn.textContent = orig; }, 2000);
            }
        });
    }
});
