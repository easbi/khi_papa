<?php

namespace Tests\Feature;

use App\Helpers\DateHelper;
use App\Helpers\HariLibur;
use App\Models\Holiday;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Manajemen hari libur di Pengaturan Admin (user id 1) dan penjaga
 * notifikasi WA terjadwal supaya tidak jalan di hari libur.
 */
class HariLiburTest extends TestCase
{
    protected $admin;
    protected $employee;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('nip')->nullable();
            $table->string('organisasi')->nullable();
            $table->string('unit_kerja')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->rememberToken()->nullable();
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama');
            $table->string('sumber', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('daily_activity', function (Blueprint $table) {
            $table->id();
            $table->string('nip')->nullable();
            $table->string('kegiatan')->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tgl')->nullable();
            $table->boolean('is_reminded')->default(0);
            $table->dateTime('reminder_at')->nullable();
            $table->string('wfo_wfh')->nullable();
            $table->string('jenis_kegiatan')->nullable();
            $table->string('satuan')->nullable();
            $table->decimal('kuantitas')->nullable();
            $table->string('created_by')->nullable();
            $table->boolean('is_done')->default(0);
            $table->date('tgl_selesai')->nullable();
            $table->string('berkas')->nullable();
            $table->string('berkas_drive_id')->nullable();
            $table->string('berkas_url')->nullable();
            $table->string('berkas_storage')->nullable();
            $table->string('link')->nullable();
            $table->unsignedBigInteger('tim_kerja_id')->nullable();
            $table->unsignedBigInteger('project_id')->nullable();
            $table->unsignedBigInteger('kegiatan_utama_id')->nullable();
            $table->string('source')->nullable();
            $table->string('external_id')->nullable();
            $table->timestamps();
        });

        foreach (['master_tim_kerja', 'master_project', 'master_kegiatan_utama'] as $master) {
            Schema::create($master, function (Blueprint $table) {
                $table->id();
                $table->string('nama_tim_kerja')->nullable();
                $table->string('nama_project')->nullable();
                $table->string('nama_kegiatan_utama')->nullable();
                $table->unsignedBigInteger('tim_kerja_id')->nullable();
                $table->unsignedBigInteger('project_id')->nullable();
                $table->timestamps();
            });
        }

        $this->admin = User::forceCreate([
            'id' => 1, 'fullname' => 'Admin', 'username' => 'admin',
            'email' => 'admin@example.test', 'password' => bcrypt('rahasia'),
            'nip' => '199001012015011001', 'no_hp' => '080000000001',
        ]);
        $this->employee = User::forceCreate([
            'id' => 2, 'fullname' => 'Pegawai', 'username' => 'pegawai',
            'email' => 'pegawai@example.test', 'password' => bcrypt('rahasia'),
            'nip' => '199202022015022002', 'no_hp' => '080000000002',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_bisa_tambah_banyak_dan_hapus_hari_libur(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin-settings.holidays.store'), [
                'daftar' => "2027-01-01 Tahun Baru Masehi\n2027-03-19 Cuti Bersama",
            ])
            ->assertRedirect(route('admin-settings.index'));

        $this->assertSame(2, Holiday::count());

        // Tanggal yang sama dilewati, tidak dobel.
        $this->actingAs($this->admin)
            ->post(route('admin-settings.holidays.store'), [
                'tanggal' => '2027-01-01', 'nama' => 'Nama Lain',
            ]);
        $this->assertSame(2, Holiday::count());
        $this->assertSame('Tahun Baru Masehi',
            Holiday::whereDate('tanggal', '2027-01-01')->value('nama'));

        $id = Holiday::whereDate('tanggal', '2027-03-19')->value('id');
        $this->actingAs($this->admin)
            ->delete(route('admin-settings.holidays.destroy', $id));
        $this->assertSame(1, Holiday::count());
    }

    public function test_bukan_admin_ditolak(): void
    {
        $this->actingAs($this->employee)
            ->post(route('admin-settings.holidays.store'), [
                'tanggal' => '2027-01-01', 'nama' => 'Tahun Baru',
            ])
            ->assertForbidden();

        $this->actingAs($this->employee)
            ->post(route('admin-settings.holidays.import.preview'), ['tahun_impor' => 2027])
            ->assertForbidden();
    }

    public function test_helper_libur_akhir_pekan_dan_terdaftar(): void
    {
        Holiday::create(['tanggal' => '2027-01-01', 'nama' => 'Tahun Baru Masehi']);

        $this->assertTrue(HariLibur::apakahLibur('2027-01-01'));   // Jumat, terdaftar
        $this->assertTrue(HariLibur::apakahLibur('2027-01-02'));   // Sabtu
        $this->assertTrue(HariLibur::apakahLibur('2027-01-03'));   // Minggu
        $this->assertFalse(HariLibur::apakahLibur('2027-01-04'));  // Senin kerja
        $this->assertSame('Tahun Baru Masehi', HariLibur::namaLibur('2027-01-01'));
    }

    public function test_parser_api_hanya_libur_nasional_dan_normalisasi_tanggal(): void
    {
        $daftar = HariLibur::parseApiResponse([
            ['holiday_date' => '2027-01-1', 'holiday_name' => 'Tahun Baru Masehi', 'is_national_holiday' => true],
            ['holiday_date' => '2027-03-18', 'holiday_name' => 'Hari Saraswati', 'is_national_holiday' => false],
            ['holiday_date' => '2026-12-25', 'holiday_name' => 'Natal', 'is_national_holiday' => true],
            ['format' => 'lain'],
        ], 2027);

        $this->assertSame(
            [['tanggal' => '2027-01-01', 'nama' => 'Tahun Baru Masehi']],
            $daftar
        );
        $this->assertSame([], HariLibur::parseApiResponse('bukan array', 2027));
    }

    public function test_impor_api_pratinjau_lalu_konfirmasi_tidak_menimpa(): void
    {
        Holiday::create(['tanggal' => '2027-01-01', 'nama' => 'Edit Manual Admin']);

        Http::fake([
            '*' => Http::response([
                ['holiday_date' => '2027-01-1', 'holiday_name' => 'Tahun Baru Masehi', 'is_national_holiday' => true],
                ['holiday_date' => '2027-08-17', 'holiday_name' => 'Hari Proklamasi Kemerdekaan RI', 'is_national_holiday' => true],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin-settings.holidays.import.preview'), ['tahun_impor' => 2027])
            ->assertRedirect(route('admin-settings.index'));
        $this->assertSame(1, Holiday::count()); // pratinjau belum menyimpan

        $this->actingAs($this->admin)
            ->post(route('admin-settings.holidays.import.confirm'))
            ->assertRedirect(route('admin-settings.index'));

        $this->assertSame(2, Holiday::count());
        $this->assertSame('Edit Manual Admin',
            Holiday::whereDate('tanggal', '2027-01-01')->value('nama'));
        $this->assertSame('api',
            Holiday::whereDate('tanggal', '2027-08-17')->value('sumber'));
    }

    public function test_reminder_kegiatan_tidak_dikirim_saat_libur_dan_dikirim_hari_kerja(): void
    {
        Queue::fake();
        Holiday::create(['tanggal' => '2027-01-01', 'nama' => 'Tahun Baru Masehi']);

        // Reminder jatuh tempo Jumat 1 Jan 2027 08:00 (hari libur terdaftar).
        DB::table('daily_activity')->insert([
            'nip' => $this->employee->nip,
            'kegiatan' => 'Kegiatan uji',
            'keterangan' => 'uji',
            'tgl' => '2027-01-01',
            'is_reminded' => 1,
            'reminder_at' => '2027-01-01 08:00:00',
        ]);

        Carbon::setTestNow('2027-01-01 08:00:00');
        $this->artisan('send-activity-reminders')->assertExitCode(0);
        Queue::assertNothingPushed();

        // Hari kerja berikutnya reminder yang sama terkirim.
        DB::table('daily_activity')->update(['reminder_at' => '2027-01-04 08:00:00']);
        Carbon::setTestNow('2027-01-04 08:00:00');
        $this->artisan('send-activity-reminders')->assertExitCode(0);
        Queue::assertPushed(\App\Jobs\SendReminderActivityJob::class, 1);
    }

    public function test_store_sakit_tanpa_master_berhasil_dan_nama_terisi_otomatis(): void
    {
        $this->actingAs($this->employee)
            ->post(route('act.store'), [
                'wfo_wfh' => 'Sakit',
                'jenis_kegiatan' => 'UTAMA',
                'kegiatan' => '',
                'tgl' => '2027-01-04',
            ])
            ->assertRedirect(route('act.index'));

        $row = DB::table('daily_activity')->first();
        $this->assertSame('Sakit', $row->kegiatan);
        $this->assertNull($row->tim_kerja_id);
        // Tanpa kuantitas/satuan tersimpan 1 hari (kolom NOT NULL di server).
        $this->assertEquals(1, $row->kuantitas);
        $this->assertSame('hari', $row->satuan);
    }

    public function test_store_utama_normal_tetap_wajib_master(): void
    {
        $this->actingAs($this->employee)
            ->post(route('act.store'), [
                'wfo_wfh' => 'WFO',
                'jenis_kegiatan' => 'UTAMA',
                'kegiatan' => 'Kerja biasa',
                'tgl' => '2027-01-04',
            ])
            ->assertSessionHasErrors(['tim_kerja_id', 'project_id', 'kegiatan_utama_id']);

        $this->assertSame(0, DB::table('daily_activity')->count());
    }

    public function test_api_cuti_tanpa_master_berhasil(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->employee, ['activities:create']);

        $this->postJson('/api/v1/activities', [
            'wfo_wfh' => 'Cuti',
            'jenis_kegiatan' => 'UTAMA',
            'tgl' => '2027-01-04',
        ])->assertCreated();

        $row = DB::table('daily_activity')->first();
        $this->assertSame('Cuti', $row->kegiatan);
        $this->assertNull($row->tim_kerja_id);
        $this->assertEquals(1, $row->kuantitas);
        $this->assertSame('hari', $row->satuan);
    }

    public function test_rekap_tanggal_belum_isi_melewati_libur_akhir_pekan_dan_sakit(): void
    {
        // 24-25 Des 2026 libur/cuti bersama terdaftar di tabel lokal.
        Holiday::create(['tanggal' => '2026-12-24', 'nama' => 'Cuti Bersama Kelahiran Yesus Kristus']);
        Holiday::create(['tanggal' => '2026-12-25', 'nama' => 'Kelahiran Yesus Kristus']);
        Carbon::setTestNow('2026-12-31');

        $hariKerja = DateHelper::getWorkingDaysWithoutHolidaysUntilToday(12, 2026);

        // Libur terdaftar dan akhir pekan tidak dianggap hari kerja.
        $this->assertNotContains('2026-12-24', $hariKerja);
        $this->assertNotContains('2026-12-25', $hariKerja);
        $this->assertNotContains('2026-12-26', $hariKerja); // Sabtu
        $this->assertNotContains('2026-12-27', $hariKerja); // Minggu
        // Hari kerja kosong tetap masuk daftar.
        $this->assertContains('2026-12-14', $hariKerja);

        // Tanggal mencatat Sakit terhitung terisi, bukan belum isi.
        DB::table('daily_activity')->insert([
            'nip' => $this->employee->nip,
            'kegiatan' => 'Sakit',
            'wfo_wfh' => 'Sakit',
            'jenis_kegiatan' => 'UTAMA',
            'tgl' => '2026-12-14',
        ]);
        $terisi = DB::table('daily_activity')
            ->where('nip', $this->employee->nip)
            ->whereMonth('tgl', 12)->whereYear('tgl', 2026)
            ->select(DB::raw('DATE(tgl) as date'))->pluck('date')->toArray();
        $belumIsi = array_diff($hariKerja, $terisi);
        $this->assertNotContains('2026-12-14', $belumIsi);
        $this->assertNotContains('2026-12-24', $belumIsi);
        $this->assertNotContains('2026-12-25', $belumIsi);
    }

    public function test_store_sakit_dengan_link_berhasil(): void
    {
        $this->actingAs($this->employee)
            ->post(route('act.store'), [
                'wfo_wfh' => 'Sakit',
                'jenis_kegiatan' => 'UTAMA',
                'kegiatan' => '',
                'tgl' => '2027-01-04',
                'link' => 'https://example.test/surat-sakit',
            ])
            ->assertRedirect(route('act.index'));

        $row = DB::table('daily_activity')->first();
        $this->assertSame('Sakit', $row->wfo_wfh);
        $this->assertSame('https://example.test/surat-sakit', $row->link);
        $this->assertNull($row->berkas);
    }

    public function test_laporan_pimpinan_digeser_ke_hari_kerja_bila_tanggal_2_libur(): void
    {
        Queue::fake();
        // 2 Januari 2027 Sabtu; daftarkan juga Senin 4 Januari libur,
        // jadi hari kirimnya Selasa 5 Januari 2027.
        Holiday::create(['tanggal' => '2027-01-04', 'nama' => 'Libur Uji', 'sumber' => 'manual']);

        Carbon::setTestNow('2027-01-02 14:00:00');
        $this->artisan('send-notif-leader-monthly-report')->assertExitCode(0);
        Queue::assertNothingPushed();

        Carbon::setTestNow('2027-01-04 14:00:00');
        $this->artisan('send-notif-leader-monthly-report')->assertExitCode(0);
        Queue::assertNothingPushed();

        Carbon::setTestNow('2027-01-05 14:00:00');
        $this->artisan('send-notif-leader-monthly-report')->assertExitCode(0);
        // Januari: hanya laporan bulanan Desember, tanpa laporan tahunan.
        Queue::assertPushed(\App\Jobs\SendMonthlyNotiftoLeaderJob::class, 1);

        // Hari berikutnya tidak dobel.
        Carbon::setTestNow('2027-01-06 14:00:00');
        $this->artisan('send-notif-leader-monthly-report')->assertExitCode(0);
        Queue::assertPushed(\App\Jobs\SendMonthlyNotiftoLeaderJob::class, 1);
    }

    public function test_isi_pesan_laporan_bulanan_pimpinan(): void
    {
        Queue::fake();
        User::forceCreate([
            'id' => 3, 'fullname' => 'Pegawai Rajin', 'username' => 'rajin',
            'email' => 'rajin@example.test', 'password' => bcrypt('rahasia'),
            'nip' => '199303032015033003', 'no_hp' => '080000000003',
        ]);
        // Pegawai Rajin mengisi beberapa hari Desember 2026.
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $tgl) {
            DB::table('daily_activity')->insert([
                'nip' => '199303032015033003', 'kegiatan' => 'Uji', 'tgl' => $tgl,
            ]);
        }

        Carbon::setTestNow('2027-01-04 14:00:00');
        $this->artisan('send-notif-leader-monthly-report')->assertExitCode(0);

        $pesan = [];
        Queue::assertPushed(\App\Jobs\SendMonthlyNotiftoLeaderJob::class, function ($job) use (&$pesan) {
            foreach ((new \ReflectionObject($job))->getProperties() as $prop) {
                $prop->setAccessible(true);
                $nilai = $prop->getValue($job);
                if (is_array($nilai) && isset($nilai['message'])) {
                    $pesan[] = $nilai['message'];
                }
            }
            return true;
        });

        $this->assertCount(1, $pesan);
        $this->assertStringContainsString("Assalamu'alaikum", $pesan[0]);
        $this->assertStringContainsString('Selamat siang, Bapak Kepala.', $pesan[0]);
        $this->assertStringContainsString('Desember 2026', $pesan[0]);
        $this->assertStringContainsString('bulan sebelumnya', $pesan[0]);
        $this->assertStringContainsString('perlu pendampingan', $pesan[0]);
        $this->assertStringNotContainsString('🚨', $pesan[0]);
        $this->assertStringNotContainsString('laporan tahunan', $pesan[0]);
        $this->assertStringContainsString('https://sipalink.id/khi/act/monitoring', $pesan[0]);
    }

    public function test_pacing_wa_dan_worker_antrean_terpasang(): void
    {
        // Jeda 5 menit antar pesan pengingat belum isi, reminder
        // kegiatan, dan ulang tahun (pesan pertama langsung),
        // dijadwalkan lewat antrean database, tanpa sleep yang
        // membuat command menggantung berjam-jam.
        foreach (['DispatchMessages', 'SendActivityReminders', 'SendBirthdayReminders'] as $command) {
            $isi = file_get_contents(app_path("Console/Commands/{$command}.php"));
            $this->assertStringContainsString("onConnection('database')", $isi, $command);
            $this->assertStringContainsString('addMinutes($terkirim * 5)', $isi, $command);
            $this->assertStringNotContainsString('sleep(', $isi, $command);
        }

        // DailyReminder sekarang job antrean database, bukan sync.
        $job = file_get_contents(app_path('Jobs/DailyReminder.php'));
        $this->assertStringContainsString('implements ShouldQueue, ShouldBeUnique', $job);
        $this->assertStringContainsString("public \$connection = 'database'", $job);

        // Penugasan ketua tim jeda 5 menit antar anggota.
        $controller = file_get_contents(app_path('Http/Controllers/ActivitiesController.php'));
        $this->assertStringContainsString('$intervalSeconds = 300', $controller);

        // Pengingat belum isi mulai 13:00 hari kerja, dan worker
        // antrean database terjadwal tiap menit supaya delay
        // jeda 5 menit benar-benar bekerja.
        $kernel = file_get_contents(app_path('Console/Kernel.php'));
        $this->assertStringContainsString("dailyAt('13:00')", $kernel);
        $this->assertStringNotContainsString("dailyAt('15:42')", $kernel);
        $this->assertStringContainsString('queue:work database --stop-when-empty', $kernel);

        // Migrasi tabel jobs untuk antrean database berjalan.
        (require database_path('migrations/2026_12_31_000005_create_jobs_table.php'))->up();
        $this->assertTrue(Schema::hasTable('jobs'));
    }

    public function test_rem_global_wa_maksimal_satu_pesan_per_menit_lintas_jalur(): void
    {
        (require database_path('migrations/2026_12_31_000006_create_wa_gate_table.php'))->up();
        $this->assertTrue(Schema::hasTable('wa_gate'));

        Carbon::setTestNow('2027-01-04 13:00:00');

        $buatJob = function () {
            return new class
            {
                use \App\Jobs\Concerns\RemGlobalWa;
                use \Illuminate\Queue\InteractsWithQueue;

                public function klaim(): bool
                {
                    return $this->klaimSlotWa();
                }
            };
        };

        // Pesan pertama (mis. pengingat belum isi) langsung boleh.
        $this->assertTrue($buatJob()->klaim());

        // Pesan kedua dari jalur lain (mis. penugasan) di menit yang
        // sama tidak hilang: dilepas kembali dengan delay 60 detik.
        $kedua = $buatJob();
        $kedua->job = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $kedua->job->shouldReceive('release')->once()->with(60);
        $this->assertFalse($kedua->klaim());

        // Pesan ketiga mengantre di slot berikutnya, 120 detik.
        $ketiga = $buatJob();
        $ketiga->job = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $ketiga->job->shouldReceive('release')->once()->with(120);
        $this->assertFalse($ketiga->klaim());

        // Sesudah slot terakhir lewat, pesan baru boleh langsung.
        Carbon::setTestNow('2027-01-04 13:02:01');
        $this->assertTrue($buatJob()->klaim());

        Carbon::setTestNow();

        // Semua jalur WA melewati gerbang yang sama.
        foreach (['DailyReminder', 'SendReminderActivityJob', 'SendBirthdayReminderJob', 'SendWaPenugasan', 'SendMonthlyNotiftoLeaderJob'] as $job) {
            $isi = file_get_contents(app_path("Jobs/{$job}.php"));
            $this->assertStringContainsString('use RemGlobalWa;', $isi, $job);
            $this->assertStringContainsString('klaimSlotWa()', $isi, $job);
        }

        // Laporan pimpinan ikut antrean database supaya rem bekerja.
        $leader = file_get_contents(app_path('Console/Commands/SendNotifLeaderMonthlyReport.php'));
        $this->assertStringContainsString("onConnection('database')", $leader);
    }
}
