const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const revealItems = document.querySelectorAll('.reveal');
const root = document.documentElement;
root.dataset.theme = 'dark';
window.localStorage.removeItem('theme-preference');

const urgencyAnnouncement = document.querySelector('[data-urgency-announcement]');

if (urgencyAnnouncement instanceof HTMLElement) {
    const days = urgencyAnnouncement.querySelector('[data-urgency-days]');
    const hours = urgencyAnnouncement.querySelector('[data-urgency-hours]');
    const minutes = urgencyAnnouncement.querySelector('[data-urgency-minutes]');
    const seconds = urgencyAnnouncement.querySelector('[data-urgency-seconds]');
    const formatCountdownUnit = (value) => String(Math.max(0, value)).padStart(2, '0');
    const durationSeconds = Number.parseInt(urgencyAnnouncement.dataset.countdownDurationSeconds || '', 10);
    const durationMs = Number.isFinite(durationSeconds) && durationSeconds > 0
        ? durationSeconds * 1000
        : (5 * 60 + 35) * 60 * 1000;
    const storageKey = 'creativequad-urgency-countdown-5h35-v1-expires-at';

    let expiresAt = Number.parseInt(window.localStorage.getItem(storageKey) || '', 10);

    if (!Number.isFinite(expiresAt) || expiresAt <= Date.now()) {
        expiresAt = Date.now() + durationMs;
        window.localStorage.setItem(storageKey, String(expiresAt));
    }

    const updateUrgencyCountdown = () => {
        let remaining = Math.max(0, expiresAt - Date.now());

        if (remaining === 0) {
            expiresAt = Date.now() + durationMs;
            window.localStorage.setItem(storageKey, String(expiresAt));
            remaining = durationMs;
        }

        const totalSeconds = Math.floor(remaining / 1000);
        const remainingHours = Math.floor(totalSeconds / 3600);
        const remainingMinutes = Math.floor((totalSeconds % 3600) / 60);
        const remainingSeconds = totalSeconds % 60;

        if (days) days.textContent = '00';
        if (hours) hours.textContent = formatCountdownUnit(remainingHours);
        if (minutes) minutes.textContent = formatCountdownUnit(remainingMinutes);
        if (seconds) seconds.textContent = formatCountdownUnit(remainingSeconds);
    };

    updateUrgencyCountdown();
    window.setInterval(updateUrgencyCountdown, 1000);
}

if (prefersReducedMotion.matches || !('IntersectionObserver' in window)) {
    revealItems.forEach((item) => item.classList.add('reveal-visible'));
} else {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('reveal-visible');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.18,
            rootMargin: '0px 0px -8% 0px',
        },
    );

revealItems.forEach((item) => observer.observe(item));
}

const lessonItems = document.querySelectorAll('[data-lesson]');
const activeLessonKicker = document.getElementById('lms-active-lesson-kicker');
const activeLessonTitle = document.getElementById('lms-active-lesson-title');
const activeLessonDescription = document.getElementById('lms-active-lesson-description');
const activeLessonDuration = document.getElementById('lms-active-lesson-duration');
const activeModuleLabel = document.getElementById('lms-active-module-label');
const activeVideoTitle = document.getElementById('lms-active-video-title');
const videoPoster = document.getElementById('lms-video-poster');
const promptModal = document.querySelector('[data-lms-prompt-modal]');
const promptContent = promptModal?.querySelector('[data-prompt-content]');
const promptCopyButton = promptModal?.querySelector('[data-prompt-copy]');
const promptCopyLabel = promptModal?.querySelector('[data-prompt-copy-label]');
const promptStatus = promptModal?.querySelector('[data-prompt-status]');
const timedPromptPlayers = new WeakMap();
let youtubeApiPromise;
let activePromptPlayer = null;
let promptTextCache = '';

const loadYouTubeIframeApi = () => {
    if (window.YT?.Player) {
        return Promise.resolve(window.YT);
    }

    if (youtubeApiPromise) {
        return youtubeApiPromise;
    }

    youtubeApiPromise = new Promise((resolve, reject) => {
        const previousCallback = window.onYouTubeIframeAPIReady;
        const timeout = window.setTimeout(() => reject(new Error('YouTube player API timed out.')), 12000);

        window.onYouTubeIframeAPIReady = () => {
            window.clearTimeout(timeout);
            previousCallback?.();
            resolve(window.YT);
        };

        if (!document.querySelector('script[data-youtube-iframe-api]')) {
            const script = document.createElement('script');
            script.src = 'https://www.youtube.com/iframe_api';
            script.async = true;
            script.dataset.youtubeIframeApi = 'true';
            script.addEventListener('error', () => {
                window.clearTimeout(timeout);
                reject(new Error('YouTube player API could not be loaded.'));
            });
            document.head.append(script);
        }
    });

    return youtubeApiPromise;
};

const loadPromptText = async (url) => {
    if (promptTextCache) {
        return promptTextCache;
    }

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'text/plain' },
    });

    if (!response.ok) {
        throw new Error('The prompt could not be loaded.');
    }

    promptTextCache = await response.text();

    return promptTextCache;
};

const closePromptModal = (resumeVideo = true) => {
    if (!(promptModal instanceof HTMLElement) || promptModal.hidden) {
        return;
    }

    promptModal.hidden = true;
    document.body.classList.remove('is-lms-prompt-open');

    if (resumeVideo && activePromptPlayer?.playVideo) {
        activePromptPlayer.playVideo();
    }

    activePromptPlayer = null;
};

const openPromptModal = async (player, promptUrl) => {
    if (!(promptModal instanceof HTMLElement) || !(promptContent instanceof HTMLTextAreaElement)) {
        return;
    }

    player.pauseVideo?.();
    activePromptPlayer = player;
    promptModal.hidden = false;
    document.body.classList.add('is-lms-prompt-open');
    promptContent.value = 'Loading your prompt...';
    promptCopyButton?.setAttribute('disabled', '');

    if (promptStatus instanceof HTMLElement) {
        promptStatus.textContent = '';
    }

    promptCopyButton?.focus();

    try {
        promptContent.value = await loadPromptText(promptUrl);
        promptCopyButton?.removeAttribute('disabled');
        promptContent.scrollTop = 0;
        promptCopyButton?.focus();
    } catch (error) {
        promptContent.value = 'The prompt could not be loaded here. Use “Open full prompt” below to view and copy it.';

        if (promptStatus instanceof HTMLElement) {
            promptStatus.textContent = error instanceof Error ? error.message : 'The prompt could not be loaded.';
        }
    }
};

const hideAccessCue = (shell, immediate = false) => {
    const cue = shell.querySelector('[data-access-cue]');
    const state = timedPromptPlayers.get(shell);

    if (!(cue instanceof HTMLElement)) {
        return;
    }

    if (state?.accessCueTimeoutId) {
        window.clearTimeout(state.accessCueTimeoutId);
        state.accessCueTimeoutId = null;
    }

    cue.classList.remove('is-visible');

    if (immediate) {
        cue.hidden = true;
        return;
    }

    window.setTimeout(() => {
        if (!cue.classList.contains('is-visible')) {
            cue.hidden = true;
        }
    }, 220);
};

const showAccessCue = (shell) => {
    const cue = shell.querySelector('[data-access-cue]');
    const state = timedPromptPlayers.get(shell);

    if (!(cue instanceof HTMLElement) || !state) {
        return;
    }

    cue.hidden = false;
    window.requestAnimationFrame(() => cue.classList.add('is-visible'));
    state.accessCueTimeoutId = window.setTimeout(() => hideAccessCue(shell), 9000);
};

const startTimedPromptWatcher = (shell, player) => {
    const state = timedPromptPlayers.get(shell);

    if (!state || state.intervalId) {
        return;
    }

    const hasPromptPending = !state.promptShown && state.promptUrl;
    const hasAccessCuePending = !state.accessCueShown && Number.isFinite(state.accessCueTime);

    if (!hasPromptPending && !hasAccessCuePending) {
        return;
    }

    state.intervalId = window.setInterval(() => {
        const currentTime = Number(player.getCurrentTime?.() || 0);

        if (!state.promptShown && state.promptUrl && currentTime >= state.promptTime) {
            state.promptShown = true;
            window.clearInterval(state.intervalId);
            state.intervalId = null;
            openPromptModal(player, state.promptUrl);
            return;
        }

        if (!state.accessCueShown && currentTime >= state.accessCueTime) {
            state.accessCueShown = true;
            showAccessCue(shell);

            if (state.promptShown) {
                window.clearInterval(state.intervalId);
                state.intervalId = null;
            }
        }
    }, 400);
};

const initializeTimedPromptPlayer = async (shell, frame, embedSrc) => {
    const existingState = timedPromptPlayers.get(shell);

    shell.classList.add('is-playing');

    if (existingState?.player) {
        existingState.player.seekTo?.(0, true);
        existingState.player.playVideo?.();
        return;
    }

    const separator = embedSrc.includes('?') ? '&' : '?';
    frame.src = `${embedSrc}${separator}autoplay=1&controls=1&enablejsapi=1`;

    try {
        const YT = await loadYouTubeIframeApi();
        const state = {
            player: null,
            intervalId: null,
            promptShown: false,
            promptTime: Number(shell.dataset.promptTime || 169),
            promptUrl: shell.dataset.promptUrl || '',
            accessCueShown: false,
            accessCueTime: Number(shell.dataset.accessCueTime),
            accessCueTimeoutId: null,
        };

        state.player = new YT.Player(frame, {
            events: {
                onReady: (event) => {
                    loadPromptText(state.promptUrl).catch(() => {});
                    event.target.playVideo();
                },
                onStateChange: (event) => {
                    if (event.data === YT.PlayerState.PLAYING) {
                        startTimedPromptWatcher(shell, event.target);
                        return;
                    }

                    if (state.intervalId) {
                        window.clearInterval(state.intervalId);
                        state.intervalId = null;
                    }
                },
            },
        });

        timedPromptPlayers.set(shell, state);
    } catch (error) {
        console.warn('Timed lesson prompt is unavailable:', error);
    }
};

promptModal?.querySelectorAll('[data-prompt-close]').forEach((button) => {
    button.addEventListener('click', () => closePromptModal());
});

promptCopyButton?.addEventListener('click', async () => {
    if (!(promptContent instanceof HTMLTextAreaElement) || !promptContent.value) {
        return;
    }

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(promptContent.value);
        } else {
            promptContent.select();
            document.execCommand('copy');
            promptContent.setSelectionRange(0, 0);
        }

        if (promptCopyLabel instanceof HTMLElement) {
            promptCopyLabel.textContent = 'Copied!';
            window.setTimeout(() => {
                promptCopyLabel.textContent = 'Copy prompt';
            }, 1800);
        }

        if (promptStatus instanceof HTMLElement) {
            promptStatus.textContent = 'Prompt copied. Paste it into Codex or ChatGPT.';
        }
    } catch {
        promptContent.focus();
        promptContent.select();

        if (promptStatus instanceof HTMLElement) {
            promptStatus.textContent = 'Copy was blocked. The prompt is selected so you can copy it manually.';
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && promptModal instanceof HTMLElement && !promptModal.hidden) {
        closePromptModal();
    }
});

const stopLockedVideo = (lesson) => {
    const shell = lesson.querySelector('[data-video-shell]');
    const frame = lesson.querySelector('[data-video-frame]');

    if (!shell || !frame) {
        return;
    }

    const timedState = timedPromptPlayers.get(shell);

    if (timedState?.intervalId) {
        window.clearInterval(timedState.intervalId);
        timedState.intervalId = null;
    }

    hideAccessCue(shell, true);

    timedState?.player?.stopVideo?.();
    shell.classList.remove('is-playing');

    if (!timedState?.player) {
        frame.removeAttribute('src');
    }

    if (activePromptPlayer === timedState?.player) {
        closePromptModal(false);
    }
};

const activateLesson = (lesson, shouldOpen = true) => {
    lessonItems.forEach((item) => {
        const trigger = item.querySelector('.lms-lesson-trigger');
        const panel = item.querySelector('.lms-lesson-panel');
        const isActive = item === lesson && shouldOpen;

        item.classList.toggle('is-current', isActive);
        trigger?.setAttribute('aria-expanded', String(isActive));
        panel?.classList.toggle('is-open', isActive);

        if (!isActive) {
            stopLockedVideo(item);
        }
    });

    if (!shouldOpen) {
        stopLockedVideo(lesson);
        return;
    }

    if (!activeLessonKicker || !activeLessonTitle || !activeLessonDescription || !activeLessonDuration || !activeModuleLabel || !activeVideoTitle || !videoPoster) {
        return;
    }

    activeLessonKicker.textContent = lesson.dataset.kicker || '';
    activeLessonTitle.textContent = lesson.dataset.title || '';
    activeLessonDescription.textContent = lesson.dataset.description || '';
    activeLessonDuration.textContent = lesson.dataset.duration || '';
    activeModuleLabel.textContent = lesson.dataset.module || '';
    activeVideoTitle.textContent = lesson.dataset.videoTitle || '';

    if (lesson.dataset.image) {
        videoPoster.style.background = `
            linear-gradient(160deg, rgba(121, 73, 255, 0.28), rgba(7, 21, 34, 0.42) 36%, rgba(255, 93, 177, 0.18) 100%),
            radial-gradient(circle at 18% 24%, rgba(217, 193, 255, 0.2), transparent 22%),
            url('${lesson.dataset.image}') center/cover no-repeat
        `;
    }
};

lessonItems.forEach((lesson) => {
    lesson.querySelector('.lms-lesson-trigger')?.addEventListener('click', () => {
        const trigger = lesson.querySelector('.lms-lesson-trigger');
        const isExpanded = trigger?.getAttribute('aria-expanded') === 'true';

        activateLesson(lesson, !isExpanded);
    });

    lesson.querySelector('[data-video-play]')?.addEventListener('click', (event) => {
        const button = event.currentTarget;
        const shell = lesson.querySelector('[data-video-shell]');
        const frame = lesson.querySelector('[data-video-frame]');

        if (!(button instanceof HTMLElement) || !shell || !(frame instanceof HTMLIFrameElement)) {
            return;
        }

        const embedSrc = button.dataset.embedSrc;

        if (!embedSrc) {
            return;
        }

        if (shell.dataset.promptTime && shell.dataset.promptUrl) {
            initializeTimedPromptPlayer(shell, frame, embedSrc);
            return;
        }

        const separator = embedSrc.includes('?') ? '&' : '?';
        frame.src = `${embedSrc}${separator}autoplay=1&controls=1`;
        shell.classList.add('is-playing');
    });

    lesson.querySelector('[data-access-cue-close]')?.addEventListener('click', () => {
        const shell = lesson.querySelector('[data-video-shell]');

        if (shell) {
            hideAccessCue(shell);
        }
    });
});

const countdownRoot = document.getElementById('pricing-countdown');
const passwordToggles = document.querySelectorAll('[data-password-toggle]');
const adminAnalyticsRoot = document.querySelector('[data-admin-analytics]');
const adminDashboard = document.querySelector('[data-admin-dashboard]');
const heroVideoStage = document.querySelector('[data-hero-video-stage]');
const heroVideoShell = document.querySelector('[data-hero-video-shell]');
const heroVideoFrame = document.querySelector('[data-hero-video-frame]');
const heroVideoPosterButton = document.querySelector('[data-hero-video-play]');
const heroVideoElement = document.querySelector('[data-hero-video-element]');

if (adminDashboard instanceof HTMLElement) {
    const tabs = [...adminDashboard.querySelectorAll('[data-admin-tab]')];
    const panels = [...adminDashboard.querySelectorAll('[data-admin-panel]')];
    const eyebrow = adminDashboard.querySelector('[data-admin-section-eyebrow]');
    const title = adminDashboard.querySelector('[data-admin-section-title]');
    const description = adminDashboard.querySelector('[data-admin-section-description]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const panelCopy = {
        overview: {
            eyebrow: 'Dashboard Overview',
            title: 'Your course business at a glance',
            description: 'Review revenue, active students, and the payment queue from one focused workspace.',
        },
        attribution: {
            eyebrow: 'Revenue Sources',
            title: 'Know which campaigns create students',
            description: 'Connect completed enrollments to campaign touches, UTM sources, and referring websites.',
        },
        traffic: {
            eyebrow: 'Realtime Traffic',
            title: 'See how visitors move through the site',
            description: 'Monitor live visitors, page views, top pages, and the latest activity without leaving the dashboard.',
        },
        'students-orders': {
            eyebrow: 'Orders & Students',
            title: 'Manage enrollments and payment access',
            description: 'Enroll students manually, approve offline payments, and review purchased accounts in one place.',
        },
        offers: {
            eyebrow: 'Offers',
            title: 'Control promotions and conversion tools',
            description: 'Create coupon codes and manage the checkout exit offer shown to undecided visitors.',
        },
        payments: {
            eyebrow: 'Payments',
            title: 'Configure checkout test pricing safely',
            description: 'Switch between the live course price and a temporary test amount for payment verification.',
        },
    };

    const validNames = new Set(tabs.map((tab) => tab.dataset.adminTab));

    const activateAdminPanel = (requestedName, { updateLocation = true, moveFocus = false } = {}) => {
        const name = validNames.has(requestedName) ? requestedName : 'overview';
        const copy = panelCopy[name] ?? panelCopy.overview;

        tabs.forEach((tab) => {
            const isActive = tab.dataset.adminTab === name;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', String(isActive));
            tab.tabIndex = isActive ? 0 : -1;

            if (isActive && moveFocus) {
                tab.focus({ preventScroll: true });
            }
        });

        panels.forEach((panel) => {
            const isActive = panel.dataset.adminPanel === name;
            panel.hidden = !isActive;
            panel.classList.toggle('is-active', isActive);
        });

        if (eyebrow) eyebrow.textContent = copy.eyebrow;
        if (title) title.textContent = copy.title;
        if (description) description.textContent = copy.description;

        window.sessionStorage.setItem('creativequad.admin.activePanel', name);

        if (updateLocation) {
            window.history.replaceState(null, '', `#${name}`);
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
        }
    };

    const hashPanel = window.location.hash.replace('#', '');
    const defaultPanel = adminDashboard.dataset.defaultPanel || 'overview';
    const savedPanel = window.sessionStorage.getItem('creativequad.admin.activePanel');
    const initialPanel = validNames.has(hashPanel)
        ? hashPanel
        : defaultPanel !== 'overview'
          ? defaultPanel
          : savedPanel;

    activateAdminPanel(initialPanel, { updateLocation: false });

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateAdminPanel(tab.dataset.adminTab));
        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
                return;
            }

            event.preventDefault();
            const delta = ['ArrowRight', 'ArrowDown'].includes(event.key) ? 1 : -1;
            const nextIndex = event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? tabs.length - 1
                  : (index + delta + tabs.length) % tabs.length;

            activateAdminPanel(tabs[nextIndex].dataset.adminTab, { moveFocus: true });
        });
    });

    window.addEventListener('hashchange', () => {
        const name = window.location.hash.replace('#', '');
        if (validNames.has(name)) {
            activateAdminPanel(name, { updateLocation: false });
        }
    });
}

const startHeroVideo = ({ muted = false, fallbackToMuted = false } = {}) => {
    if (!(heroVideoElement instanceof HTMLVideoElement) || !(heroVideoFrame instanceof HTMLElement)) {
        return Promise.resolve(false);
    }

    heroVideoElement.muted = muted;
    heroVideoElement.defaultMuted = muted;
    heroVideoElement.volume = 1;
    heroVideoFrame.classList.add('is-playing');

    const playback = heroVideoElement.play();

    if (playback && typeof playback.catch === 'function') {
        return playback.catch(() => {
            if (fallbackToMuted && !muted) {
                heroVideoElement.muted = true;
                heroVideoElement.defaultMuted = true;

                const mutedPlayback = heroVideoElement.play();

                if (mutedPlayback && typeof mutedPlayback.catch === 'function') {
                    return mutedPlayback.catch(() => {
                        heroVideoFrame.classList.remove('is-playing');
                        return false;
                    });
                }

                return true;
            }

            heroVideoFrame.classList.remove('is-playing');
            return false;
        });
    }

    return Promise.resolve(true);
};

heroVideoPosterButton?.addEventListener('click', () => {
    startHeroVideo({ muted: false });
});

if (heroVideoStage && heroVideoPosterButton && 'IntersectionObserver' in window) {
    let hasAutoStartedHeroVideo = false;

    const autoStartHeroVideo = new IntersectionObserver(
        (entries) => {
            const entry = entries[0];

            if (!entry?.isIntersecting || hasAutoStartedHeroVideo) {
                return;
            }

            if (!(heroVideoElement instanceof HTMLVideoElement)) {
                return;
            }

            startHeroVideo({ muted: false, fallbackToMuted: true });
            hasAutoStartedHeroVideo = true;
            autoStartHeroVideo.disconnect();
        },
        {
            threshold: 0.55,
            rootMargin: '0px 0px -6% 0px',
        },
    );

    autoStartHeroVideo.observe(heroVideoStage);
}

if (countdownRoot) {
    const hoursEl = countdownRoot.querySelector('[data-countdown="hours"]');
    const minutesEl = countdownRoot.querySelector('[data-countdown="minutes"]');
    const secondsEl = countdownRoot.querySelector('[data-countdown="seconds"]');
    const formatUnit = (value) => String(value).padStart(2, '0');
    const durationSeconds = Number.parseInt(countdownRoot.dataset.countdownDurationSeconds || '', 10);
    const durationMs = Number.isFinite(durationSeconds) && durationSeconds > 0
        ? durationSeconds * 1000
        : (5 * 60 + 35) * 60 * 1000;
    const storageKey = 'creativequad-pricing-countdown-5h35-v1-expires-at';

    let expiresAt = Number.parseInt(window.localStorage.getItem(storageKey) || '', 10);

    if (!Number.isFinite(expiresAt) || expiresAt <= Date.now()) {
        expiresAt = Date.now() + durationMs;
        window.localStorage.setItem(storageKey, String(expiresAt));
    }

    const renderCountdown = () => {
        let remaining = Math.max(0, expiresAt - Date.now());

        if (remaining === 0) {
            expiresAt = Date.now() + durationMs;
            window.localStorage.setItem(storageKey, String(expiresAt));
            remaining = durationMs;
        }

        const totalSeconds = Math.floor(remaining / 1000);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (hoursEl) hoursEl.textContent = formatUnit(hours);
        if (minutesEl) minutesEl.textContent = formatUnit(minutes);
        if (secondsEl) secondsEl.textContent = formatUnit(seconds);
    };

    renderCountdown();
    window.setInterval(renderCountdown, 1000);
}

passwordToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const field = toggle.closest('.checkout-password-wrap');
        const input = field?.querySelector('[data-password-input]');
        const label = toggle.querySelector('[data-password-toggle-label]');

        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const shouldShow = input.type === 'password';
        input.type = shouldShow ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', shouldShow ? 'true' : 'false');
        toggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');

        if (label) {
            label.textContent = shouldShow ? 'Hide' : 'Show';
        }
    });
});

const checkoutExitOffer = document.querySelector('[data-checkout-exit-offer]');

if (checkoutExitOffer instanceof HTMLElement) {
    const dismissKey = checkoutExitOffer.dataset.dismissKey || 'creativequad-checkout-offer-dismissed';
    const applyUrl = checkoutExitOffer.dataset.applyUrl || window.location.href;
    const dismissButtons = checkoutExitOffer.querySelectorAll('[data-checkout-exit-dismiss]');
    const applyButton = checkoutExitOffer.querySelector('[data-checkout-exit-apply]');
    const checkoutForm = document.querySelector('form[action*="checkout"]');
    let hasShownOffer = window.sessionStorage.getItem(dismissKey) === '1';
    let isLeavingBySubmit = false;

    const showCheckoutOffer = () => {
        if (hasShownOffer) {
            return false;
        }

        hasShownOffer = true;
        checkoutExitOffer.classList.add('is-visible');
        checkoutExitOffer.setAttribute('aria-hidden', 'false');
        window.history.pushState({ checkoutOfferOpen: true }, '', window.location.href);

        return true;
    };

    const hideCheckoutOffer = () => {
        checkoutExitOffer.classList.remove('is-visible');
        checkoutExitOffer.setAttribute('aria-hidden', 'true');
    };

    checkoutForm?.addEventListener('submit', () => {
        isLeavingBySubmit = true;
    });

    dismissButtons.forEach((button) => {
        button.addEventListener('click', () => {
            window.sessionStorage.setItem(dismissKey, '1');
            hideCheckoutOffer();
        });
    });

    applyButton?.addEventListener('click', () => {
        window.sessionStorage.setItem(dismissKey, '1');
        window.location.assign(applyUrl);
    });

    window.history.replaceState({ checkoutPage: true }, '', window.location.href);
    window.history.pushState({ checkoutGuard: true }, '', window.location.href);

    window.addEventListener('popstate', () => {
        if (showCheckoutOffer()) {
            return;
        }

        window.history.back();
    });

    document.addEventListener('mouseout', (event) => {
        if (event.clientY <= 8 && !event.relatedTarget) {
            showCheckoutOffer();
        }
    });

    window.addEventListener('beforeunload', (event) => {
        if (hasShownOffer || isLeavingBySubmit) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && checkoutExitOffer.classList.contains('is-visible')) {
            window.sessionStorage.setItem(dismissKey, '1');
            hideCheckoutOffer();
        }
    });
}

if (adminAnalyticsRoot instanceof HTMLElement) {
    const analyticsEndpoint = adminAnalyticsRoot.dataset.analyticsEndpoint;
    const updatedAtEl = adminAnalyticsRoot.querySelector('[data-analytics-updated-at]');
    const topPagesBody = adminAnalyticsRoot.querySelector('[data-analytics-top-pages]');
    const recentActivityBody = adminAnalyticsRoot.querySelector('[data-analytics-recent-activity]');
    let analyticsRefreshTimer;

    const formatNumber = (value) => new Intl.NumberFormat().format(Number(value || 0));

    const renderMetric = (key, value) => {
        const metricEl = adminAnalyticsRoot.querySelector(`[data-analytics-metric="${key}"]`);

        if (metricEl) {
            metricEl.textContent = formatNumber(value);
        }
    };

    const renderRows = (target, rows, builder, emptyMessage, colspan) => {
        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (!Array.isArray(rows) || rows.length === 0) {
            target.innerHTML = `<tr><td colspan="${colspan}" class="admin-empty-state">${emptyMessage}</td></tr>`;
            return;
        }

        target.innerHTML = rows.map(builder).join('');
    };

    const syncAnalytics = (payload) => {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        renderMetric('live_visitors', payload.live_visitors);
        renderMetric('unique_visitors_today', payload.unique_visitors_today);
        renderMetric('page_views_today', payload.page_views_today);
        renderMetric('unique_visitors_7d', payload.unique_visitors_7d);

        const totalMetricMeta = adminAnalyticsRoot.querySelector('[data-analytics-metric="unique_visitors_7d"]')?.nextElementSibling;

        if (totalMetricMeta instanceof HTMLElement && typeof payload.total_unique_visitors !== 'undefined') {
            totalMetricMeta.textContent = `${formatNumber(payload.total_unique_visitors)} total unique visitors recorded`;
        }

        if (updatedAtEl && payload.updated_at_label) {
            updatedAtEl.textContent = payload.updated_at_label;
        }

        renderRows(
            topPagesBody,
            payload.top_pages,
            (page) => `
                <tr>
                    <td>${page.label}</td>
                    <td>${formatNumber(page.views)}</td>
                    <td>${formatNumber(page.unique_visitors)}</td>
                </tr>
            `,
            'No analytics data yet. Visits will appear here once people start browsing the site.',
            3,
        );

        renderRows(
            recentActivityBody,
            payload.recent_activity,
            (activity) => `
                <tr>
                    <td>${activity.label}</td>
                    <td>${activity.viewed_at_label}</td>
                </tr>
            `,
            'No recent visitor activity yet.',
            2,
        );
    };

    const fetchAnalytics = async () => {
        if (!analyticsEndpoint) {
            return;
        }

        try {
            const response = await window.fetch(analyticsEndpoint, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            syncAnalytics(payload);
        } catch (_error) {
            // Keep the last rendered analytics state if polling fails temporarily.
        }
    };

    fetchAnalytics();
    analyticsRefreshTimer = window.setInterval(fetchAnalytics, 30000);
    window.addEventListener('beforeunload', () => window.clearInterval(analyticsRefreshTimer), { once: true });
}
