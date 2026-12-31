import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

/** The pages before the first page of the menu. */
const signInPages = [
    'Welcome',
    'people/AcceptInvitation',
    'people/Consent',
    'people/InvitationExpired',
    'people/Privacy',
    'people/RecoveryCodes',
    'people/TwoFactorSetup',
];

void createInertiaApp({
    // The name comes from the server, because one image can run with different names.
    title: (title, page) => {
        const name = page.props.name as string;

        return title ? `${title} - ${name}` : name;
    },
    layout: (name) => {
        switch (true) {
            case signInPages.includes(name) || name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: 'var(--primary)',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();
