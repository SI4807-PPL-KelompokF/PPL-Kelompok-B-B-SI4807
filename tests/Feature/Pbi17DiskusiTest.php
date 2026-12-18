<?php

namespace Tests\Feature;

use App\Models\DiskusiTiket;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class Pbi17DiskusiTest extends TestCase
{
    use RefreshDatabase;

    private function createLaboran(string $email = 'laboran@telkomuniversity.ac.id', string $name = 'Raka Pratama, S.T.'): User
    {
        return User::factory()->create([
            'name' => $name,
            'nama_lengkap' => $name,
            'email' => $email,
            'role' => User::ROLE_LABORAN,
        ]);
    }

    private function createPemohon(string $email = 'pemohon1@student.telkomuniversity.ac.id', string $name = 'Mahasiswa Pemohon'): User
    {
        return User::factory()->create([
            'name' => $name,
            'nama_lengkap' => $name,
            'email' => $email,
            'role' => User::ROLE_PEMOHON,
        ]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Telyuji',
            'nama_lengkap' => 'Admin Telyuji',
            'email' => 'admin@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createTiket(User $pemohon, string $nomorTiket = 'TLY-PBI17-001'): TiketPengujian
    {
        return TiketPengujian::create([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->name,
            'nim_nip' => '1301220001',
            'fakultas' => 'Fakultas Informatika (FIF)',
            'nama_sampel' => 'Sampel Polimer PBI-17',
            'instrumen' => 'Spektrofotometer UV-Vis Terintegrasi',
            'laboratorium' => 'Lab Kimia Terpadu Telkom University',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => '2026-11-28',
            'submitted_at' => now(),
        ]);
    }

    public function test_pemohon_can_view_own_ticket_detail_with_diskusi_section()
    {
        $this->withoutExceptionHandling();
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        ([
    'connection' => DB::connection()->getName(),
    'ticket_number' => $tiket->nomor_tiket,
    'ticket_exists' => DB::table('tiket_pengujian')
        ->where('nomor_tiket', $tiket->nomor_tiket)
        ->exists(),
    'ticket_data' => $tiket->fresh()?->toArray(),
]);

        $response = $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket, false));

        $response->assertStatus(200)
            ->assertSee('Diskusi & Catatan Tiket')
            ->assertSee('Ruang komunikasi antara Pemohon dan Laboran')
            ->assertSee('Kirim Catatan')
            ->assertSee($tiket->nomor_tiket)
            ->assertDontSee('<style>', false);
    }

    public function test_pemohon_can_send_valid_message()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $response = $this->actingAs($pemohon)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Halo, sampel sudah saya serahkan ke lab.',
            ]);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHas('diskusi_status', 'Pesan berhasil dikirim.');
    }

    public function test_message_stored_with_correct_identity_and_timestamp()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $this->actingAs($pemohon)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Pesan percobaan identitas.',
            ]);

        $pesan = DiskusiTiket::where('tiket_pengujian_id', $tiket->id)->first();

        $this->assertNotNull($pesan);
        $this->assertEquals($pemohon->id, $pesan->user_id);
        $this->assertNotNull($pesan->waktu_kirim);
        $this->assertNotNull($pesan->created_at);
        $this->assertEquals('Pesan percobaan identitas.', $pesan->pesan);

        $response = $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket));

        $response->assertStatus(200)
            ->assertSee($pemohon->displayName())
            ->assertSee('Pemohon')
            ->assertSee($pesan->waktu_kirim->translatedFormat('d M Y, H:i'))
            ->assertSee('WIB');
    }

    public function test_laboran_can_view_ticket_detail_and_reply_to_discussion()
    {
        $pemohon = $this->createPemohon();
        $laboran = $this->createLaboran();
        $tiket = $this->createTiket($pemohon);

        $this->actingAs($pemohon)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Kapan hasil pengujian selesai?',
            ]);

        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertStatus(200)
            ->assertSee('Diskusi & Catatan Tiket')
            ->assertSee('Kapan hasil pengujian selesai?')
            ->assertSee($pemohon->displayName());

        $response = $this->actingAs($laboran)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Estimasi selesai dalam 2 hari kerja.',
            ]);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHas('diskusi_status');

        $pesanList = DiskusiTiket::where('tiket_pengujian_id', $tiket->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $this->assertCount(2, $pesanList);
        $this->assertEquals($pemohon->id, $pesanList[0]->user_id);
        $this->assertEquals($laboran->id, $pesanList[1]->user_id);
    }

    public function test_pemohon_can_see_laboran_reply_on_ticket_detail()
    {
        $pemohon = $this->createPemohon();
        $laboran = $this->createLaboran();
        $tiket = $this->createTiket($pemohon);

        DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $laboran->id,
            'pesan' => 'Silakan serahkan sampel fisik ke lab.',
            'waktu_kirim' => now(),
        ]);

        $response = $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket));

        $response->assertStatus(200)
            ->assertSee('Silakan serahkan sampel fisik ke lab.')
            ->assertSee($laboran->displayName())
            ->assertSee('Laboran');
    }

    public function test_empty_message_is_rejected()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $response = $this->actingAs($pemohon)
            ->from(route('pengajuan.show', $tiket->nomor_tiket))
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => '',
            ]);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHasErrors(['pesan']);

        $this->assertDatabaseCount('diskusi_tiket', 0);
    }

    public function test_whitespace_only_message_is_rejected()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $response = $this->actingAs($pemohon)
            ->from(route('pengajuan.show', $tiket->nomor_tiket))
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => '     ',
            ]);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHasErrors(['pesan']);

        $this->assertDatabaseCount('diskusi_tiket', 0);
    }

    public function test_pemohon_cannot_send_message_on_other_pemohon_ticket()
    {
        $pemohon1 = $this->createPemohon('pemohon1@student.telkomuniversity.ac.id', 'Pemohon Satu');
        $pemohon2 = $this->createPemohon('pemohon2@student.telkomuniversity.ac.id', 'Pemohon Dua');
        $tiket = $this->createTiket($pemohon1);

        $this->actingAs($pemohon2)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertStatus(403);

        $this->actingAs($pemohon2)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Pesan ilegal dari pemohon lain.',
            ])
            ->assertStatus(403);

        $this->assertDatabaseCount('diskusi_tiket', 0);
    }

    public function test_admin_cannot_send_discussion_message()
    {
        $pemohon = $this->createPemohon();
        $admin = $this->createAdmin();
        $tiket = $this->createTiket($pemohon);

        $response = $this->actingAs($admin)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Pesan dari admin.',
            ]);

        $response->assertStatus(403);

        $this->assertDatabaseCount('diskusi_tiket', 0);
    }

    public function test_messages_displayed_chronologically()
    {
        $pemohon = $this->createPemohon();
        $laboran = $this->createLaboran();
        $tiket = $this->createTiket($pemohon);

        DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $pemohon->id,
            'pesan' => 'Pesan pertama dari pemohon.',
            'waktu_kirim' => now()->subMinutes(10),
        ]);

        DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $laboran->id,
            'pesan' => 'Pesan kedua dari laboran.',
            'waktu_kirim' => now()->subMinutes(5),
        ]);

        DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $pemohon->id,
            'pesan' => 'Pesan ketiga dari pemohon.',
            'waktu_kirim' => now(),
        ]);

        $response = $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket));

        $response->assertStatus(200);

        $content = $response->getContent();
        $posFirst = strpos($content, 'Pesan pertama dari pemohon.');
        $posSecond = strpos($content, 'Pesan kedua dari laboran.');
        $posThird = strpos($content, 'Pesan ketiga dari pemohon.');

        $this->assertNotFalse($posFirst);
        $this->assertNotFalse($posSecond);
        $this->assertNotFalse($posThird);
        $this->assertTrue($posFirst < $posSecond);
        $this->assertTrue($posSecond < $posThird);
    }

    public function test_empty_state_shown_when_no_messages()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $response = $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket));

        $response->assertStatus(200)
            ->assertSee('Belum ada pesan')
            ->assertSee('Mulai komunikasi dengan mengirimkan catatan pertama.');
    }

    public function test_guest_cannot_send_message()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $response = $this->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
            'pesan' => 'Pesan dari guest.',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_model_relationships_work_correctly()
    {
        $pemohon = $this->createPemohon();
        $tiket = $this->createTiket($pemohon);

        $pesan = DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $pemohon->id,
            'pesan' => 'Test relasi model.',
            'waktu_kirim' => now(),
        ]);

        $this->assertEquals($tiket->id, $pesan->tiketPengujian->id);
        $this->assertEquals($pemohon->id, $pesan->user->id);
        $this->assertCount(1, $tiket->diskusiTiket);
        $this->assertEquals('Test relasi model.', $tiket->diskusiTiket->first()->pesan);
        $this->assertCount(1, $pemohon->diskusiTiket);
    }

    public function test_pemohon_message_notifies_laboran_without_self_notification_or_duplicates()
    {
        $pemohon = $this->createPemohon();
        $laboran = $this->createLaboran();
        $tiket = $this->createTiket($pemohon);

        $this->actingAs($pemohon)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Mohon info jadwal pengujian sampel saya.',
            ])
            ->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));

        // Laboran menerima tepat 1 notifikasi tipe diskusi_baru
        $laboranNotifs = $laboran->fresh()->notifications;
        $this->assertCount(1, $laboranNotifs);
        $this->assertEquals('diskusi_baru', $laboranNotifs->first()->data['category']);
        $this->assertEquals($tiket->nomor_tiket, $laboranNotifs->first()->data['meta']['nomor_tiket']);

        // Pemohon (pengirim) tidak menerima notifikasi atas pesannya sendiri
        $this->assertCount(0, $pemohon->fresh()->notifications);

        // Total tercatat di tabel notifications hanya 1
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_laboran_reply_notifies_pemohon_without_self_notification_or_duplicates()
    {
        $pemohon = $this->createPemohon();
        $laboran = $this->createLaboran();
        $tiket = $this->createTiket($pemohon);

        $this->actingAs($laboran)
            ->post(route('pengajuan.diskusi.store', $tiket->nomor_tiket), [
                'pesan' => 'Sampel dijadwalkan uji besok pukul 09.00 WIB.',
            ])
            ->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));

        // Pemohon pemilik tiket menerima tepat 1 notifikasi tipe diskusi_baru
        $pemohonNotifs = $pemohon->fresh()->notifications;
        $this->assertCount(1, $pemohonNotifs);
        $this->assertEquals('diskusi_baru', $pemohonNotifs->first()->data['category']);
        $this->assertEquals($tiket->nomor_tiket, $pemohonNotifs->first()->data['meta']['nomor_tiket']);

        // Laboran (pengirim) tidak menerima notifikasi atas balasannya sendiri
        $this->assertCount(0, $laboran->fresh()->notifications);

        // Total tercatat di tabel notifications hanya 1
        $this->assertDatabaseCount('notifications', 1);
    }
}
