(() => {
    const videoFrames = () => [...document.querySelectorAll('[data-video-frame], .video-wrapper iframe')];
    const progressStoragePrefix = 'creativequad-lesson-progress:';

    const readProgress = (lessonId) => {
        const value = Number.parseInt(window.localStorage.getItem(`${progressStoragePrefix}${lessonId}`) || '0', 10);
        return Number.isFinite(value) ? Math.min(100, Math.max(0, value)) : 0;
    };

    const writeProgress = (lessonId, value) => {
        const percentage = Math.min(100, Math.max(0, Math.round(value)));
        window.localStorage.setItem(`${progressStoragePrefix}${lessonId}`, String(percentage));
        return percentage;
    };

    const setProgressUi = (lesson, value) => {
        const percentage = Math.min(100, Math.max(0, Math.round(value)));
        const fill = lesson.querySelector('[data-lesson-progress-fill]');
        const label = lesson.querySelector('[data-lesson-progress-label]');
        const button = lesson.querySelector('[data-mark-watched]');

        if (fill) fill.style.width = `${percentage}%`;
        if (label) label.textContent = `${percentage}% watched`;
        if (button) {
            button.textContent = percentage >= 100 ? 'Watched ✓' : 'Mark as watched';
            button.classList.toggle('is-complete', percentage >= 100);
        }
    };

    const setupProgressUi = () => {
        if (!document.querySelector('[data-lesson]')) return;

        if (!document.getElementById('cq-lesson-progress-styles')) {
            const style = document.createElement('style');
            style.id = 'cq-lesson-progress-styles';
            style.textContent = `
                .cq-lesson-progress { display:flex; align-items:center; gap:12px; margin:18px 0 8px; }
                .cq-lesson-progress-track { flex:1; height:7px; overflow:hidden; border-radius:999px; background:rgba(255,255,255,.1); }
                .cq-lesson-progress-fill { width:0; height:100%; border-radius:inherit; background:linear-gradient(90deg,#8b5cf6,#ec4899); transition:width .25s ease; }
                .cq-lesson-progress-label { min-width:82px; color:#aeb8c8; font-size:12px; }
                .cq-lesson-progress-button { border:1px solid rgba(168,85,247,.45); border-radius:999px; padding:7px 12px; color:#f4f0ff; background:rgba(139,92,246,.15); font-size:12px; cursor:pointer; }
                .cq-lesson-progress-button.is-complete { border-color:rgba(52,211,153,.5); background:rgba(16,185,129,.16); }
            `;
            document.head.appendChild(style);
        }

        document.querySelectorAll('[data-lesson]').forEach((lesson) => {
            if (lesson.querySelector('[data-lesson-progress]')) return;

            const lessonId = lesson.dataset.lessonId;
            if (!lessonId) return;

            const progress = document.createElement('div');
            progress.className = 'cq-lesson-progress';
            progress.dataset.lessonProgress = '';
            progress.innerHTML = `
                <div class="cq-lesson-progress-track" role="progressbar" aria-label="Lesson watch progress" aria-valuemin="0" aria-valuemax="100">
                    <div class="cq-lesson-progress-fill" data-lesson-progress-fill></div>
                </div>
                <span class="cq-lesson-progress-label" data-lesson-progress-label></span>
                <button type="button" class="cq-lesson-progress-button" data-mark-watched>Mark as watched</button>
            `;

            const panel = lesson.querySelector('.lms-lesson-panel');
            const video = panel?.querySelector('.video-wrapper');
            (video || panel)?.before(progress);
            setProgressUi(lesson, readProgress(lessonId));

            progress.querySelector('[data-mark-watched]')?.addEventListener('click', () => {
                setProgressUi(lesson, writeProgress(lessonId, 100));
            });
        });
    };

    const withPreferredQuality = (rawUrl) => {
        if (!rawUrl) return rawUrl;

        try {
            const url = new URL(rawUrl, window.location.href);

            if (url.hostname.includes('youtube')) {
                url.searchParams.set('vq', 'hd1080');
            } else if (url.hostname.includes('mediadelivery.net')) {
                url.searchParams.set('quality', '1080p');
            }

            return url.toString();
        } catch {
            return rawUrl;
        }
    };

    const unloadFrame = (frame) => {
        const source = frame.getAttribute('src') || '';
        if (source && source !== 'about:blank') {
            frame.dataset.originalSrc = source;
        }

        frame.src = 'about:blank';
        frame.removeAttribute('src');
        frame.closest('.video-wrapper')?.classList.remove('is-playing');
    };

    const restoreLessonFrame = (lesson) => {
        const frame = lesson?.querySelector('iframe');
        if (frame && !frame.getAttribute('src') && frame.dataset.originalSrc) {
            frame.src = frame.dataset.originalSrc;
        }
    };

    const stopOtherVideos = (activeFrame) => {
        videoFrames().forEach((frame) => {
            if (frame === activeFrame) return;

            const source = frame.getAttribute('src') || '';

            if (source.includes('youtube')) {
                frame.contentWindow?.postMessage(JSON.stringify({
                    event: 'command',
                    func: 'stopVideo',
                    args: [],
                }), '*');
            } else {
                unloadFrame(frame);
            }
        });
    };

    const stopLessonsExcept = (activeLesson) => {
        videoFrames().forEach((frame) => {
            if (frame.closest('[data-lesson]') === activeLesson) return;
            unloadFrame(frame);
        });
    };

    document.addEventListener('click', (event) => {
        const lessonTrigger = event.target.closest?.('.lms-lesson-trigger');
        if (lessonTrigger) {
            const activeLesson = lessonTrigger.closest('[data-lesson]');
            stopLessonsExcept(activeLesson);
            restoreLessonFrame(activeLesson);
        }
    }, true);

    document.addEventListener('click', (event) => {
        const playButton = event.target.closest?.('[data-video-play]');
        if (!playButton) return;

        const activeFrame = playButton.closest('.video-wrapper')?.querySelector('[data-video-frame]');
        stopOtherVideos(activeFrame);

        if (playButton.dataset.embedSrc) {
            playButton.dataset.embedSrc = withPreferredQuality(playButton.dataset.embedSrc);
        }
    }, true);

    const bindMediaDeliveryPlayers = () => {
        if (!window.playerjs?.Player) return;

        videoFrames().forEach((frame) => {
            if (!frame.src.includes('mediadelivery.net') || frame.dataset.playerjsBound) return;

            frame.dataset.playerjsBound = 'true';
            const player = new window.playerjs.Player(frame);
            player.on('play', () => {
                stopOtherVideos(frame);
                frame.closest('.video-wrapper')?.classList.add('is-playing');
            });
            player.on('timeupdate', (event) => {
                const current = Number(event?.seconds ?? event?.currentTime ?? event?.position ?? 0);
                const duration = Number(event?.duration ?? 0);
                const lesson = frame.closest('[data-lesson]');

                if (lesson && duration > 0) {
                    setProgressUi(lesson, writeProgress(lesson.dataset.lessonId, (current / duration) * 100));
                }
            });
        });
    };

    setupProgressUi();
    bindMediaDeliveryPlayers();
    new MutationObserver(bindMediaDeliveryPlayers).observe(document.body, { childList: true, subtree: true });
})();
