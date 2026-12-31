<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
});

/**
 * @return string JavaScript that gives the name and the type of each field that a person can fill in
 */
function formFields(): string
{
    return <<<'JS'
        [...document.querySelectorAll('main input, main select, main textarea, main [role=checkbox], main [contenteditable]')]
            .filter((field) => field.checkVisibility() && field.ariaHidden !== 'true')
            .map((field) => `${field.name || field.id} ${field.type}`).join(', ')
        JS;
}

test('a visitor signs up on a phone in two steps, and confirms the email address', function () {
    $page = visit('/register')->resize(360, 740)
        ->assertSee('Langkah 1 dari 2')
        // There is no field for health data and no free text about the person.
        ->assertScript(formFields(), 'name text, email email, phone tel, home_location_id select-one, password password')
        ->assertNoAccessibilityIssues()
        ->press('Lanjut')
        // An empty form does not go to step 2.
        ->assertSee('Langkah 1 dari 2')
        ->fill('name', 'Dewi Anggraini')
        ->fill('email', 'dewi@example.com')
        ->fill('phone', '0812 5550 0142')
        ->select('home_location_id', 'Dago')
        ->fill('password', 'short')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->press('Lanjut')
        ->assertSee('Langkah 2 dari 2')
        ->assertSee('Data pribadi Anda')
        // The box is empty at the start, and the button waits for it.
        ->assertScript('document.querySelector("[role=checkbox]").ariaChecked', 'false')
        ->assertButtonDisabled('@register-user-button')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('[role=checkbox]')
        ->press('@register-user-button')
        // A wrong field shows step 1 again, and the other data is still there.
        ->assertSee('Langkah 1 dari 2')
        ->assertSee('Kata sandi minimal 8 karakter.')
        ->assertValue('name', 'Dewi Anggraini')
        ->fill('password', 'a new password')
        ->press('Lanjut')
        ->press('@register-user-button')
        ->assertPathIs('/email/verify')
        ->assertSee('dewi@example.com')
        ->assertDontSee('Langkah 2 dari 2')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('Lihat jadwal')
        ->assertPathIs('/schedule');

    $page->navigate(linkIn(sentEmails()[0]))
        ->assertPathIs('/schedule')
        ->click('nav.sticky a[href$="/settings/profile"]')
        ->assertScript('document.querySelector("[name=home_location_id]").selectedOptions[0].text.trim()', 'Dago')
        ->assertScript(formFields(), 'name text, email email, phone tel, home_location_id select-one')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->select('home_location_id', 'Kemang')
        ->press('@update-profile-button')
        ->assertSee('Profil diperbarui.')
        ->refresh()
        ->assertScript('document.querySelector("[name=home_location_id]").selectedOptions[0].text.trim()', 'Kemang')
        ->assertNoJavaScriptErrors();
});

test('the front desk searches for a member, adds the member, and the member accepts on a phone', function () {
    User::factory()->createOne(['name' => 'Dewi Anggraini', 'email' => 'dewi@example.com', 'home_location_id' => $this->kemang]);
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());

    visit('/schedule')->resize(360, 740)
        ->click('nav.bottom-0 a[href$="/members"]')
        ->assertSee('Dewi Anggraini')
        ->assertNoAccessibilityIssues()
        ->fill('search', 'sari utami')
        ->assertSee('Tidak ada member "sari utami"')
        ->assertDontSee('Dewi Anggraini')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('Tambah Sari Utami')
        ->assertPathIs('/members/new')
        ->assertValue('name', 'Sari Utami')
        ->assertTitle('Tambah member - Pilates Studio')
        ->assertScript(formFields(), 'name text, email email, phone tel, home_location_id select-one, language select-one')
        // The own location is selected.
        ->assertScript('document.querySelector("[name=home_location_id]").selectedOptions[0].text.trim()', 'Kemang')
        ->assertSee('Sari menerima undangan')
        ->assertNoAccessibilityIssues()
        ->fill('email', 'Dewi@example.com')
        ->fill('phone', '0812 5550 0188')
        ->press('Simpan')
        ->assertSee('dewi@example.com adalah email Dewi Anggraini.')
        ->assertButtonDisabled('Simpan')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->fill('email', 'sari@example.com')
        ->assertDontSee('Buka member ini')
        ->press('Simpan')
        ->assertSee('Email belum dikonfirmasi')
        ->assertSee('0812 5550 0188 · Kemang')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertScript('getComputedStyle(document.querySelector("[data-sonner-toast]")).opacity', '1')
        ->assertNoAccessibilityIssues()
        ->press('Kirim ulang undangan')
        ->assertSee('Email dikirim.')
        ->assertNoJavaScriptErrors();
    auth()->logout();

    visit(linkIn(array_last(sentEmails())))->resize(360, 740)
        ->assertSee('Selamat datang, Sari')
        ->assertSee('Langkah 1 dari 2')
        ->assertNoAccessibilityIssues()
        ->fill('password', 'a new password')
        ->fill('password_confirmation', 'a different password')
        ->press('Lanjut ke persetujuan data')
        ->assertScript('document.querySelector("[role=checkbox]").ariaChecked', 'false')
        ->assertButtonDisabled('Buat akun')
        ->assertNoAccessibilityIssues()
        ->click('[role=checkbox]')
        ->press('Buat akun')
        ->assertSee('Langkah 1 dari 2')
        ->fill('password', 'a new password')
        ->fill('password_confirmation', 'a new password')
        ->press('Lanjut ke persetujuan data')
        ->press('Buat akun')
        ->assertPathIs('/schedule')
        ->assertNoJavaScriptErrors();
});

test('a person who left the team becomes a member on a phone', function () {
    $this->actingAs(User::factory()->withRoles([])->withoutConsent()->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertPathIs('/consent')
        ->assertButtonDisabled('Lanjut')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('[role=checkbox]')
        ->select('home_location_id', 'Dago')
        ->press('Lanjut')
        ->assertPathIs('/schedule')
        ->assertNoJavaScriptErrors();
});
