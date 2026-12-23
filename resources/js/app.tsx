import { createInertiaApp, ResolvedComponent } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const appPages = import.meta.glob<ResolvedComponent>('./pages/**/*.tsx', {
    import: 'default',
});
const modulePages = import.meta.glob<ResolvedComponent>(
    '../../Modules/*/resources/js/pages/**/*.tsx',
    { import: 'default' },
);

/** "Organization::Departments/Index" lives in that module; other names in ./pages. */
function resolvePage(name: string) {
    const [module, path] = name.split('::');
    const load = path
        ? modulePages[`../../Modules/${module}/resources/js/pages/${path}.tsx`]
        : appPages[`./pages/${name}.tsx`];

    if (!load) {
        throw new Error(`Unknown page: ${name}`);
    }

    return load();
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: 'var(--primary)',
        // color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
