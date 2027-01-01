<?php

declare(strict_types=1);

return [
    'button_help' => 'If the button does not work, open this address in your browser:',
    'new_password' => [
        'subject' => 'Set a new password',
        'text' => 'You asked for a new password. With this button you can set it. The link works for :minutes minutes.',
        'button' => 'Set a new password',
        'note' => 'If you did not ask for this, do nothing. Your password does not change.',
    ],
    'email_check' => [
        'subject' => 'Confirm your email address',
        'text' => 'Confirm that this email address is yours. The link works for :minutes minutes.',
        'button' => 'Confirm the email address',
        'note' => 'If you did not make an account, do nothing.',
    ],
    'invitation' => [
        'subject' => 'Invitation to the team of the studio',
        'text' => 'The studio invites you to work in its application. With this button you set your own password. The link works for :days days.',
        'button' => 'Accept the invitation',
        'note' => 'If you do not know this studio, ignore this email.',
    ],
    'member_invitation' => [
        'subject' => 'Your account at our studio',
        'text' => 'The studio made an account for you. With this button you set your password. Then you can see the schedule and book sessions. The link works for :days days.',
        'button' => 'Set a password',
        'note' => 'If you do not know this studio, ignore this email.',
    ],
    'invoice' => [
        'subject' => 'Invoice :number',
        'text' => 'This is the invoice :number of the studio, with a total of :total. The price includes tax.',
        'button' => 'Open the invoice',
        'note' => 'You can print the invoice from this page.',
    ],
    'payment_received' => [
        'subject' => 'Payment received for the invoice :number',
        'text' => 'The studio received your payment of :total. Your credits are active.',
        'button' => 'See the payment',
        'note' => 'If you did not buy anything, contact the studio.',
    ],
    'booked' => [
        'subject' => 'Booked: :class, :day',
        'text' => 'You have spot :spot in :class on :day at :time, at :location. :cancel',
        'button' => 'See my booking',
        'note' => 'If you did not ask for this booking, contact the studio.',
    ],
    'cancelled_in_time' => [
        'subject' => 'Booking cancelled: :class, :day',
        'text' => 'Your booking of spot :spot in :class on :day at :time, at :location, is cancelled. The cancel was in time, so your credit returned.',
        'button' => 'See my bookings',
        'note' => 'If you did not ask for this cancel, contact the studio.',
    ],
    'cancelled_late' => [
        'subject' => 'Booking cancelled: :class, :day',
        'text' => 'Your booking of spot :spot in :class on :day at :time, at :location, is cancelled. The cancel was after the time limit, so your credit is lost.',
        'button' => 'See my bookings',
        'note' => 'If you did not ask for this cancel, contact the studio.',
    ],
    'reminder' => [
        'subject' => 'Reminder: :class, :day, :time',
        'text' => 'Do not forget your session: :class on :day at :time, at :location. Your spot is :spot. :cancel',
        'button' => 'See my booking',
        'note' => 'If you cannot come, cancel the booking. Your spot is then free for a different member.',
    ],
];
