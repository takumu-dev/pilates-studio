<?php

declare(strict_types=1);

use App\Modules\Booking\Data\BookingState;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// These tests go around the application: the database itself must refuse the wrong data.

test('the database refuses a second active booking of a spot in a session', function (BookingState $first, BookingState $second) {
    $booking = BookingFactory::new()->create(['state' => $first]);

    expect(fn () => DB::transaction(fn () => BookingFactory::new()->create([
        'session_id' => $booking->session_id,
        'spot_id' => $booking->spot_id,
        'state' => $second,
    ])))->toThrow(UniqueConstraintViolationException::class);
})->with([BookingState::Booked, BookingState::Attended, BookingState::NoShow], [BookingState::Booked, BookingState::Attended, BookingState::NoShow]);

test('the database refuses a second active booking of a member in a session', function (BookingState $first, BookingState $second) {
    $booking = BookingFactory::new()->create(['state' => $first]);

    expect(fn () => DB::transaction(fn () => BookingFactory::new()->create([
        'session_id' => $booking->session_id,
        'member_id' => $booking->member_id,
        'state' => $second,
    ])))->toThrow(UniqueConstraintViolationException::class);
})->with([BookingState::Booked, BookingState::Attended, BookingState::NoShow], [BookingState::Booked, BookingState::Attended, BookingState::NoShow]);

test('a cancelled booking keeps nothing: the same member can book the same spot again', function (BookingState $cancelled) {
    $booking = BookingFactory::new()->create(['state' => $cancelled]);

    BookingFactory::new()->create([
        'session_id' => $booking->session_id,
        'spot_id' => $booking->spot_id,
        'member_id' => $booking->member_id,
    ]);
})->with([BookingState::CancelledInTime, BookingState::CancelledLate, BookingState::CancelledByStudio])->throwsNoExceptions();

test('the same spot and the same member can have a booking in a different session', function () {
    $booking = BookingFactory::new()->create();

    BookingFactory::new()->create(['spot_id' => $booking->spot_id, 'member_id' => $booking->member_id]);
})->throwsNoExceptions();
