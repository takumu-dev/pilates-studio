<?php

declare(strict_types=1);

return [
    'title' => 'Settings',
    'description' => 'Your profile and your account',
    'save' => 'Save',
    'password_updated' => 'Password updated.',
    'profile_updated' => 'Profile updated.',
    'refusals' => [
        'account_in_use' => 'The studio still needs your account, for example for your bookings or credits. Ask the studio to delete it.',
    ],
    'profile' => [
        'title' => 'Profile',
        'description' => 'Change your name and email address',
        'email_not_confirmed' => 'You did not confirm your email address yet.',
    ],
    'language' => [
        'title' => 'Language',
        'description' => 'The language of the pages and the emails',
    ],
    'delete_account' => [
        'title' => 'Delete account',
        'description' => 'Delete your account and its data',
        'warning' => 'Warning',
        'warning_text' => 'You cannot undo this.',
        'question' => 'Do you want to delete your account?',
        'question_text' => 'This deletes your account and its data permanently. Enter your password to confirm.',
        'cancel' => 'Cancel',
    ],
    'security' => [
        'title' => 'Security',
        'password' => 'Change password',
        'password_description' => 'Use a long password that you do not use on a different site',
        'current_password' => 'Current password',
    ],
    'appearance' => [
        'title' => 'Appearance',
        'description' => 'The colors of the pages on this device',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],
    'two_factor' => [
        'description' => 'A second step when you log in, to protect your account',
        'explanation_off' => 'When this is on, you enter a code from an authenticator app on your phone each time you log in.',
        'explanation_on' => 'This is on. You enter a code from the authenticator app on your phone each time you log in.',
        'enable' => 'Turn on',
        'disable' => 'Turn off',
        'continue_setup' => 'Continue the setup',
        'setup_title' => 'Turn on two-step verification',
        'setup_description' => 'Scan the QR code with your authenticator app, or enter the setup key.',
        'enabled_title' => 'Two-step verification is on',
        'enabled_description' => 'Scan the QR code with your authenticator app, or enter the setup key.',
        'or_key' => 'or enter this key',
        'setup_key' => 'Setup key',
        'copy_key' => 'Copy the setup key',
        'back' => 'Back',
        'confirm' => 'Confirm',
        'qr_code_failed' => 'The QR code did not load.',
        'setup_key_failed' => 'The setup key did not load.',
    ],
    'recovery_codes' => [
        'title' => 'Recovery codes',
        'description' => 'With a recovery code, you can log in without your phone. Keep the codes in a safe place.',
        'show' => 'Show the codes',
        'hide' => 'Hide the codes',
        'renew' => 'Make new codes',
        'explanation' => 'You can use each code one time. When you need more codes, make new codes. The old codes then stop working.',
        'failed' => 'The recovery codes did not load.',
    ],
];
