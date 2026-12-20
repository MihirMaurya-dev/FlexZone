export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export function setCsrfToken(token) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && typeof token === 'string' && token) {
        meta.setAttribute('content', token);
    }
}

export function getAppBase() {
    const meta = document.querySelector('meta[name="app-base"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export async function apiFetch(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = new Headers(options.headers || {});

    if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) && !headers.has('X-CSRF-Token')) {
        const token = getCsrfToken();
        if (token) {
            headers.set('X-CSRF-Token', token);
        }
    }

    let fetchBody = options.body;
    const isBinaryOrForm =
        fetchBody instanceof FormData ||
        fetchBody instanceof Blob ||
        fetchBody instanceof URLSearchParams ||
        fetchBody instanceof ArrayBuffer ||
        ArrayBuffer.isView(fetchBody);

    if (fetchBody !== undefined && fetchBody !== null && !isBinaryOrForm) {
        if (typeof fetchBody !== 'string') {
            fetchBody = JSON.stringify(fetchBody);
        }
        if (!headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }
    }

    const response = await fetch(url, {
        ...options,
        method,
        headers,
        body: fetchBody,
        credentials: 'same-origin',
    });

    let payload = null;
    const contentType = response.headers.get('Content-Type') || '';
    if (contentType.includes('application/json')) {
        payload = await response.json();
    } else {
        const text = await response.text();
        try {
            payload = JSON.parse(text);
        } catch {
            payload = { status: response.ok ? 'success' : 'error', message: text || response.statusText };
        }
    }

    if (response.status === 401 && options.redirectOn401 !== false) {
        const base = getAppBase();
        window.location.href = `${base}pages/join.php`;
        throw new Error('Authentication required');
    }

    if (!response.ok || (payload && payload.status === 'error')) {
        const err = new Error((payload && payload.message) || `Request failed (${response.status})`);
        err.status = response.status;
        err.payload = payload;
        throw err;
    }

    return payload;
}
