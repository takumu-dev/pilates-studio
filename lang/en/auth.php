<?php

declare(strict_types=1);

return [
    'name' => 'Full name',
    'email' => 'Email address',
    'password_label' => 'Password',
    'password_again' => 'Repeat the password',
    'password_help' => 'Use :min characters or more.',
    'password_help_strong' => 'Use :min characters or more, with a capital letter, a small letter, a digit and a symbol.',
    'show_password' => 'Show password',
    'hide_password' => 'Hide password',
    'log_in' => [
        'title' => 'Log in',
        'forgot_password' => 'Forgot your password?',
        'remember' => 'Remember me',
        'no_account' => 'No account yet?',
    ],
    'register' => [
        'title' => 'Create account',
        'have_account' => 'Already have an account?',
        'step' => 'Step :step of 2',
        'email_help' => 'We send booking confirmations and invoices to this address.',
        'next' => 'Continue',
    ],
    'forgot_password' => [
        'title' => 'Forgot password',
        'description' => 'Enter your email. We send a link to set a new password.',
        'send' => 'Send link',
        'sent' => 'Check your email',
        'back' => 'Back to log in',
    ],
    'reset_password' => [
        'title' => 'Set a new password',
        'new_password' => 'New password',
        'save' => 'Save password',
    ],
    'confirm_password' => [
        'title' => 'Confirm your password',
        'description' => 'These settings are protected. Enter your password to continue.',
        'confirm' => 'Confirm',
    ],
    'verify_email' => [
        'title' => 'Check your email',
        'description' => 'We sent a link to :email. Open the link to activate your account.',
        'until_then' => 'You can see the schedule now. You can book and buy after you confirm your email address.',
        'see_schedule' => 'See the schedule',
        'sent' => 'We sent a new link to your email address.',
        'send_again' => 'Send the email again',
    ],
    'two_factor' => [
        'title' => 'Two-factor sign-in',
        'code_title' => 'Enter the code',
        'code_description' => 'Open your authenticator app and enter the code with 6 digits.',
        'use_recovery_code' => 'Use a recovery code',
        'recovery_title' => 'Enter a recovery code',
        'recovery_description' => 'Enter one of the recovery codes that you saved.',
        'recovery_code' => 'Recovery code',
        'use_code' => 'Use a code from the app',
        'code' => 'Code with 6 digits',
    ],
];
