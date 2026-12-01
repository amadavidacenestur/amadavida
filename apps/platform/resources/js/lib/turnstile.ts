type Turnstile = {
    render: (
        container: HTMLElement,
        options: {
            sitekey: string;
            action: string;
            execution: 'execute';
            retry: 'never';
            'response-field': false;
            callback: (token: string) => void;
            'error-callback': () => void;
            'timeout-callback': () => void;
        },
    ) => string;
    execute: (widgetId: string) => void;
    remove: (widgetId: string) => void;
};

const scriptUrl =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
let loading: Promise<Turnstile> | undefined;

function loadTurnstile(): Promise<Turnstile> {
    const browser = window as Window & { turnstile?: Turnstile };
    if (browser.turnstile) return Promise.resolve(browser.turnstile);

    loading ??= new Promise<Turnstile>((resolve, reject) => {
        const script = document.createElement('script');
        const fail = () => {
            clearTimeout(timeout);
            script.remove();
            reject(new Error('Turnstile could not load'));
        };
        const timeout = window.setTimeout(fail, 10_000);
        script.src = scriptUrl;
        script.async = true;
        script.onerror = fail;
        script.onload = () => {
            if (!browser.turnstile) {
                fail();
                return;
            }

            clearTimeout(timeout);
            resolve(browser.turnstile);
        };
        document.head.append(script);
    }).catch((error: unknown) => {
        loading = undefined;
        throw error;
    });

    return loading;
}

export async function verifyVisitor(
    container: HTMLElement,
    sitekey: string,
    action: string,
): Promise<string> {
    const turnstile = await loadTurnstile();
    if (!container.isConnected)
        throw new Error('Turnstile container was removed');

    let widgetId: string | undefined;
    let timeout: number | undefined;
    try {
        return await new Promise<string>((resolve, reject) => {
            const fail = () =>
                reject(new Error('Turnstile could not verify the visitor'));
            timeout = window.setTimeout(fail, 20_000);
            widgetId = turnstile.render(container, {
                sitekey,
                action,
                execution: 'execute',
                retry: 'never',
                'response-field': false,
                callback: resolve,
                'error-callback': fail,
                'timeout-callback': fail,
            });
            turnstile.execute(widgetId);
        });
    } finally {
        clearTimeout(timeout);
        if (widgetId) turnstile.remove(widgetId);
    }
}
