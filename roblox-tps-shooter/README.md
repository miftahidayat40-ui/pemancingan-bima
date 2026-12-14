# Roblox TPS Shooter

Game TPS (third-person shooter) sederhana untuk Roblox Studio. Semua damage, ammo, reload, dan scoring divalidasi di **server**, jadi lebih aman dari exploit tembakan infinite.

## Isi folder

```text
roblox-tps-shooter/
├── README.md
├── ReplicatedStorage/
│   └── TPSConfig.lua                 -> ModuleScript
├── ServerScriptService/
│   ├── TPSServer.lua                 -> Script
│   └── EnemyAI.lua                   -> Script
└── StarterPlayer/
    └── StarterPlayerScripts/
        └── TPSClient.lua             -> LocalScript
```

## Cara pasang di Roblox Studio

1. Buka Roblox Studio, buat/rewrite place baru (Baseplate boleh).
2. Di **Explorer**:
   - `ReplicatedStorage` → `Insert Object` → **ModuleScript**, beri nama `TPSConfig`, paste isi `ReplicatedStorage/TPSConfig.lua`.
   - `ServerScriptService` → **Script**, beri nama `TPSServer`, paste isi `ServerScriptService/TPSServer.lua`.
   - `ServerScriptService` → **Script**, beri nama `EnemyAI`, paste isi `ServerScriptService/EnemyAI.lua`.
   - `StarterPlayer > StarterPlayerScripts` → **LocalScript**, beri nama `TPSClient`, paste isi `StarterPlayer/StarterPlayerScripts/TPSClient.lua`.
3. Opsional: buat Folder `EnemySpawns` di `Workspace`, lalu taruh beberapa `Part` di dalamnya sebagai titik muncul musuh. Kalau tidak dibuat, script pakai 8 titik default mengelilingi baseplate.
4. Tekan **Play**.

> RemoteEvent `TPSRemotes` dan ScreenGui HUD dibuat otomatis saat game berjalan, jadi tidak perlu dibuat manual.

## Kontrol

| Input | Fungsi |
| --- | --- |
| `WASD` | Jalan |
| `Mouse` | Arah bidik / rotate karakter |
| `Klik kiri` | Tembak (bisa tahan untuk auto) |
| `Klik kanan` | Aim / ADS + FOV mengecil |
| `R` | Reload |
| `Kills` | Terlihat di leaderboard dan HUD |

## Fitur

- Kamera TPS dengan offset bahu dan smoothing.
- Gun sederhana (model dibuat dari Part, tidak butuh asset).
- Tembak, reload, ammo cadangan, spread, recoil, tracer, muzzle flash.
- Hitmarker (`x` biasa, `*` headshot), HUD HP/ammo/kills.
- Musuh AI: mengejar player terdekat, menyerang dalam jarak tertentu, respawn.
- PvP dan PvE: tembakan ke player lain atau musuh tetap divalidasi server.
- Leaderstats: `Kills`, `Deaths`, `Score`.
- Validasi server: cooldown, ammo, arah tembakan, jarak origin, tipe Vector3, dan raycast dilakukan di server.

## Setting cepat

Ubah angka di `TPSConfig.lua`:

- `Damage`, `HeadshotMultiplier`, `FireDelay`, `ReloadTime` → sensasi senjata.
- `HipFOV`, `AimFOV`, `HipDistance`, `AimDistance` → rasa kamera.
- `EnemyCount`, `EnemyHealth`, `EnemyDamage`, `EnemyRespawn` → difficulty musuh.
- `GunOffset` → posisi senjata relatif terhadap `HumanoidRootPart` (kanan/atas/depan). Default: `CFrame.new(0.85, 0.35, -1.15)`. Kalau senjata terlalu jauh/ke dalam badan, ubah angka ini.

## Catatan

- Model senjata dibuat oleh `LocalScript`, jadi hanya terlihat oleh pemiliknya. Itu normal.
- Origin tracer dihitung server dari bahu karakter (bukan dari muzzle client) supaya tidak bisa dipalsukan client.
- Kalau mau mouse pointer hilang saat play, di Studio: `StarterPlayer > MouseLockEnabled = true` bisa ditambahkan, tapi script ini sudah pakai `ViewportPointToRay` sehingga tetap bisa aim tanpa lock.

## Senjata tidak terlihat?

Versi terbaru sudah mengikat senjata ke `HumanoidRootPart` pakai `Motor6D` (bukan ke lengan), jadi lebih stabil untuk R6 maupun R15. Kalau masih belum muncul:

1. Pastikan `TPSClient` benar-benar **LocalScript** di `StarterPlayer > StarterPlayerScripts`.
2. Copy ulang `TPSClient.lua` dan `TPSConfig.lua` yang sudah diperbarui.
3. Saat Play, cek di Explorer saat game jalan: `StarterPlayer > StarterPlayerScripts` tidak akan terlihat, tetapi di `Workspace > [NamaPlayer] > TPSGun` harus muncul model bernama `TPSGun`.
4. Kalau `TPSGun` ada tapi posisinya aneh, ubah `GunOffset` di `TPSConfig.lua`.
5. Kalau `TPSGun` tidak ada sama sekali, buka `View > Output` dan lihat error merah.
