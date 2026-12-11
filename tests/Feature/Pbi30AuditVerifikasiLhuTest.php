<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi30AuditVerifikasiLhuTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => $role,
        ]);
    }

    /**
     * SPK-30: /admin/audit-log mengarah ke halaman audit trail untuk Administrator.
     */
    public function test_audit_log_mengalihkan_admin_ke_halaman_audit_trail(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'admin.auditlog@telkomuniversity.ac.id');

        $this->actingAs($admin)
            ->get('/admin/audit-log')
            ->assertRedirect('/admin/audit-trail');
    }

    /**
     * SPK-30: non-admin tidak boleh mengakses /admin/audit-log.
     */
    public function test_audit_log_ditolak_untuk_non_admin(): void
    {
        $laboran = $this->createUserWithRole(User::ROLE_LABORAN, 'laboran.auditlog@telkomuniversity.ac.id');
        $pemohon = $this->createUserWithRole(User::ROLE_PEMOHON, 'pemohon.auditlog@student.telkomuniversity.ac.id');

        $this->actingAs($laboran)->get('/admin/audit-log')->assertStatus(403);
        $this->actingAs($pemohon)->get('/admin/audit-log')->assertStatus(403);
    }

    /**
     * SPK-30: pengunjung yang belum login diarahkan ke halaman login.
     */
    public function test_audit_log_mewajibkan_login(): void
    {
        $this->get('/admin/audit-log')->assertRedirect(route('login'));
    }
}