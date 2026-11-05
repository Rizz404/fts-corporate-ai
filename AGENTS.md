# Aturan untuk agen AI di proyek ini

- Baca `docs/README.md` (kebijakan pengujian) dan `docs/OPERATIONS.md` sebelum mengubah apa pun.
- Jangan menjalankan tes, lint check, audit dependency, CI, atau QA browser kecuali diminta secara eksplisit. Build (`npm run build`), migrasi, seed, dan Pint untuk file PHP yang diubah boleh dijalankan sesuai kebutuhan.
- CI (`.github/workflows/ci.yml`) hanya `workflow_dispatch`; jangan mengembalikannya ke `push`/`pull_request` dan jangan memasukkan tes ke deploy script.
- Commit hanya bila diminta: satu baris Conventional Commits (`type(scope): deskripsi`), tanpa body. Jangan push tanpa izin.
- Rahasia (password, API key, `APP_KEY`, token) tidak boleh masuk repo, log, atau output. `.env` tidak di-commit.
- Jangan mengubah kode dari server produksi; perbaikan lewat repo lalu deploy.
- Pola proxy: `TRUSTED_PROXIES` dibaca di `config/corporate.php` dan diterapkan di `AppServiceProvider::boot()`; jangan memakai `config()` di `bootstrap/app.php`.
