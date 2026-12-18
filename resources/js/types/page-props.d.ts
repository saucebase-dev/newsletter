import '@inertiajs/core';

declare module '@inertiajs/core' {
    interface PageProps {
        newsletter?: { enabled: boolean };
    }
}
