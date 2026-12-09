// تفاعلات الواجهة بدون مكتبات: القوائم، والرأس عند التمرير، والظهور التدريجي،
// والعدّادات، وأشرطة التقدم، ومحادثة العرض في الصفحة الرئيسية.
// كل حركة تحترم تفضيل «تقليل الحركة» في نظام المستخدم.

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- القوائم المنسدلة <details data-menu> ---------- */

const closeMenus = (except = null) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (menu !== except) {
            menu.removeAttribute('open');
        }
    });
};

document.addEventListener('click', (event) => {
    closeMenus(event.target.closest('details[data-menu]'));

    // إغلاق قائمة الجوال بعد اختيار رابط داخل الصفحة
    if (event.target.closest('[data-menu-panel] a')) {
        closeMenus();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const open = document.querySelector('details[data-menu][open]');
        closeMenus();
        open?.querySelector('summary')?.focus();
    }
});

/* ---------- الرأس: حالة التمرير وشريط التقدم ---------- */

const header = document.querySelector('[data-header]');
const progress = document.querySelector('[data-scroll-progress]');

const onScroll = () => {
    const y = window.scrollY;

    if (header) {
        header.toggleAttribute('data-scrolled', y > 8);
    }

    if (progress) {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.transform = `scaleX(${max > 0 ? Math.min(y / max, 1) : 0})`;
    }
};

if (header || progress) {
    let ticking = false;
    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(() => {
                    onScroll();
                    ticking = false;
                });
            }
        },
        { passive: true },
    );
    onScroll();
}

/* ---------- تمييز رابط القسم الظاهر في القائمة ---------- */

const spyLinks = [...document.querySelectorAll('[data-spy]')];

if (spyLinks.length && 'IntersectionObserver' in window) {
    const spy = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    spyLinks.forEach((link) => {
                        link.toggleAttribute('data-active', link.dataset.spy === entry.target.id);
                    });
                }
            });
        },
        { rootMargin: '-45% 0px -50% 0px' },
    );

    new Set(spyLinks.map((link) => link.dataset.spy)).forEach((id) => {
        const section = document.getElementById(id);
        if (section) {
            spy.observe(section);
        }
    });
}

/* ---------- العدّادات ---------- */

const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

const runCounter = (el) => {
    const target = Number(el.dataset.count);
    if (reduceMotion || !Number.isFinite(target) || target === 0) {
        el.textContent = String(target);
        return;
    }

    const duration = 1100;
    const start = performance.now();

    const tick = (now) => {
        const t = Math.min((now - start) / duration, 1);
        el.textContent = String(Math.round(target * easeOutCubic(t)));
        if (t < 1) {
            requestAnimationFrame(tick);
        }
    };

    requestAnimationFrame(tick);
};

/* ---------- الظهور عند التمرير، وملء أشرطة التقدم، وتشغيل العدّادات ---------- */

const counters = [...document.querySelectorAll('[data-count]')];
const fills = [...document.querySelectorAll('.progress-fill, .progress-ring')];
const reveals = [...document.querySelectorAll('[data-reveal]')];

const activate = (el) => {
    if (el.matches('[data-reveal]')) {
        el.classList.add('is-visible');
    }
    if (el.matches('.progress-fill, .progress-ring')) {
        el.classList.add('is-filled');
    }
    if (el.matches('[data-count]')) {
        runCounter(el);
    }
};

if ('IntersectionObserver' in window) {
    counters.forEach((el) => {
        if (!reduceMotion) {
            el.textContent = '0';
        }
    });

    // كل عنصر مراقَب يفعّل العناصر المرتبطة به
    const targets = new Map();
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    targets.get(entry.target)?.forEach(activate);
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.1 },
    );

    const watch = (el, target = el) => {
        targets.set(target, [...(targets.get(target) ?? []), el]);
        observer.observe(target);
    };

    [...reveals, ...counters].forEach((el) => watch(el));
    // شريط التقدم يبدأ بعرض صفر، والمتصفح لا يعدّ العنصر الصفري ظاهراً دائماً، فنراقب مساره
    fills.forEach((el) => watch(el, el.parentElement ?? el));
} else {
    [...reveals, ...fills, ...counters].forEach(activate);
}

/* ---------- محادثة العرض في البطل ---------- */

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const initChatDemo = (root) => {
    const data = JSON.parse(root.querySelector('script[type="application/json"]')?.textContent ?? '[]');
    if (!data.length) {
        return;
    }

    const prompt = root.querySelector('[data-chat-prompt]');
    const caret = root.querySelector('[data-chat-caret]');
    const userBubble = root.querySelector('[data-chat-user]');
    const userText = root.querySelector('[data-chat-user-text]');
    const typing = root.querySelector('[data-chat-typing]');
    const reply = root.querySelector('[data-chat-reply]');
    const replyIntro = root.querySelector('[data-chat-reply-intro]');
    const replyList = root.querySelector('[data-chat-reply-list]');
    const done = root.querySelector('[data-chat-done]');
    const task = root.querySelector('[data-chat-task]');

    // يعرض آخر ما كُتب إن طال السطر، كما في مربعات الكتابة الحقيقية
    const fitPrompt = (text) => {
        prompt.textContent = text;
        let cut = 0;
        while (prompt.scrollWidth > prompt.clientWidth) {
            cut = text.indexOf(' ', cut + 1);
            if (cut === -1) {
                break;
            }
            prompt.textContent = '…' + text.slice(cut + 1);
        }
    };

    const show = (el) => el?.removeAttribute('hidden');
    const hide = (el) => el?.setAttribute('hidden', '');

    const renderStatic = (item) => {
        task.textContent = item.task;
        prompt.textContent = '';
        userText.textContent = item.prompt;
        replyIntro.textContent = item.intro;
        replyList.replaceChildren(
            ...item.points.map((point) => {
                const li = document.createElement('li');
                li.textContent = point;
                return li;
            }),
        );
        show(userBubble);
        hide(typing);
        show(reply);
        show(done);
        hide(caret);
    };

    if (reduceMotion) {
        renderStatic(data[0]);
        return;
    }

    let visible = true;
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
    }).observe(root);

    const waitVisible = async () => {
        while (!visible || document.hidden) {
            await sleep(400);
        }
    };

    const play = async (item) => {
        task.textContent = item.task;
        hide(userBubble);
        hide(reply);
        hide(done);
        hide(typing);
        replyList.replaceChildren();
        prompt.textContent = '';
        show(caret);

        await sleep(500);
        for (let i = 1; i <= item.prompt.length; i++) {
            await waitVisible();
            fitPrompt(item.prompt.slice(0, i));
            await sleep(item.prompt[i - 1] === ' ' ? 45 : 28);
        }
        await sleep(450);

        // «إرسال» الرسالة
        userText.textContent = item.prompt;
        prompt.textContent = '';
        show(userBubble);
        show(typing);
        await sleep(1100);
        hide(typing);

        replyIntro.textContent = item.intro;
        show(reply);
        for (const point of item.points) {
            await waitVisible();
            await sleep(420);
            const li = document.createElement('li');
            li.textContent = point;
            li.className = 'animate-enter';
            replyList.append(li);
        }

        await sleep(500);
        show(done);
        await sleep(3800);
    };

    (async () => {
        for (let i = 0; ; i = (i + 1) % data.length) {
            await waitVisible();
            await play(data[i]);
        }
    })();
};

document.querySelectorAll('[data-chat]').forEach(initChatDemo);
