# Esport Bracket API

> **Esport Bracket API** adalah REST API yang dibangun dengan framework Laravel 13 dan PHP 8.3+ untuk Tugas Besar Praktikum Pemrograman Berorientasi Objek kelas A. API ini berfungsi untuk mengelola peserta turnamen esport (pemain solo dan tim), menjadwalkan pertandingan berformat Best-of-N, mencatat hasil tiap ronde, serta menghitung klasemen secara otomatis dengan aturan poin yang bisa dipilih. Semua respons berupa JSON, tanpa tampilan web.

---

## Penjelasan Project

**Aplikasi apa:** Sistem manajemen turnamen esport. Data yang dikelola: peserta (pemain solo 1v1 dan tim 5v5), pertandingan (`MatchSeries`, misalnya Best-of-3) beserta fasenya, dan hasil tiap ronde (`GameRound`). Klasemen tidak disimpan, melainkan dihitung otomatis dari pertandingan yang sudah selesai.

**Untuk siapa:** Panitia atau admin turnamen yang mendaftarkan peserta, menjadwalkan match, dan menginput skor. Selain itu aplikasi front-end (web atau mobile) yang menampilkan bagan pertandingan dan klasemen.

**Fitur utama:**

- Pendaftaran peserta individu (`SOLO_1V1`) dan tim (`TEAM_5V5`).
- Penjadwalan match Best-of-N dan pengaturan fase match (`SCHEDULED`, `LIVE`, `DISPUTED`, `FINISHED`).
- Pencatatan skor ronde. Match otomatis `FINISHED` saat salah satu pihak sudah memenangkan mayoritas ronde.
- Klasemen otomatis dengan dua aturan poin: `GROUP_STAGE` dan `PLAYOFF_BONUS`.

**Aturan bisnis yang dijaga:**

1. Tim wajib punya minimal 5 pemain dan nama kapten yang tidak kosong (`RosterIneligibleException`).
2. Pemain solo wajib punya nama, In-Game ID, dan region (`RosterIneligibleException`).
3. Match hanya bisa dijadwalkan untuk peserta yang sudah terdaftar, dan peserta tidak boleh melawan dirinya sendiri (`RosterIneligibleException`).
4. Skor ronde hanya boleh diinput saat fase match `LIVE` (`MatchPhaseViolationException`).
5. Match yang sudah `FINISHED` hanya boleh diubah fasenya ke `DISPUTED` (`MatchPhaseViolationException`).
6. Match yang dicari harus ada (`MatchNotFoundException`).

### Pemenuhan Syarat Teknis

| No | Syarat                                       | Wujud di project                                                                                                                                                                                                                                                                  |
| -- | -------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1  | Minimal 8 class, satu tanggung jawab         | Controller: `TournamentController`. Service: `MatchService`. Repository: `DatabaseMatchRepository`, `InMemoryMatchRepository`. Domain: `Participant`, `SoloPlayer`, `EsportTeam`, `MatchSeries`, `GameRound`. Strategy: `GroupStagePointRule`, `PlayoffBonusPointRule`. Exception: 4 class di `app/Exceptions` |
| 2  | Inheritance dan composition                  | Inheritance: `SoloPlayer` dan `EsportTeam` mewarisi `Participant` (abstract), semua exception mewarisi `RuntimeException`. Composition: `MatchSeries` tersusun dari objek `GameRound` (`rounds`) dan dua `Participant` (`app/Domain`)                                                  |
| 3  | Interface dengan minimal 2 implementasi      | `MatchRepository` diimplementasikan `DatabaseMatchRepository` dan `InMemoryMatchRepository`. `StandingsPointRule` diimplementasikan `GroupStagePointRule` dan `PlayoffBonusPointRule`                                                                                                |
| 4  | Enum dengan behavior                         | `App\Enums\MatchPhase` dengan method `allowsScoreInput()` dan `requiresAdminReview()`                                                                                                                                                                                             |
| 5  | Minimal 3 custom exception yang membawa data | `MatchNotFoundException` (`matchId`), `RosterIneligibleException` (`participantId`, `violationDetail`), `MatchPhaseViolationException` (`matchId`, `currentPhase`, `attemptedAction`). Dipetakan ke respons JSON oleh `GlobalExceptionHandler`                                  |
| 6  | Repository pattern dan DI lewat constructor  | Binding `MatchRepository` ke `DatabaseMatchRepository` dan perakitan `MatchService` ada di `app/Providers/AppServiceProvider.php`. `TournamentController` dan `MatchService` menerima dependensi lewat constructor                                                                     |
| 7  | Minimal 8 unit test lulus                    | 11 unit test di `tests/Unit/MatchServiceTest.php`, ditambah 8 feature test HTTP di `tests/Feature/TournamentApiTest.php`                                                                                                                                                             |
| 8  | Class diagram (PlantUML) dan ERD             | `docs/diagram/`                                                                                                                                                                                                                                                                   |

---

## Instalasi

### Prasyarat

Sebelum memulai, pastikan perangkat sudah memiliki:

- **PHP** >= 8.4 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, dan `pdo_sqlite` untuk menjalankan test)
- **Composer**
- **MySQL** (melalui Laragon atau XAMPP, nyalakan dulu MySQL-nya)
- **Git**
- **Thunder Client** (ekstensi VS Code) atau **Postman** untuk mencoba endpoint

### 1. Clone Repository

```bash
git clone https://github.com/SakaLH/tugasbesar_pbo_a_kelompok13_esport-bracket.git
cd tugasbesar_pbo_a_kelompok13_esport-bracket
```

### 2. Install Dependensi

```bash
composer install
```

### 3. Konfigurasi Environment (.env)

Untuk Windows (CMD):

```bash
copy .env.example .env
```

Untuk Mac, Linux, Git Bash, atau PowerShell:

```bash
cp .env.example .env
```

Buat dulu database kosong bernama `esport_bracket` di MySQL (lewat phpMyAdmin atau HeidiSQL), lalu sesuaikan koneksi database di file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=esport_bracket
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Setup Database

Buat tabel sekaligus isi data dummy (peserta `TM-01`, `TM-02`, `PL-01` dan match `MCH-001`, `MCH-002`):

```bash
php artisan migrate --seed
```

Untuk mengosongkan database dan mengisi ulang dari awal:

```bash
php artisan migrate:fresh --seed
```

### 6. Jalankan Server

```bash
php artisan serve
```

API dapat diakses di `http://localhost:8000/api/...`.

### 7. Jalankan Unit Test

```bash
php artisan test
```

Test memakai SQLite in-memory (diatur di `phpunit.xml`), jadi tidak menyentuh database MySQL.

### 8. Import Collection API

Import file `docs/collection/thunder-collection_Esport-Bracket-API.json` ke Thunder Client atau Postman, lalu jalankan request secara berurutan.

---

## Alur Penggunaan

1. Lihat data awal lewat `GET /api/tournament/participants` dan `GET /api/tournament/matches`.
2. Daftarkan peserta baru lewat `POST /api/tournament/participants/solo` atau `POST /api/tournament/participants/team`.
3. Jadwalkan pertandingan lewat `POST /api/tournament/matches`. Match baru berfase `SCHEDULED`. Catat `matchId` dari respons.
4. Mulai pertandingan lewat `PATCH /api/tournament/matches/{matchId}/phase` dengan body `{"phase":"LIVE"}`.
5. Input skor tiap ronde lewat `POST /api/tournament/matches/{matchId}/rounds`. Match otomatis `FINISHED` saat pemenang sudah pasti.
6. Lihat hasil lewat `GET /api/tournament/matches/{matchId}` dan klasemen lewat `GET /api/tournament/standings?rule=GROUP_STAGE`.

---

## Endpoint

Semua request memakai header `Accept: application/json`.

| Method | URL                                                                | Deskripsi                                                                                                          J        | Hasil                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| ------ | ------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| GET    | `http://localhost:8000/api/tournament/participants`                | Menampilkan semua peserta                                                                                                  | **200** `{"id":"TM-01","displayName":"Garuda Cyber","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Arif Nugroho"}` (salah satu item dalam array)                                                                                                                                                                                                                                                                                                                                                                   |
| POST   | `http://localhost:8000/api/tournament/participants/solo`           | Mendaftarkan pemain solo<br>Body: `{"displayName":"Fajar","region":"SEA","inGameId":"Fajar#99","rankTier":"Radiant"}`      | **201** `{"id":"PL-C0CB6","displayName":"Fajar","region":"SEA","category":"SOLO_1V1","inGameId":"Fajar#99","rankTier":"Radiant"}`                                                                                                                                                                                                                                                                                                                                                                                                      |
| POST   | `http://localhost:8000/api/tournament/participants/team`           | Mendaftarkan tim<br>Body: `{"displayName":"Elang Esport","region":"SEA","rosterSize":5,"captainName":"Rizky"}`             | **201** `{"id":"TM-52889","displayName":"Elang Esport","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Rizky"}`                                                                                                                                                                                                                                                                                                                                                                                                     |
| GET    | `http://localhost:8000/api/tournament/matches`                     | Menampilkan semua match                                                                                                    | **200** `{"matchId":"MCH-002","tournamentStage":"GROUP_A","bestOf":3,"participantA":{"id":"TM-02","displayName":"Nusantara Strikers","region":"SEA","category":"TEAM_5V5","rosterSize":6,"captainName":"Bima Sakti"},"participantB":{"id":"TM-01","displayName":"Garuda Cyber","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Arif Nugroho"},"rounds":[],"phase":"LIVE","participantAWins":0,"participantBWins":0,"seriesWinnerId":null}` (salah satu item dalam array)                                              |
| GET    | `http://localhost:8000/api/tournament/matches/MCH-001`             | Menampilkan detail satu match beserta ronde-rondenya                                                                       | **200** `{"matchId":"MCH-001","tournamentStage":"GROUP_A","bestOf":3,"participantA":{"id":"TM-01","displayName":"Garuda Cyber","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Arif Nugroho"},"participantB":{"id":"TM-02","displayName":"Nusantara Strikers","region":"SEA","category":"TEAM_5V5","rosterSize":6,"captainName":"Bima Sakti"},"rounds":[{"roundNumber":1,"participantAScore":13,"participantBScore":7,"durationMinutes":38,"roundWinnerId":"TM-01"},{"roundNumber":2,"participantAScore":13,"participantBScore":9,"durationMinutes":41,"roundWinnerId":"TM-01"}],"phase":"FINISHED","participantAWins":2,"participantBWins":0,"seriesWinnerId":"TM-01"}` |
| POST   | `http://localhost:8000/api/tournament/matches`                     | Menjadwalkan match baru<br>Body: `{"tournamentStage":"QUARTER_FINAL","bestOf":3,"participantAId":"TM-01","participantBId":"TM-02"}` | **201** `{"matchId":"MCH-AC69A","tournamentStage":"QUARTER_FINAL","bestOf":3,"participantA":{"id":"TM-01","displayName":"Garuda Cyber","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Arif Nugroho"},"participantB":{"id":"TM-02","displayName":"Nusantara Strikers","region":"SEA","category":"TEAM_5V5","rosterSize":6,"captainName":"Bima Sakti"},"rounds":[],"phase":"SCHEDULED","participantAWins":0,"participantBWins":0,"seriesWinnerId":null}`                                                             |
| PATCH  | `http://localhost:8000/api/tournament/matches/MCH-002/phase`       | Mengubah fase match (`SCHEDULED`, `LIVE`, `DISPUTED`, `FINISHED`)<br>Body: `{"phase":"LIVE"}`                              | **200** `{"matchId":"MCH-002","tournamentStage":"GROUP_A","bestOf":3,"participantA":{"id":"TM-02","displayName":"Nusantara Strikers","region":"SEA","category":"TEAM_5V5","rosterSize":6,"captainName":"Bima Sakti"},"participantB":{"id":"TM-01","displayName":"Garuda Cyber","region":"SEA","category":"TEAM_5V5","rosterSize":5,"captainName":"Arif Nugroho"},"rounds":[],"phase":"LIVE","participantAWins":0,"participantBWins":0,"seriesWinnerId":null}`                                                                         |
| POST   | `http://localhost:8000/api/tournament/matches/MCH-002/rounds`      | Mencatat hasil satu ronde (match harus `LIVE`)<br>Body: `{"participantAScore":13,"participantBScore":5,"durationMinutes":35}` | **201** `{"roundNumber":1,"participantAScore":13,"participantBScore":5,"durationMinutes":35,"roundWinnerId":"TM-02"}`                                                                                                                                                                                                                                                                                                                                                                                                                   |
| GET    | `http://localhost:8000/api/tournament/standings?rule=GROUP_STAGE`  | Menampilkan klasemen aturan fase grup (menang 3, seri 1, kalah 0)                                                          | **200** `{"participantId":"TM-01","displayName":"Garuda Cyber","matchWins":1,"matchLosses":0,"roundDiff":2,"points":3,"appliedRule":"GROUP_STAGE"}` (salah satu item dalam array)                                                                                                                                                                                                                                                                                                                                                      |
| GET    | `http://localhost:8000/api/tournament/standings?rule=PLAYOFF_BONUS` | Menampilkan klasemen aturan bonus playoff (menang 3 + selisih ronde positif)                                               | **200** `{"participantId":"TM-01","displayName":"Garuda Cyber","matchWins":1,"matchLosses":0,"roundDiff":2,"points":5,"appliedRule":"PLAYOFF_BONUS"}` (salah satu item dalam array)                                                                                                                                                                                                                                                                                                                                                    |

### Contoh Respons Error

| Kondisi                                                  | Method dan URL                                                                                                             | Hasil                                                                                                                                                                                                                                                                  |
| -------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Match tidak ditemukan (`MatchNotFoundException`)         | GET `http://localhost:8000/api/tournament/matches/MCH-999`                                                                 | **404** `{"timestamp":"2026-12-08T05:16:20.000Z","status":404,"error":"MATCH_NOT_FOUND","message":"Pertandingan dengan ID 'MCH-999' tidak ditemukan","details":{"matchId":"MCH-999"}}`                                                                                 |
| Roster tidak memenuhi syarat (`RosterIneligibleException`) | POST `http://localhost:8000/api/tournament/participants/team`<br>Body: `{"displayName":"Understaffed Squad","region":"SEA","rosterSize":3,"captainName":"Rizky"}` | **422** `{"timestamp":"2026-12-08T05:16:20.000Z","status":422,"error":"ROSTER_INELIGIBLE","message":"Peserta 'TM-29370' tidak memenuhi syarat roster: Jumlah roster tim minimal 5 pemain (terdaftar: 3)","details":{"participantId":"TM-29370","violationDetail":"Jumlah roster tim minimal 5 pemain (terdaftar: 3)"}}` |
| Input skor saat match belum `LIVE` (`MatchPhaseViolationException`) | POST `http://localhost:8000/api/tournament/matches/MCH-AC69A/rounds`<br>Body: `{"participantAScore":13,"participantBScore":5,"durationMinutes":35}` | **409** `{"timestamp":"2026-12-08T05:16:20.000Z","status":409,"error":"MATCH_PHASE_VIOLATION","message":"Aksi 'RECORD_ROUND_SCORE' ditolak pada match 'MCH-AC69A' karena fase saat ini adalah SCHEDULED","details":{"matchId":"MCH-AC69A","currentPhase":"SCHEDULED","attemptedAction":"RECORD_ROUND_SCORE"}}` |
| Mengubah fase match yang sudah `FINISHED` (`MatchPhaseViolationException`) | PATCH `http://localhost:8000/api/tournament/matches/MCH-001/phase`<br>Body: `{"phase":"LIVE"}` | **409** `{"timestamp":"2026-12-08T05:16:20.000Z","status":409,"error":"MATCH_PHASE_VIOLATION","message":"Aksi 'CHANGE_PHASE_TO_LIVE' ditolak pada match 'MCH-001' karena fase saat ini adalah FINISHED","details":{"matchId":"MCH-001","currentPhase":"FINISHED","attemptedAction":"CHANGE_PHASE_TO_LIVE"}}` |

---

## ERD

![ERD](/docs/diagram/ERD.png)

---

## Class Diagram

![Class Diagram](/docs/diagram/Class_Diagram.png)

---

## Tim Pengembang

| Nama             | NPM   | Kontribusi               |
| ---------------- | ----- | ------------------------ |
| [Saka Laksmana Harimurti] | [4525210067] | [Pengembangan seluruh fitur API secara berpasangan (pair programming), dengan fokus utama pada lapisan controller dan database] |
| [Ridho Sachlan] | [4525210066] | [Pengembangan seluruh fitur API secara berpasangan (pair programming), dengan fokus utama pada lapisan domain dan service] |
