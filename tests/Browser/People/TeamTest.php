<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->manager = User::factory()->withRoles(Role::Manager, $this->kemang)->withTwoFactor()->createOne(['name' => 'Bima Santoso']);
});

/**
 * @return string JavaScript that gives the items of each visible menu
 */
function visibleMenu(): string
{
    return <<<'JS'
        [...document.querySelectorAll('nav[aria-label="Menu"]')].filter((menu) => menu.checkVisibility())
            .map((menu) => [...menu.querySelectorAll('a')].map((item) => item.textContent.trim()).join(', ')).join(' / ')
        JS;
}

test('an owner invites a manager, who sets the password and the two-factor sign-in on a phone', function () {
    $this->actingAs($this->owner);
    visit('/schedule')->resize(360, 740)
        ->click('nav.bottom-0 a[href$="/menu"]')
        ->click('main a[href$="/team"]')
        ->assertAriaAttribute('nav.bottom-0 a[href$="/menu"]', 'current', 'page')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('Tambah orang')
        ->fill('name', 'Nia Kartika')
        ->fill('email', 'nia@example.com')
        ->fill('phone', '0812 5550 0112')
        ->click('Manajer')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->press('Kirim undangan')
        ->assertPathIs('/team')
        ->assertSee('Undangan dikirim.')
        ->assertSee('nia@example.com')
        ->assertNoJavaScriptErrors();
    auth()->logout();

    $page = visit(linkIn(sentEmails()[0]))->resize(360, 740)
        ->assertSee('Selamat datang, Nia')
        ->assertSee('Manajer, Kemang')
        ->assertNoAccessibilityIssues()
        ->fill('password', 'a new password')
        ->fill('password_confirmation', 'a new password')
        ->press('Buat akun')
        ->assertPathIs('/settings/two-factor')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues();
    $key = str_replace(' ', '', $page->text('[data-test=key]'));

    $page->type('#otp', resolve(Google2FA::class)->getCurrentOtp($key))
        ->press('Aktifkan')
        ->assertPathIs('/settings/recovery-codes')
        ->assertScript('document.querySelectorAll("li").length', 8)
        ->assertNoAccessibilityIssues()
        ->click('Sudah saya simpan')
        ->assertPathIs('/schedule')
        ->assertSee('Kemang')
        ->assertNoJavaScriptErrors();
});

test('each role has its own menu on a computer', function (Role $role, string $menu) {
    $this->actingAs(User::factory()->withRoles($role, $this->kemang)->withTwoFactor()->createOne());

    visit('/schedule')->resize(1280, 800)->assertScript(visibleMenu(), $menu);
})->with([
    [Role::Owner, 'Jadwal, Penjualan, Member, Lokasi dan ruang, Tim, Jenis kelas, Pengaturan, Produk, Riwayat'],
    [Role::Manager, 'Jadwal, Penjualan, Member, Ruang, Tim'],
    [Role::FrontDesk, 'Jadwal, Penjualan, Member'],
]);

test('on a phone and a tablet, the staff has the daily work and the page with the other items', function (int $width) {
    $this->actingAs($this->owner);

    visit('/menu')->resize($width, 740)
        ->assertScript(visibleMenu(), 'Jadwal, Penjualan, Member, Menu')
        ->assertScript("document.documentElement.scrollWidth <= {$width}")
        ->assertScript('[...document.querySelectorAll("main li a")].map((item) => item.textContent.trim()).join()', 'Lokasi dan ruang,Tim,Jenis kelas,Pengaturan,Produk,Riwayat,Akun saya')
        ->assertNoAccessibilityIssues();
})->with([360, 820]);

test('a manager cannot choose the role of a manager in the form', function () {
    $this->actingAs($this->manager);

    visit('/team/new')->resize(360, 740)
        ->assertSee('Hanya pemilik yang bisa menambah manajer')
        // Instructor, front desk, manager, and the location. The role of an owner is not in the list.
        ->assertScript('[...document.querySelectorAll("[role=checkbox]")].map((box) => box.disabled).join()', 'false,false,true,false')
        // The only location is selected.
        ->assertScript('[...document.querySelectorAll("[role=checkbox]")].at(-1).ariaChecked', 'true')
        ->assertNoAccessibilityIssues();
});

test('an owner changes a role, removes a person, and sees both changes in the history', function () {
    $rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne(['name' => 'Rani Wijaya']);
    $this->actingAs($this->owner);

    visit("/team/{$rani->id}")->resize(360, 740)
        ->click('Instruktur')
        ->press('Simpan')
        ->assertPathIs('/team')
        ->assertSee('Resepsionis, Instruktur')
        // The short message comes in slowly. Until then, its color has too little contrast.
        ->assertScript('getComputedStyle(document.querySelector("[data-sonner-toast]")).opacity', '1')
        ->assertNoAccessibilityIssues()
        ->click('[aria-label="Ubah Rani Wijaya"]')
        ->press('Keluarkan dari tim')
        ->assertSee('Keluarkan Rani Wijaya dari tim?')
        ->click('@confirm-remove')
        ->assertPathIs('/team')
        ->assertDontSee('Rani Wijaya');

    visit('/history')->resize(360, 740)
        ->assertSee('Resepsionis, Kemang')
        ->assertSee('Resepsionis, Instruktur, Kemang')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();
});

test('a page without the permission says who can open it', function () {
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());

    visit('/team')->resize(360, 740)
        ->assertSee('Halaman ini hanya untuk pemilik dan manajer')
        ->click('Kembali ke jadwal')
        ->assertPathIs('/schedule');
});
