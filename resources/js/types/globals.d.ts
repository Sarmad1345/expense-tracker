import type { SharedData } from './index';

// Vite env vars used by the app (vite/client declares ImportMetaEnv globally).
declare global {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

// Type the shared Inertia props (see App\Http\Middleware\HandleInertiaRequests::share)
// so usePage().props and $page.props are typed everywhere.
declare module '@inertiajs/core' {
    // eslint-disable-next-line @typescript-eslint/no-empty-object-type
    interface PageProps extends SharedData {}
}
