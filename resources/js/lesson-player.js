// يحفظ موضع مشاهدة الدرس أثناء التشغيل، فيكمل الطالب من حيث توقف،
// ويُعلَّم الدرس مكتملاً تلقائياً عند مشاهدة 90٪ منه. يعتمد على واجهة مشغّل Cloudflare Stream.

const iframe = document.querySelector('[data-lesson-player][data-progress-url]');
const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

const showCompleted = () => {
    document.querySelector('[data-complete-form]')?.setAttribute('hidden', '');
    document.querySelector('[data-completed-badge]')?.removeAttribute('hidden');
};

if (iframe && typeof window.Stream === 'function') {
    const player = window.Stream(iframe);
    const url = iframe.dataset.progressUrl;
    let lastSaved = -1;
    let completed = false;

    const save = () => {
        const position = Math.floor(player.currentTime || 0);
        if (position === lastSaved) {
            return;
        }
        lastSaved = position;

        fetch(url, {
            method: 'POST',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ position, duration: Math.floor(player.duration || 0) }),
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (data?.completed && !completed) {
                    completed = true;
                    showCompleted();
                }
            })
            .catch(() => {});
    };

    player.addEventListener('timeupdate', () => {
        if (Math.abs((player.currentTime || 0) - lastSaved) >= 15) {
            save();
        }
    });
    player.addEventListener('pause', save);
    player.addEventListener('ended', save);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            save();
        }
    });
}
