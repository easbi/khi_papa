<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Test API general KHI v1.
 *
 * Skema live KHI (daily_activity, master_*) sebagian dibuat di luar
 * migration, jadi test ini membuat skemanya sendiri di SQLite in-memory
 * dan tidak bergantung pada migration aplikasi.
 */
class ApiV1Test extends TestCase
{
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();
        $this->seedMaster();

        $this->user = User::forceCreate([
            'fullname' => 'Pegawai Uji',
            'username' => 'pegawai.uji',
            'email' => 'pegawai.uji@example.test',
            'password' => Hash::make('password-uji'),
            'nip' => '199001012015011001',
            'organisasi' => 'BPS Kota Padang Panjang',
            'unit_kerja' => 'BPS Kota Padang Panjang',
        ]);
    }

    protected function createSchema(): void
    {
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
            $table->string('profile_photo_path')->nullable();
            $table->rememberToken()->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('master_tim_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nip_ketua_tim')->nullable();
            $table->string('nama_tim_kerja');
            $table->string('tahun_kerja')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('master_project', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tim_kerja_id');
            $table->string('nama_project');
            $table->string('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('master_kegiatan_utama', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tim_kerja_id')->nullable();
            $table->unsignedBigInteger('project_id');
            $table->string('nama_kegiatan_utama');
            $table->integer('weight')->nullable();
            $table->date('periode_awal')->nullable();
            $table->date('periode_akhir')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('master_assign_anggota', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tim_kerja_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('kegiatan_utama_id');
            $table->string('anggota_nip');
            $table->string('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_activity', function (Blueprint $table) {
            $table->id();
            $table->string('nip');
            $table->string('wfo_wfh')->nullable();
            $table->unsignedBigInteger('tim_kerja_id')->nullable();
            $table->unsignedBigInteger('project_id')->nullable();
            $table->unsignedBigInteger('kegiatan_utama_id')->nullable();
            $table->string('kegiatan');
            $table->text('keterangan')->nullable();
            $table->string('jenis_kegiatan')->nullable();
            $table->string('satuan')->nullable();
            $table->decimal('kuantitas', 12, 2)->nullable();
            $table->boolean('is_done')->default(false);
            $table->string('link')->nullable();
            $table->string('berkas')->nullable();
            $table->date('tgl');
            $table->date('tgl_selesai')->nullable();
            $table->string('created_by')->nullable();
            $table->boolean('is_reminded')->default(false);
            $table->dateTime('reminder_at')->nullable();
            $table->string('fungsional')->nullable();
            $table->string('source', 50)->nullable();
            $table->string('external_id', 100)->nullable();
            $table->unique(['nip', 'source', 'external_id'], 'daily_activity_nip_source_external_unique');
            $table->timestamps();
        });
    }

    protected function seedMaster(): void
    {
        DB::table('master_tim_kerja')->insert([
            'id' => 15,
            'nip_ketua_tim' => '198001012005011001',
            'nama_tim_kerja' => 'Tim IPDS',
            'tahun_kerja' => (string) now()->year,
        ]);
        DB::table('master_project')->insert([
            'id' => 14,
            'tim_kerja_id' => 15,
            'nama_project' => 'Pengembangan Aplikasi',
        ]);
        DB::table('master_kegiatan_utama')->insert([
            'id' => 27,
            'tim_kerja_id' => 15,
            'project_id' => 14,
            'nama_kegiatan_utama' => 'Pembuatan Aplikasi',
        ]);
        DB::table('master_assign_anggota')->insert([
            'tim_kerja_id' => 15,
            'project_id' => 14,
            'kegiatan_utama_id' => 27,
            'anggota_nip' => '199001012015011001',
        ]);
    }

    protected function utamaPayload(array $override = []): array
    {
        return array_merge([
            'wfo_wfh' => 'WFO',
            'jenis_kegiatan' => 'UTAMA',
            'tim_kerja_id' => 15,
            'project_id' => 14,
            'kegiatan_utama_id' => 27,
            'kegiatan' => 'Menambahkan fitur extract tahunan KHI',
            'tgl' => '2026-12-28',
            'kuantitas' => 1,
            'satuan' => 'Kegiatan',
            'is_done' => true,
            'source' => 'muse',
            'external_id' => 'uji-1',
        ], $override);
    }

    public function test_login_menerbitkan_token_terbatas_dengan_expiry()
    {
        $response = $this->postJson('/api/v1/login', [
            'username' => 'pegawai.uji',
            'password' => 'password-uji',
            'device_name' => 'Muse',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'abilities', 'expires_at', 'user'])
            ->assertJsonPath('abilities', ['master:read', 'activities:read', 'activities:create']);

        $this->assertNotNull($response->json('expires_at'));
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Muse']);
    }

    public function test_login_password_salah_ditolak()
    {
        $this->postJson('/api/v1/login', [
            'username' => 'pegawai.uji',
            'password' => 'salah',
        ])->assertUnauthorized();
    }

    public function test_tanpa_token_ditolak()
    {
        $this->getJson('/api/v1/activities')->assertUnauthorized();
    }

    public function test_token_tanpa_ability_ditolak()
    {
        Sanctum::actingAs($this->user, ['master:read']);

        $this->postJson('/api/v1/activities', $this->utamaPayload())->assertForbidden();
        $this->getJson('/api/v1/master/assignments')->assertOk();
    }

    public function test_assignments_mengembalikan_penugasan_user()
    {
        Sanctum::actingAs($this->user, ['master:read']);

        $this->getJson('/api/v1/master/assignments')
            ->assertOk()
            ->assertJsonPath('data.0.tim_kerja_id', 15)
            ->assertJsonPath('data.0.nama_project', 'Pengembangan Aplikasi');
    }

    public function test_tambah_kegiatan_utama_dan_anti_dobel()
    {
        Sanctum::actingAs($this->user, ['activities:create', 'activities:read']);

        $this->postJson('/api/v1/activities', $this->utamaPayload())
            ->assertCreated()
            ->assertJsonPath('duplicate', false)
            ->assertJsonPath('data.nama_tim_kerja', 'Tim IPDS');

        // Kiriman ulang dengan external_id sama tidak menggandakan baris.
        $this->postJson('/api/v1/activities', $this->utamaPayload())
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, DB::table('daily_activity')->count());

        $this->getJson('/api/v1/activities?date=2026-12-28')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_utama_tanpa_master_ditolak()
    {
        Sanctum::actingAs($this->user, ['activities:create']);

        $payload = $this->utamaPayload();
        unset($payload['project_id']);

        $this->postJson('/api/v1/activities', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_master_tidak_konsisten_ditolak()
    {
        DB::table('master_tim_kerja')->insert([
            'id' => 16,
            'nama_tim_kerja' => 'Tim Lain',
            'tahun_kerja' => (string) now()->year,
        ]);

        Sanctum::actingAs($this->user, ['activities:create']);

        $this->postJson('/api/v1/activities', $this->utamaPayload(['tim_kerja_id' => 16]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_tambahan_tanpa_master_diterima()
    {
        Sanctum::actingAs($this->user, ['activities:create']);

        $this->postJson('/api/v1/activities', [
            'wfo_wfh' => 'WFA',
            'jenis_kegiatan' => 'TAMBAHAN',
            'kegiatan' => 'Membantu rekan memeriksa tabel',
            'tgl' => '2026-12-28',
            'kuantitas' => 1,
            'satuan' => 'Kali',
        ])->assertCreated()
            ->assertJsonPath('data.tim_kerja_id', null);
    }

    public function test_kegiatan_pegawai_lain_tidak_terlihat()
    {
        DB::table('daily_activity')->insert([
            'nip' => '198501012010011002',
            'wfo_wfh' => 'WFO',
            'jenis_kegiatan' => 'TAMBAHAN',
            'kegiatan' => 'Kegiatan orang lain',
            'tgl' => '2026-12-28',
        ]);

        Sanctum::actingAs($this->user, ['activities:read']);

        $this->getJson('/api/v1/activities')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }
}
