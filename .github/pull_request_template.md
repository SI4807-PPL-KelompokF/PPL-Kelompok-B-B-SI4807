## Ringkasan Pekerjaan
- **Tiket / Referensi:** `SPK-XX` *(ganti dengan key tiket Jira terkait, contoh: `SPK-11`)*
- **Cabang:** `[cabang-pribadi]` -> `main`
- **Deskripsi:** Jelaskan secara singkat tujuan fitur atau perbaikan pada Pull Request ini.

## Perubahan Utama
- Sebutkan perubahan backend utama (migrasi, model, service, controller, rute).
- Sebutkan perubahan frontend utama (tampilan/partial Blade, dukungan Light & Dark Mode).
- Sebutkan pengujian otomatis yang ditambahkan/diperbarui (PHPUnit Feature & Laravel Dusk).

## Definition of Done (DoD)
- [ ] Seluruh *Acceptance Criteria* pada tiket Jira terkait telah terpenuhi
- [ ] Standar kode Laravel, Tailwind CSS (Light & Dark Mode, **bebas tag `<style>` inline**), serta protokol cabang & commit Telyuji dipatuhi
- [ ] Pengujian lokal `php artisan test` dan `php artisan dusk` lulus 100%, serta CI GitHub Actions (`laravel-tests`) hijau
- [ ] Minimal 1 *peer review* substantif telah diberikan dan seluruh komentar review berstatus *resolved* sebelum PM melakukan *merge* ke `main`
