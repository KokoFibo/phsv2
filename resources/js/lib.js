// Small helpers shared across pages (no framework components involved)

export function xsrf() {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return m ? decodeURIComponent(m[1]) : '';
}

/** JSON request using the session + XSRF cookie. */
export async function api(method, url, data) {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
        },
        body: data === undefined ? undefined : JSON.stringify(data),
    });
    if (!res.ok) {
        let body = null;
        try {
            body = await res.json();
        } catch {}
        throw Object.assign(new Error(body?.message || res.statusText), { status: res.status });
    }
    return res.json();
}

export const toYmd = (d) => {
    if (!d) return null;
    if (typeof d === 'string') return d.slice(0, 10);
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};

export const fromYmd = (s) => {
    if (!s) return null;
    const [y, m, d] = String(s).slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d);
};

export const intlLocale = (l) => (l === 'zh_TW' ? 'zh-TW' : 'id-ID');

export const fmtDate = (s, locale, opts = { day: '2-digit', month: 'short', year: 'numeric' }) =>
    s ? new Intl.DateTimeFormat(intlLocale(locale), opts).format(fromYmd(s)) : '';

export const buildQuery = (obj) => {
    const q = new URLSearchParams();
    Object.entries(obj).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') q.set(k, v);
    });
    return q.toString();
};

// ---- Lunar date (Traditional Chinese) preview, used in the member form ----
import { Solar } from 'lunar-javascript';

const DIGITS = ['〇', '一', '二', '三', '四', '五', '六', '七', '八', '九'];
export function lunarText(ymd) {
    if (!ymd) return '';
    try {
        const [y, m, d] = String(ymd).slice(0, 10).split('-').map(Number);
        const l = Solar.fromYmd(y, m, d).getLunar();
        const year = String(l.getYear()).split('').map((c) => DIGITS[+c]).join('');
        return `西元${year}年歲次${l.getYearInGanZhi()}${l.getMonthInChinese()}月${l.getDayInChinese()}日`;
    } catch {
        return '';
    }
}

// ---- Chunked upload (no need to raise PHP upload limits) ----
const randomId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');

async function postForm(url, fd) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
        body: fd,
    });
    let body = null;
    try {
        body = await res.json();
    } catch {}
    if (!res.ok) {
        const msg = body?.message || Object.values(body?.errors ?? {})[0]?.[0] || res.statusText || `HTTP ${res.status}`;
        throw Object.assign(new Error(msg), { status: res.status });
    }
    return body;
}

/**
 * Uploads `file` in pieces and returns the server token to use for the import request.
 * `limit` is the server's per-request limit in bytes (pieces stay well below it).
 */
export async function uploadChunked(file, kind, limit, onProgress = () => {}) {
    const chunkSize = Math.max(64 * 1024, Math.min(1024 * 1024, Math.floor((limit || Infinity) * 0.7)));
    const id = randomId();
    const total = Math.max(1, Math.ceil(file.size / chunkSize));

    for (let i = 0; i < total; i++) {
        const piece = file.slice(i * chunkSize, (i + 1) * chunkSize);
        for (let attempt = 1; ; attempt++) {
            try {
                const fd = new FormData();
                fd.append('upload_id', id);
                fd.append('index', i);
                fd.append('total', total);
                fd.append('chunk', piece, 'chunk.part');
                await postForm('/import/upload', fd);
                break;
            } catch (e) {
                if (attempt >= 3 || (e.status && e.status < 500 && e.status !== 0)) throw e; // retry only network / 5xx
                await new Promise((r) => setTimeout(r, 400 * attempt));
            }
        }
        onProgress(Math.round(((i + 1) / total) * 100));
    }

    const done = await api('POST', '/import/upload/finish', { upload_id: id, total, name: file.name, kind });
    return done.token;
}

/** wa.me link for an Indonesian-style number (08xx → 628xx). Returns null when there is no usable number. */
export function waLink(hp, text) {
    const n = String(hp ?? '').replace(/\D/g, '');
    if (n.length < 8) return null;
    const num = n.startsWith('0') ? `62${n.slice(1)}` : n;
    return `https://wa.me/${num}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
}
