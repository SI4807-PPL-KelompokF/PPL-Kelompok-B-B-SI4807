<?php

namespace Tests\Browser;

use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi04Pbi05Pbi06KatalogLabDuskTest extends DuskTestCase
{
    private const PREFIX = 'AAA Dusk SPK31';
    private const NAMA_MESIN = 'AAA Dusk SPK31 Mesin';

    private function adminDusk(): User
    {
        return User::updateOrCreate(
            ['email' => 'admin.pbi31.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Admin Katalog Dusk',
                'nama_lengkap' => 'Admin Katalog Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_ADMIN,
            ]
        );
    }

    private function bersihkan(): void
    {
        $mesinList = MesinLab::where(
            'nama_mesin',
            'like',
            self::PREFIX . '%'
        )->get();

        foreach ($mesinList as $mesin) {
            TiketPengujian::where('mesin_lab_id', $mesin->id)->delete();
            $mesin->delete();
        }
    }

    public function testAdminCanCreateToggleEditAndDeleteMesin(): void
    {
        $admin = $this->adminDusk();
        $this->bersihkan();

        try {
            $this->browse(function (Browser $browser) use ($admin) {
                $browser->loginAs($admin)
                    ->visit('/admin/dashboard')
                    ->waitFor('@nav-admin-mesin')
                    ->click('@nav-admin-mesin')
                    ->waitFor('@table-mesin')
                    ->assertPresent('@btn-tambah-mesin');

                // Tambah mesin
                $browser->click('@btn-tambah-mesin')
                    ->waitFor('@input-nama-mesin')
                    ->type('@input-nama-mesin', self::NAMA_MESIN)
                    ->type('@input-kategori-layanan', 'Material & Kimia Terapan')
                    ->type('@input-laboratorium', 'Lab Dusk SPK31')
                    ->type('@input-kuota-harian', '4')
                    ->type('@input-estimasi-sla', '3')
                    ->select('@select-status-mesin', MesinLab::STATUS_AKTIF)
                    ->click('@btn-submit-mesin')
                    ->waitFor('@mesin-status-alert')
                    ->assertPathIs('/admin/mesin');

                $mesin = MesinLab::where('nama_mesin', self::NAMA_MESIN)
                    ->firstOrFail();

                $this->assertSame(4, (int) $mesin->kuota_harian);
                $this->assertSame(3, (int) $mesin->estimasi_sla_hari);
                $this->assertTrue($mesin->isAktif());

                $browser->waitFor('@row-mesin-' . $mesin->id);

                // Aktif menjadi Maintenance
                $browser->click('@btn-toggle-mesin-' . $mesin->id);

                $browser->waitUsing(10, 250, function () use ($mesin) {
                    return $mesin->fresh()->status_mesin
                        === MesinLab::STATUS_MAINTENANCE;
                }, 'Status mesin tidak berubah menjadi Maintenance.');

                // Maintenance menjadi Aktif
                $browser->click('@btn-toggle-mesin-' . $mesin->id);

                $browser->waitUsing(10, 250, function () use ($mesin) {
                    return $mesin->fresh()->status_mesin
                        === MesinLab::STATUS_AKTIF;
                }, 'Status mesin tidak kembali menjadi Aktif.');

                // Edit mesin
                $browser->click('@btn-edit-mesin-' . $mesin->id)
                    ->waitFor('@input-nama-mesin')
                    ->assertInputValue('@input-kuota-harian', '4')
                    ->assertInputValue('@input-estimasi-sla', '3')
                    ->clear('@input-nama-mesin')
                    ->type('@input-nama-mesin', self::NAMA_MESIN . ' Diubah')
                    ->clear('@input-kuota-harian')
                    ->type('@input-kuota-harian', '7')
                    ->click('@btn-submit-mesin');

                $browser->waitUsing(10, 250, function () use ($mesin) {
                    return (int) $mesin->fresh()->kuota_harian === 7;
                }, 'Perubahan kuota harian tidak tersimpan.');

                $this->assertSame(
                    self::NAMA_MESIN . ' Diubah',
                    $mesin->fresh()->nama_mesin
                );

                // Hapus mesin
                $browser->click('@btn-hapus-mesin-' . $mesin->id)
                    ->acceptDialog();

                $browser->waitUsing(10, 250, function () use ($mesin) {
                    return !MesinLab::whereKey($mesin->id)->exists();
                }, 'Mesin tidak terhapus dari katalog.');
            });
        } finally {
            $this->bersihkan();
        }
    }

    public function testKuotaDanSlaTidakValidDitolakServer(): void
    {
        $admin = $this->adminDusk();
        $this->bersihkan();

        try {
            $this->browse(function (Browser $browser) use ($admin) {
                $browser->loginAs($admin)
                    ->visit('/admin/mesin/create')
                    ->waitFor('@input-nama-mesin')
                    ->assertAttribute('@input-kuota-harian', 'min', '1')
                    ->assertAttribute('@input-kuota-harian', 'max', '500')
                    ->assertAttribute('@input-estimasi-sla', 'min', '1')
                    ->assertAttribute('@input-estimasi-sla', 'max', '60');

                // Kuota 0 harus ditolak.
                $browser->script(
                    "document.querySelector('[dusk=\"btn-submit-mesin\"]').form.setAttribute('novalidate', 'novalidate');"
                );

                $browser->type('@input-nama-mesin', self::NAMA_MESIN)
                    ->type('@input-kategori-layanan', 'Material & Kimia Terapan')
                    ->type('@input-laboratorium', 'Lab Dusk SPK31')
                    ->type('@input-kuota-harian', '0')
                    ->type('@input-estimasi-sla', '3')
                    ->click('@btn-submit-mesin')
                    ->waitForText('Kuota harian minimal 1 slot.')
                    ->assertPathIs('/admin/mesin/create');

                // SLA kosong harus ditolak.
                // Pasang ulang novalidate setelah halaman dimuat ulang.
                $browser->script(
                    "document.querySelector('[dusk=\"btn-submit-mesin\"]').form.setAttribute('novalidate', 'novalidate');"
                );

                $browser->clear('@input-kuota-harian')
                    ->type('@input-kuota-harian', '4')
                    ->clear('@input-estimasi-sla')
                    ->assertInputValue('@input-estimasi-sla', '')
                    ->click('@btn-submit-mesin')
                    ->waitForText('Estimasi SLA pengerjaan wajib diisi.')
                    ->assertPathIs('/admin/mesin/create');

                // Kuota 501 harus ditolak.
                // Pasang ulang novalidate setelah halaman dimuat ulang.
                $browser->script(
                    "document.querySelector('[dusk=\"btn-submit-mesin\"]').form.setAttribute('novalidate', 'novalidate');"
                );

                $browser->clear('@input-kuota-harian')
                    ->type('@input-kuota-harian', '501')
                    ->clear('@input-estimasi-sla')
                    ->type('@input-estimasi-sla', '3')
                    ->click('@btn-submit-mesin')
                    ->waitFor('@input-nama-mesin')
                    ->assertPathIs('/admin/mesin/create');
            });

            $this->assertFalse(
                MesinLab::where('nama_mesin', self::NAMA_MESIN)->exists(),
                'Mesin dengan kuota atau SLA tidak valid tidak boleh tersimpan.'
            );
        } finally {
            $this->bersihkan();
        }
    }
}
