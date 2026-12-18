// Small JSON helper for requests that should not reload the Inertia page
// (autosave, uploads). Laravel reads the CSRF token from the XSRF-TOKEN cookie.

export class HttpError extends Error {
    constructor(
        public status: number,
        public data: { message?: string; errors?: Record<string, string[]> },
    ) {
        super(data.message ?? `Request failed (${status})`);
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function handle<T>(response: Response): Promise<T> {
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new HttpError(response.status, data);
    }

    return data as T;
}

export async function sendJson<T = unknown>(
    method: 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    url: string,
    body?: unknown,
    options: { keepalive?: boolean } = {},
): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        keepalive: options.keepalive,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    return handle<T>(response);
}

export async function sendForm<T = unknown>(url: string, form: FormData): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: form,
    });

    return handle<T>(response);
}

export function firstError(error: unknown): string {
    if (error instanceof HttpError) {
        const first = Object.values(error.data.errors ?? {})[0]?.[0];

        return first ?? error.message;
    }

    return error instanceof Error ? error.message : 'Something went wrong.';
}
