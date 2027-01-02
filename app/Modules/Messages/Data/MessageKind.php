<?php

declare(strict_types=1);

namespace App\Modules\Messages\Data;

/**
 * The value of each case is the key of its texts: subject, text, button and note.
 */
enum MessageKind: string
{
    case NewPassword = 'messages.new_password';
    case EmailCheck = 'messages.email_check';
    case Invitation = 'messages.invitation';
    case MemberInvitation = 'messages.member_invitation';
    case Invoice = 'messages.invoice';
    case PaymentReceived = 'messages.payment_received';
    case Booked = 'messages.booked';
    case CancelledInTime = 'messages.cancelled_in_time';
    case CancelledLate = 'messages.cancelled_late';
    case Reminder = 'messages.reminder';
}
