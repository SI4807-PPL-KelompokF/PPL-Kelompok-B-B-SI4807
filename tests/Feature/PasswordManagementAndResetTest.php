<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TelyujiResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PasswordManagementAndResetTest extends TestCase
{
    use RefreshDatabase;

    private function createTelkomUser(string $role, string $email, string $password = 'Lama#2026'): User
    {
        return User::factory()->create([
            'name' => 'Pengguna ' . ucfirst($role),
            'nama_lengkap' => 'Pengguna ' . ucfirst($role) . ' Telyuji',
            'email' => $email,
            'role' => $role,
            'password' => Hash::make($password),
        ]);
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_dan_aksi_ubah_kata_sandi(): void
    {
        $this->get(route('password.change.edit'))
            ->assertRedirect(route('login'));

        $this->put(route('password.change.update'), [
            'current_password' => 'Lama#2026',
            'password' => 'BaruKu@2026',
            'password_confirmation' => 'BaruKu@2026',
        ])->assertRedirect(route('login'));
    }

    public function test_semua_peran_dapat_mengubah_kata_sandi_dengan_verifikasi_sandi_lama(): void
    {
        $cases = [
            ['role' => 'admin', 'email' => 'admin.sandi@telkomuniversity.ac.id', 'home' => route('admin.dashboard')],
            ['role' => 'laboran', 'email' => 'laboran.sandi@telkomuniversity.ac.id', 'home' => route('laboran.pengujian.index')],
            ['role' => 'pemohon', 'email' => 'pemohon.sandi@telkomuniversity.ac.id', 'home' => route('home')],
        ];

        foreach ($cases as $index => $case) {
            $oldPassword = 'Lama#2026';
            $newPassword = 'Baru#2026!' . $index;
            $user = $this->createTelkomUser($case['role'], $case['email'], $oldPassword);

            $this->actingAs($user)
                ->get(route('password.change.edit'))
                ->assertOk()
                ->assertSee('Keamanan Akun')
                ->assertSee('Simpan Kata Sandi Baru')
                ->assertDontSee('<style>', false);

            $response = $this->actingAs($user)
                ->from(route('password.change.edit'))
                ->put(route('password.change.update'), [
                    'current_password' => $oldPassword,
                    'password' => $newPassword,
                    'password_confirmation' => $newPassword,
                ]);

            $response->assertRedirect(route('password.change.edit'));
            $response->assertSessionHas('status', 'Kata sandi Anda berhasil diperbarui.');

            $user->refresh();
            $this->assertTrue(Hash::check($newPassword, $user->password));
            $this->assertFalse(Hash::check($oldPassword, $user->password));

            // Verifikasi login ulang menggunakan kata sandi baru mengarah sesuai peran
            Auth::logout();

            $this->post(route('login'), [
                'email' => $case['email'],
                'password' => $oldPassword,
            ])->assertSessionHasErrors('email');

            $this->post(route('login'), [
                'email' => $case['email'],
                'password' => $newPassword,
            ])->assertRedirect($case['home']);

            Auth::logout();
        }
    }

    public function test_ubah_kata_sandi_menolak_sandi_lama_salah_sandi_lemah_atau_sandi_sama(): void
    {
        $user = $this->createTelkomUser('pemohon', 'validasi.sandi@telkomuniversity.ac.id', 'Lama#2026');

        // 1. Kata sandi saat ini salah
        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->put(route('password.change.update'), [
                'current_password' => 'Salah#2026',
                'password' => 'BaruKuat#2026',
                'password_confirmation' => 'BaruKuat#2026',
            ])
            ->assertRedirect(route('password.change.edit'))
            ->assertSessionHasErrors('current_password');

        // 2. Kata sandi baru terlalu lemah (tanpa huruf besar & simbol)
        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->put(route('password.change.update'), [
                'current_password' => 'Lama#2026',
                'password' => 'sandilemah',
                'password_confirmation' => 'sandilemah',
            ])
            ->assertRedirect(route('password.change.edit'))
            ->assertSessionHasErrors('password');

        // 3. Konfirmasi kata sandi tidak cocok
        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->put(route('password.change.update'), [
                'current_password' => 'Lama#2026',
                'password' => 'BaruKuat#2026',
                'password_confirmation' => 'BedaKuat#2026',
            ])
            ->assertRedirect(route('password.change.edit'))
            ->assertSessionHasErrors('password');

        // 4. Kata sandi baru sama persis dengan kata sandi lama
        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->put(route('password.change.update'), [
                'current_password' => 'Lama#2026',
                'password' => 'Lama#2026',
                'password_confirmation' => 'Lama#2026',
            ])
            ->assertRedirect(route('password.change.edit'))
            ->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue(Hash::check('Lama#2026', $user->password));
    }

    public function test_halaman_profil_dan_navbar_memuat_tautan_ubah_kata_sandi(): void
    {
        $pemohon = $this->createTelkomUser('pemohon', 'nav.pemohon@telkomuniversity.ac.id');

        $this->actingAs($pemohon)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee(route('password.change.edit'), false)
            ->assertSee('Ubah Kata Sandi');
    }

    public function test_lupa_kata_sandi_mengirim_email_indonesia_bermerek_telyuji_tanpa_tag_style(): void
    {
        Notification::fake();

        $user = $this->createTelkomUser('pemohon', 'lupa.sandi@telkomuniversity.ac.id', 'Lama#2026');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Atur Ulang Kata Sandi');

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
            ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'Tautan atur ulang kata sandi telah kami kirimkan ke email Anda.');

        Notification::assertSentTo($user, TelyujiResetPasswordNotification::class, function (TelyujiResetPasswordNotification $notification) use ($user) {
            $mailMessage = $notification->toMail($user);

            $this->assertSame('Atur Ulang Kata Sandi Akun Telyuji', $mailMessage->subject);
            $this->assertSame('emails.reset-password', $mailMessage->view);

            $html = View::make($mailMessage->view, $mailMessage->viewData)->render();

            $this->assertStringContainsString('Telyuji', $html);
            $this->assertStringNotContainsString('LAB TELKOM UNIVERSITY', $html);
            $this->assertStringContainsString('Atur Ulang Kata Sandi Akun', $html);
            $this->assertStringContainsString($user->displayName(), $html);
            $this->assertStringContainsString('/password/reset/' . $notification->token, $html);
            $this->assertStringNotContainsString('<style', $html);

            return true;
        });
    }

    public function test_alur_lengkap_kirim_token_dan_pembaruan_sandi_via_token_untuk_semua_peran(): void
    {
        Mail::fake();

        $roles = [
            ['role' => 'admin', 'email' => 'reset.admin@telkomuniversity.ac.id', 'redirect' => route('admin.dashboard')],
            ['role' => 'laboran', 'email' => 'reset.laboran@telkomuniversity.ac.id', 'redirect' => route('laboran.pengujian.index')],
            ['role' => 'pemohon', 'email' => 'reset.pemohon@telkomuniversity.ac.id', 'redirect' => route('home')],
        ];

        foreach ($roles as $idx => $entry) {
            $user = $this->createTelkomUser($entry['role'], $entry['email'], 'Awal#2026');

            // 1. Minta pengiriman tautan reset
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHas('status', 'Tautan atur ulang kata sandi telah kami kirimkan ke email Anda.');

            $this->assertDatabaseHas('password_resets', ['email' => $user->email]);

            // 2. Buat token valid yang terverifikasi oleh PasswordBroker (token di tabel tersimpan dalam bentuk hash)
            $plainToken = Password::broker()->createToken($user);

            $this->get(route('password.reset', ['token' => $plainToken, 'email' => $user->email]))
                ->assertOk()
                ->assertSee('Perbarui Kata Sandi')
                ->assertDontSee('<style>', false);

            $newPassword = 'ResetKuat#2026!' . $idx;

            $resetResponse = $this->post(route('password.update'), [
                'token' => $plainToken,
                'email' => $user->email,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);

            $resetResponse->assertRedirect($entry['redirect']);

            $user->refresh();
            $this->assertTrue(Hash::check($newPassword, $user->password));
            $this->assertDatabaseMissing('password_resets', ['email' => $user->email]);

            // 3. Token tidak dapat digunakan ulang
            Auth::logout();
            $this->from(route('password.reset', ['token' => $plainToken, 'email' => $user->email]))
                ->post(route('password.update'), [
                    'token' => $plainToken,
                    'email' => $user->email,
                    'password' => 'CobaLagi#2026',
                    'password_confirmation' => 'CobaLagi#2026',
                ])
                ->assertSessionHasErrors('email');
        }
    }

    public function test_kegagalan_koneksi_smtp_ditangani_aman_tanpa_crash_500(): void
    {
        Log::spy();

        $user = $this->createTelkomUser('pemohon', 'smtp.gagal@telkomuniversity.ac.id', 'Awal#2026');

        Mail::extend('failing_smtp', function () {
            return new class extends \Swift_NullTransport {
                public function send(\Swift_Mime_SimpleMessage $message, &$failedRecipients = null)
                {
                    throw new \Swift_TransportException('Connection could not be established with host smtp-relay.brevo.com [Connection timed out #10060]');
                }
            };
        });

        config([
            'mail.default' => 'failing_smtp',
            'mail.mailers.failing_smtp' => [
                'transport' => 'failing_smtp',
                'host' => 'smtp-relay.brevo.com',
                'port' => 587,
            ],
        ]);
        Mail::purge('failing_smtp');

        // Permintaan web tidak boleh 500, harus redirect kembali dengan pesan kesalahan berbahasa Indonesia
        $webResponse = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => $user->email,
            ]);

        $webResponse->assertStatus(302);
        $webResponse->assertRedirect(route('password.request'));
        $webResponse->assertSessionHasErrors('email');

        // Bersihkan record token agar permintaan kedua tidak terkena throttle broker
        DB::table('password_resets')->where('email', $user->email)->delete();

        // Permintaan JSON juga tidak boleh 500 (mengembalikan HTTP 503 terstruktur)
        $jsonResponse = $this->postJson(route('password.email'), [
            'email' => $user->email,
        ]);

        $jsonResponse->assertStatus(503)
            ->assertJsonStructure(['message']);

        Log::shouldHaveReceived('error')->atLeast()->twice();
    }
}
