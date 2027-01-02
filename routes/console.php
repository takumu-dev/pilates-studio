<?php

declare(strict_types=1);

use App\Modules\Booking\Actions\SendReminders;
use App\Modules\People\Actions\MakeOwner;
use App\Support\Refusal;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schedule;

// The commands and the schedule of the application go here.

Artisan::command('studio:make-owner {email}', function (MakeOwner $makeOwner, string $email): int {
    /** @var ClosureCommand $this */
    try {
        $makeOwner->handle(strtolower($email));
    } catch (Refusal $refusal) {
        $this->error(Lang::string($refusal->getMessage(), locale: 'en'));

        return ClosureCommand::FAILURE;
    }

    $this->info(Lang::string('people.owner_made', locale: 'en'));

    return ClosureCommand::SUCCESS;
})->purpose('Give the role of the owner to an existing account');

Schedule::call(fn (SendReminders $sendReminders) => $sendReminders->handle())
    ->name('booking:send-reminders')
    ->everyFiveMinutes();
