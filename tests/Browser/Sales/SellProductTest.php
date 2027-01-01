<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\People\Data\Role;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'invoice_code' => 'KMG'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago', 'invoice_code' => 'DGO', 'tax_rate_percent' => 5])->id;
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne(['name' => 'Rani Wijaya']);
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->sari = User::factory()->unverified()->createOne(['name' => 'Sari Utami', 'email' => 'sari@example.com']);
    ProductFactory::new()->validAt($this->kemang)->createOne();
    ProductFactory::new()->validAt($this->kemang, $this->dago)->createOne([
        'name' => '1 Sesi Privat', 'credit_kind' => CreditKind::Private, 'credits' => 1, 'valid_days' => 30,
        'price_rupiah' => Rupiah::fromInt(750_000),
    ]);
});

test('the front desk sells a package on a phone, and the member prints the invoice', function () {
    $year = now('Asia/Jakarta')->year;
    $this->actingAs($this->rani);

    visit('/schedule')->resize(360, 740)
        ->click('nav.bottom-0 a[href$="/sales"]')
        ->click('Jual paket')
        ->fill('search', 'sari utami')
        ->assertSee('1 member ditemukan')
        ->assertSee('0 grup, 0 privat')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('main a[aria-label="Jual ke Sari Utami"]')
        ->assertSee('Jual ke Sari Utami')
        ->assertSee('Email belum dikonfirmasi')
        ->assertSee('60 hari, hanya Kemang')
        ->assertSee('30 hari, semua lokasi')
        ->assertButtonDisabled('Pilih produk dulu')
        ->click('10 Kelas')
        ->assertSee('Rp2.250.000')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('@sell')
        ->assertSee('10 kredit aktif untuk Sari')
        ->assertSee("Invoice KMG-{$year}-0001 dikirim lewat email.")
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues();
    visit("/members/{$this->sari->id}")->resize(360, 740)
        ->assertSee('Grup, hanya Kemang')
        ->assertSee('10 dari 10 kredit, sampai')
        ->assertSee("KMG-{$year}-0001")
        ->assertSee('Hanya invoice dari lokasi Anda.')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('Jual')
        ->assertSee('Jual ke Sari Utami')
        ->click('header a[aria-label="Kembali"]')
        ->assertPathIs("/members/{$this->sari->id}")
        ->assertNoJavaScriptErrors();
    auth()->logout();

    $this->sari->markEmailAsVerified();
    $this->actingAs($this->sari);
    $page = visit(linkIn(sentEmails()[0]))->resize(360, 740)
        ->assertSee("Invoice KMG-{$year}-0001")
        ->assertSee('Termasuk PBJT 10%')
        ->assertSee('Rp204.545')
        ->assertSee('Lunas')
        ->assertDontSee('Rani Wijaya')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues();
    $page->script('window.print = () => { window.isPrinted = true; }');
    $page->press('Cetak invoice')
        ->assertScript('window.isPrinted', true)
        ->click('header a[aria-label="Kembali"]')
        ->assertPathIs('/invoices')
        ->assertSee("KMG-{$year}-0001")
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();
});

test('an owner selects the location of the sale, and sees its tax before the sale', function () {
    $this->actingAs($this->owner);

    visit("/sales/new/{$this->sari->id}")->resize(1280, 800)
        ->click('1 Sesi Privat')
        ->assertSee('Termasuk PBJT 10%')
        ->assertSee('Rp68.182')
        ->select('location', (string) $this->dago)
        ->assertSee('Termasuk PBJT 5%')
        ->assertSee('Rp35.714')
        ->assertSee('Uang diterima, aktifkan kredit')
        ->click('@sell')
        ->assertSee('Rp750.000 diterima di resepsionis Dago.')
        ->click('Lihat dan cetak invoice')
        ->assertSee('Dicatat Larasati Hadi')
        ->assertNoAccessibilityIssues();

    visit('/history')->resize(1280, 800)
        ->assertSee('1 Sesi Privat, Rp750.000, Dago')
        ->assertSee('Rp750.000, Bayar di resepsionis')
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();
});

test('the front desk adds a member and sells a package on a computer', function () {
    $this->actingAs($this->rani);

    visit('/members/new?name=Dewi+Anggraini')->resize(1280, 800)
        ->assertSee('Anda langsung bisa menjual paket untuk Dewi.')
        ->fill('email', 'dewi@example.com')
        ->fill('phone', '0812 5550 0142')
        // The key Enter does the same as the first button.
        ->keys('phone', 'Enter')
        ->assertSee('Jual ke Dewi Anggraini')
        ->assertSee('Member ditambahkan. Undangan dikirim.')
        ->click('10 Kelas')
        ->click('@sell')
        ->assertSee('10 kredit aktif untuk Dewi')
        ->click('Jual lagi')
        ->assertPathIs('/members')
        ->assertSee('10 grup, 0 privat')
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();

    // The credits come with the result of a new search.
    visit('/members?search=sari')->resize(1280, 800)
        ->assertSee('0 grup, 0 privat')
        ->fill('search', 'dewi')
        ->assertSee('10 grup, 0 privat');
});

test('the page does not sell while the location of the sale changes', function () {
    $this->actingAs($this->owner);

    $page = visit("/sales/new/{$this->sari->id}")->resize(1280, 800)
        ->click('1 Sesi Privat')
        ->assertButtonEnabled('@sell');
    // The answer of the server does not arrive.
    $page->script('window.fetch = () => new Promise(() => {}); XMLHttpRequest.prototype.send = () => {};');
    $page->select('location', (string) $this->dago)
        ->assertButtonDisabled('@sell');
});

test('an owner adds a package, changes it and stops its sale on a phone', function () {
    $this->actingAs($this->owner);

    visit('/products')->resize(360, 740)
        ->click('Tambah produk')
        ->click('Paket')
        ->fill('name', '10 Sesi Privat')
        ->click('Sesi privat')
        ->fill('credits', '10')
        ->fill('valid_days', '120')
        ->fill('price', '6000000')
        ->assertValue('price', 'Rp6.000.000')
        ->assertSee('Rp600.000 per kredit')
        ->click('Dago')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->press('Simpan dan mulai jual')
        ->assertPathIs('/products')
        ->assertSee('10 kredit privat, 120 hari')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        // The short message comes in slowly. Until then, its color has too little contrast.
        ->assertScript('getComputedStyle(document.querySelector("[data-sonner-toast]")).opacity', '1')
        ->assertNoAccessibilityIssues()
        ->click('[aria-label="Ubah 10 Sesi Privat"]')
        ->press('Hentikan penjualan')
        ->assertSee('Hentikan penjualan 10 Sesi Privat?')
        ->click('@confirm-stop')
        ->assertPathIs('/products')
        ->assertSee('Dihentikan')
        ->click('[aria-label="Ubah 10 Sesi Privat"]')
        ->press('Jual lagi')
        ->assertPathIs('/products')
        ->assertDontSee('Dihentikan')
        ->assertNoJavaScriptErrors();
});

test('an owner adds a membership, and the front desk sells it on a phone', function () {
    $this->actingAs($this->owner);
    visit('/products/new')->resize(360, 740)
        ->assertDontSee('Berlaku (hari)')
        ->fill('name', '8 Kelas')
        ->fill('credits', '8')
        ->fill('price', '1600000')
        ->assertSee('Rp200.000 per kredit')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->press('Simpan dan mulai jual')
        ->assertPathIs('/products')
        ->assertSee('8 kredit grup per bulan')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('[aria-label="Ubah 8 Kelas"]')
        ->assertSee('Kredit grup per bulan')
        ->assertDontSee('Jenis produk')
        ->assertNoJavaScriptErrors();
    auth()->logout();

    $this->actingAs($this->rani);
    visit("/sales/new/{$this->sari->id}")->resize(360, 740)
        ->assertSee('Rp1.600.000/bulan')
        ->click('8 Kelas')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('@sell')
        ->assertSee('8 kredit aktif untuk Sari')
        ->assertSee('Membership 8 Kelas')
        ->assertNoAccessibilityIssues()
        ->navigate('/sales')
        ->assertSee('Membership 8 Kelas')
        ->assertNoJavaScriptErrors();
    auth()->logout();

    $this->sari->markEmailAsVerified();
    $this->actingAs($this->sari);
    visit('/schedule')->resize(360, 740)
        ->click('nav.bottom-0 a[href$="/credits"]')
        ->assertSee('Kredit saya')
        ->assertSee('Membership 8 Kelas')
        ->assertSee('dari 8 kredit')
        ->assertSee('Berlaku sampai')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('Invoice saya')
        ->assertPathIs('/invoices')
        ->assertSee('Membership 8 Kelas')
        ->assertNoJavaScriptErrors();
});
