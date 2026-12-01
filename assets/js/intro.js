/**
 * Opening Animation Controller:
 * 1. Wax Seal breaks
 * 2. Envelope flap opens & card slides up + opens like a book
 * 3. 3D Royal Gates swing open with perspective
 * 4. Smooth zoom-in reveal + Background music start + Mute toggle
 * 5. Plays once per session via sessionStorage + Skip Intro button
 */
(function () {
    const overlay = document.getElementById('intro-overlay');
    const siteWrapper = document.getElementById('site-wrapper');
    const openBtn = document.getElementById('tap-to-open-btn');
    const skipBtn = document.getElementById('skip-intro-btn');
    const musicToggle = document.getElementById('music-toggle-btn');
    const bgAudio = document.getElementById('bg-music');

    if (!overlay) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const alreadyPlayed = sessionStorage.getItem('royal_intro_played') === '1';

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
    }

    if (alreadyPlayed || prefersReduced) {
        finishIntro();
        if (bgAudio && bgAudio.getAttribute('src') && musicToggle) {
            musicToggle.classList.remove('hidden');
            updateMusicIcon(false);
        }
        return;
    }

    // Lock scroll while intro is active
    document.body.classList.add('overflow-hidden');

    if (skipBtn) {
        skipBtn.addEventListener('click', () => {
            startMusic();
            finishIntro();
        });
    }

    let opened = false;
    if (openBtn) {
        openBtn.addEventListener('click', () => {
            if (opened) return;
            opened = true;
            startMusic();

            if (typeof gsap === 'undefined') {
                finishIntro();
                return;
            }

            const tl = gsap.timeline({
                onComplete: finishIntro
            });

            // 1. Wax seal breaks & fades
            tl.to('#tap-to-open-btn', {
                scale: 1.35,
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
            // 3. Card slides up and opens slightly like a book
            .to('.envelope-card', {
                y: -85,
                scale: 1.08,
                duration: 0.6,
                ease: 'power3.out'
            })
            .to('.envelope-card', {
                rotateY: -18,
                duration: 0.35,
                ease: 'power1.inOut'
            })
            // 4. Fade envelope out as royal gates take focus
            .to('.envelope-stage', {
                opacity: 0,
                scale: 0.9,
                duration: 0.45,
                ease: 'power2.in'
            })
            // 5. Swing open 3D Royal Gates
            .to('.royal-gate-left', {
                rotateY: -108,
                duration: 1.15,
                ease: 'power3.inOut'
            }, '-=0.15')
            .to('.royal-gate-right', {
                rotateY: 108,
                duration: 1.15,
                ease: 'power3.inOut'
            }, '<')
            // 6. Zoom-in reveal of website
            .fromTo('#site-wrapper',
                { scale: 0.92, opacity: 0.3 },
                { scale: 1, opacity: 1, duration: 1.0, ease: 'power2.out' },
                '-=0.9'
            )
            .to('#intro-overlay', {
                opacity: 0,
                duration: 0.4,
                ease: 'power1.out'
            }, '-=0.3');
        });
    }
})();
