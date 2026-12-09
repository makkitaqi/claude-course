// رفع فيديو الدرس من لوحة الإدارة إلى Cloudflare Stream مباشرة ببروتوكول tus،
// مع شريط تقدم واستئناف تلقائي عند انقطاع الاتصال. طلب البداية وحده يمر بخادم المنصة.
import { Upload } from 'tus-js-client';

window.streamUpload = ({ state, endpoint, csrf }) => ({
    state,
    status: 'idle', // idle | uploading | done | error
    progress: 0,
    fileName: '',
    error: '',
    upload: null,

    init() {
        window.addEventListener('beforeunload', (event) => {
            if (this.status === 'uploading') {
                event.preventDefault();
            }
        });
    },

    start(event) {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        if (!file.type.startsWith('video/')) {
            this.fail('اختر ملف فيديو.');
            return;
        }

        let videoId = null;

        this.status = 'uploading';
        this.progress = 0;
        this.error = '';
        this.fileName = file.name;

        this.upload = new Upload(file, {
            endpoint,
            // يشترط Cloudflare أجزاءً لا تقل عن 5MB ومن مضاعفات 256KB
            chunkSize: 50 * 1024 * 1024,
            retryDelays: [0, 3000, 5000, 10000, 20000],
            metadata: { filename: file.name, filetype: file.type },
            storeFingerprintForResuming: false,
            // فشل طلب البداية سببه غالباً المفاتيح أو الصلاحية، فيظهر فوراً بلا إعادة محاولة.
            // انقطاع أجزاء الملف أثناء الرفع يُعاد تلقائياً.
            onShouldRetry: (error) => {
                if (error?.originalRequest?.getMethod?.() === 'POST') {
                    return false;
                }
                const status = error?.originalResponse?.getStatus?.() ?? 0;
                return !(status >= 400 && status < 500) || status === 409 || status === 423;
            },
            onBeforeRequest: (request) => {
                if (request.getMethod() === 'POST') {
                    request.setHeader('X-CSRF-TOKEN', csrf);
                    request.setHeader('X-Requested-With', 'XMLHttpRequest');
                }
            },
            onAfterResponse: (request, response) => {
                if (request.getMethod() === 'POST') {
                    videoId = response.getHeader('X-Video-Id');
                }
            },
            onProgress: (sent, total) => {
                this.progress = total ? Math.floor((sent / total) * 100) : 0;
            },
            onSuccess: () => {
                this.state = Number(videoId);
                this.progress = 100;
                this.status = 'done';
            },
            onError: (error) => {
                const body = error?.originalResponse?.getBody?.();
                this.fail(body && body.length < 300 ? body : 'تعذّر رفع الفيديو. تحقق من الاتصال ثم أعد المحاولة.');
            },
        });

        this.upload.start();
    },

    cancel() {
        this.upload?.abort(true);
        this.status = 'idle';
        this.progress = 0;
    },

    fail(message) {
        this.status = 'error';
        this.error = message;
    },
});
