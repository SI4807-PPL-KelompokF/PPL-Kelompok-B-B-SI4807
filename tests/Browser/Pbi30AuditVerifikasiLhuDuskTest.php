<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi30AuditVerifikasiLhuDuskTest extends DuskTestCase
{
    public function testAdminCanSeeAuditTrailFilters(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin.pbi30.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Admin SPK30 Dusk',
                'nama_lengkap' => 'Admin SPK30 Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/audit-trail')
                ->waitForText('Audit Trail Sistem')
                ->waitFor('@audit-search-form')
                ->assertPresent('@search-audit-resi')
                ->assertPresent('@filter-audit-status')
                ->assertPresent('@filter-audit-start-date')
                ->assertPresent('@filter-audit-end-date')
                ->assertPresent('@filter-audit-user')
                ->assertPresent('@filter-audit-action')
                ->assertPresent('@btn-search-audit')
                ->assertPresent('@btn-reset-audit');
        });
    }

    public function testPublicVerificationPageCanBeOpenedWithoutLogin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/verifikasi-lhu/TLY-TIKET-TIDAK-ADA')
                ->assertSee('404');
        });
    }
}