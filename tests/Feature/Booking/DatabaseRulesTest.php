<?php

declare(strict_types=1);

use App\Modules\Booking\Data\BookingState;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Illuminate\Database\QueryException;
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

test('the database refuses two bookings with one used credit', function () {
    $booking = BookingFactory::new()->create();

    expect(fn () => DB::transaction(fn () => BookingFactory::new()->create(['credit_entry_id' => $booking->credit_entry_id])))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('the database refuses a booking without a used credit', function () {
    expect(fn () => DB::transaction(fn () => BookingFactory::new()->create(['credit_entry_id' => null])))
        ->toThrow(QueryException::class, 'credit_entry_id');
});

test('the database refuses a cancelled booking without a time, and a time without a cancel', function (BookingState $state, ?string $time) {
    expect(fn () => DB::transaction(fn () => BookingFactory::new()->create(['state' => $state, 'cancelled_at' => $time])))
        ->toThrow(QueryException::class, 'bookings_cancel_has_a_time');
})->with([
    [BookingState::CancelledInTime, null], [BookingState::CancelledLate, null], [BookingState::CancelledByStudio, null],
    [BookingState::Booked, '2027-01-02'], [BookingState::Attended, '2027-01-02'],
]);

test('the database refuses a second row of settings', function () {
    expect(fn () => DB::transaction(fn () => DB::table('booking_settings')->insert(['id' => 2, 'cancel_hours' => 1, 'days_ahead' => 1])))
        ->toThrow(QueryException::class, 'booking_settings_has_one_row');
});

test('the database refuses settings below zero', function (array $settings) {
    expect(fn () => DB::transaction(fn () => DB::table('booking_settings')->update($settings)))
        ->toThrow(QueryException::class, 'booking_settings_are_possible');
})->with([[['cancel_hours' => -1]], [['days_ahead' => -1]]]);
