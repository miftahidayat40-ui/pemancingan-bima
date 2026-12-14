# Obby Pemancingan Bima (Roblox)

Obby 6 checkpoint bertema **Kolam Pemancingan Bima**. Map dibuat otomatis oleh script saat game berjalan, jadi kamu tidak perlu menyusun blok manual.

## Isi folder

| File | Dipasang di | Jenis |
|---|---|---|
| `BimaObbyServer.lua` | `ServerScriptService` | `Script` |
| `BimaObbyClient.lua` | `StarterPlayer > StarterPlayerScripts` | `LocalScript` |

## Cara memasang di Roblox Studio

1. Buka **Roblox Studio**, lalu buat experience baru (boleh mulai dari *Baseplate*).
2. Di `Explorer`, klik kanan **ServerScriptService** → **Insert Object → Script**.
   - Beri nama `BimaObbyServer`.
   - Hapus isi defaultnya, lalu tempel seluruh isi `BimaObbyServer.lua`.
3. Klik kanan **StarterPlayer → StarterPlayerScripts** → **Insert Object → LocalScript**.
   - Beri nama `BimaObbyClient`.
   - Hapus isi defaultnya, lalu tempel seluruh isi `BimaObbyClient.lua`.
4. (Opsional, agar rekor tersimpan) Buka **Game Settings → Options**, aktifkan **Enable Studio Access to API Services**.
5. Klik **Play**. Obby langsung terbentuk dan HUD muncul di pojok atas.

## Cara bermain

- Berdiri di **Start**, lalu lompat ke checkpoint hijau pertama. Timer mulai saat checkpoint 1 tersentuh.
- Ikuti jalur: jembatan sempit → platform gerak → lompatan → tangga → zigzag → finish.
- **Lantai merah** adalah bahaya. Kalau tersentuh, karakter kembali ke checkpoint terakhir.
- **Finish** hanya dihitung setelah ke-6 checkpoint tercapai.
- Rekor terbaik disimpan per `UserId` memakai DataStore (`BimaObbyBest_v1`) dan tampil di `leaderstats` sebagai `Stage` dan `BestTime`.

## Menu / HUD

HUD menampilkan:

- Judul: `OBBY PEMANCINGAN BIMA`
- `Checkpoint x / 6`
- Waktu berjalan
- Rekor terbaik
- Pesan singkat saat checkpoint, jatuh, atau finish

## Kustomisasi

Semua pengaturan utama ada di bagian atas `BimaObbyServer.lua`:

- `TOTAL_CHECKPOINT` — jumlah checkpoint.
- `DATASTORE_NAME` — nama penyimpanan rekor.
- `WARNINGS` — warna checkpoint, finish, bahaya, jembatan, dan air.
- Blok `/ Bangun map otomatis` — posisi, ukuran, dan rintangan tiap stage.

Kalau menambah checkpoint, lakukan:

1. Naikkan `TOTAL_CHECKPOINT`.
2. Tambah `buatBagian("Checkpoint_N", ...)` lalu `pasangCheckpoint(bagian, N)`.
3. Pastikan nomor checkpoint berurutan dari 1.

## Catatan

- `RemoteEvent` bernama `BimaObbyEvent` dibuat otomatis oleh server, jadi tidak perlu dibuat manual.
- DataStore lebih stabil setelah game dipublish. Di Studio, aktifkan opsi API services seperti langkah 4.
- Script ini memakai `TweenService` untuk platform gerak dan `RenderStepped` untuk timer di client.
- Tidak ada aset eksternal yang wajib diunduh; semua memakai `Part` bawaan Roblox.
