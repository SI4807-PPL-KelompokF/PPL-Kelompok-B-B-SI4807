<?php

namespace Tests\Browser;

use App\Models\MesinLab;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Spk31SopEditorDuskTest extends DuskTestCase
{
    public function testLaboranCanEditAndSaveSop(): void
    {
        $laboran = User::updateOrCreate(
            ['email' => 'laboran.spk31.sop.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Laboran SPK31 SOP',
                'nama_lengkap' => 'Laboran SPK31 SOP',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $mesin = MesinLab::create([
            'nama_mesin' => 'AAA Dusk SPK31 SOP',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Laboratorium Dusk SPK31',
            'status_mesin' => MesinLab::STATUS_AKTIF,
            'kuota_harian' => 5,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => '<p>SOP awal untuk pengujian.</p>',
        ]);

        $isiSopBaru = 'SOP baru SPK31 berhasil disimpan.';

        try {
            $this->browse(function (Browser $browser) use ($laboran, $mesin, $isiSopBaru) {
                $browser->loginAs($laboran)
                    ->visit(route('laboran.sop.edit', $mesin))
                    ->waitForText('SOP Penyiapan Sampel', 15)
                    ->waitFor('.ql-editor', 15)
                    ->assertSee($mesin->nama_mesin)
                    ->assertPresent('@btn-simpan-sop');

                // Simulasi pengguna mengubah isi editor Quill.
                $browser->click('.ql-editor')
                    ->keys('.ql-editor', ['{CONTROL}', 'a'])
                    ->type('.ql-editor', $isiSopBaru)
                    ->assertSeeIn('.ql-editor', $isiSopBaru);

                // Simpan SOP melalui tombol pada halaman.
                $browser->click('@btn-simpan-sop')
                    ->waitForText('berhasil disimpan', 15)
                    ->assertPathIs('/laboran/sop');
            });

            // Pastikan perubahan benar-benar tersimpan di database.
            $this->assertStringContainsString(
                $isiSopBaru,
                $mesin->fresh()->sop_penyiapan
            );
        } finally {
            $mesin->delete();
        }
    }
}
