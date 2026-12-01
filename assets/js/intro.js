/**
 * Opening Animation Controller:
 * 1. Wax Seal breaks
 * 2. Envelope flap opens & card slides up
 * 3. Card cover opens like a book (3D rotateY)
 * 4. 3D Royal Gates swing open with perspective
 * 5. Smooth zoom-in reveal + Background music start + Mute toggle + Replay button
 */
(function () {
    const overlay = document.getElementById('intro-overlay');
    const siteWrapper = document.getElementById('site-wrapper');
    const openBtn = document.getElementById('tap-to-open-btn');
    const skipBtn = document.getElementById('skip-intro-btn');
    const replayBtn = document.getElementById('replay-intro-btn');
    const musicToggle = document.getElementById('music-toggle-btn');
    const bgAudio = document.getElementById('bg-music');

    if (!overlay) return;

    function startMusic() {
        if (!bgAudio || !bgAudio.getAttribute('src')) return;
        bgAudio.volume = 0.45;
        const playPromise = bgAudio.play();
        if (playPromise !== undefined) {
            playPromise.then(() => {
                if (musicToggle) {
                    musicToggle.classList.remove('hidden');
                    updateMusicIcon(true);
                }
            }).catch(() => {
                if (musicToggle) {
                    musicToggle.classList.remove('hidden');
                    updateMusicIcon(false);
                }
            });
        }
    }

    function updateMusicIcon(isPlaying) {
        if (!musicToggle) return;
        const onIcon = musicToggle.querySelector('.icon-sound-on');
        const offIcon = musicToggle.querySelector('.icon-sound-off');
        if (onIcon && offIcon) {
            onIcon.classList.toggle('hidden', !isPlaying);
            offIcon.classList.toggle('hidden', isPlaying);
        }
    }

    if (musicToggle && bgAudio) {
        musicToggle.addEventListener('click', () => {
            if (bgAudio.paused) {
                bgAudio.play().then(() => updateMusicIcon(true)).catch(() => {});
            } else {
                bgAudio.pause();
                updateMusicIcon(false);
            }
        });
    }

    function finishIntro() {
        sessionStorage.setItem('royal_intro_played', '1');
        overlay.classList.add('hidden-intro');
        document.body.classList.remove('overflow-hidden');
        if (siteWrapper) {
            siteWrapper.style.transform = '';
            siteWrapper.style.opacity = '1';
        }
        if (typeof AOS !== 'undefined') {
            if (typeof AOS.refreshHard === 'function') {
                AOS.refreshHard();
            } else {
                AOS.refresh();
            }
        }
        if (typeof ScrollTrigger !== 'undefined') {
            ScrollTrigger.refresh();
        }
    }

    let opened = false;

    function resetIntroElements() {
        opened = false;
        overlay.classList.remove('hidden-intro');
        overlay.style.opacity = '1';
        document.body.classList.add('overflow-hidden');
        if (typeof gsap !== 'undefined') {
            gsap.set('#tap-to-open-btn', { scale: 1, opacity: 1 });
            gsap.set('.envelope-flap', { rotateX: 0 });
            gsap.set('.envelope-card', { y: 0, scale: 1 });
            gsap.set('.envelope-card-cover', { rotateY: 0 });
            gsap.set('.envelope-stage', { opacity: 1, scale: 1 });
            gsap.set('.royal-gate-left', { rotateY: 0 });
            gsap.set('.royal-gate-right', { rotateY: 0 });
            gsap.set('#site-wrapper', { scale: 1, opacity: 1 });
        }
    }

    if (replayBtn) {
        replayBtn.addEventListener('click', () => {
            sessionStorage.removeItem('royal_intro_played');
            window.scrollTo({ top: 0, behavior: 'instant' });
            resetIntroElements();
        });
    }

    const alreadyPlayed = sessionStorage.getItem('royal_intro_played') === '1';
    if (alreadyPlayed) {
        finishIntro();
        if (bgAudio && bgAudio.getAttribute('src') && musicToggle) {
            musicToggle.classList.remove('hidden');
            updateMusicIcon(false);
        }
        return;
    }

    document.body.classList.add('overflow-hidden');

    if (skipBtn) {
        skipBtn.addEventListener('click', () => {
            startMusic();
            finishIntro();
        });
    }

    if (openBtn) {
        openBtn.addEventListener('click', () => {
            if (opened) return;
            opened = true;
            startMusic();

            if (typeof gsap === 'undefined') {
                finishIntro();
                return;
            }

            const tl = gsap.timeline({ onComplete: finishIntro });

            // 1. Wax seal breaks & pops
            tl.to('#tap-to-open-btn', {
                scale: 1.4,
                opacity: 0,
                duration: 0.35,
                ease: 'back.in(2)'
            })
            // 2. Envelope flap opens
            .to('.envelope-flap', {
                rotateX: 180,
                duration: 0.55,
                ease: 'power2.inOut'
            }, '-=0.1')
            // 3. Card slides up out of envelope
            .to('.envelope-card', {
                y: -95,
                scale: 1.12,
                duration: 0.65,
                ease: 'power3.out'
            })
            // 4. Card front cover opens like a book!
            .to('.envelope-card-cover', {
                rotateY: -155,
                duration: 0.85,
                ease: 'power2.inOut'
            })
            // Pause briefly so guest reads the opened card
            .to({}, { duration: 0.5 })
            // 5. Envelope fades out as royal gates take center stage
            .to('.envelope-stage', {
                opacity: 0,
                scale: 0.9,
                duration: 0.45,
                ease: 'power2.in'
            })
            // 6. 3D Royal Gates swing open
            .to('.royal-gate-left', {
                rotateY: -110,
                duration: 1.25,
                ease: 'power3.inOut'
            }, '-=0.15')
            .to('.royal-gate-right', {
                rotateY: 110,
                duration: 1.25,
                ease: 'power3.inOut'
            }, '<')
            // 7. Smooth zoom-in reveal of the website
            .fromTo('#site-wrapper',
                { scale: 0.9, opacity: 0.25 },
                { scale: 1, opacity: 1, duration: 1.05, ease: 'power2.out' },
                '-=0.95'
            )
            .to('#intro-overlay', {
                opacity: 0,
                duration: 0.4,
                ease: 'power1.out'
            }, '-=0.35');
        });
    }
})();
