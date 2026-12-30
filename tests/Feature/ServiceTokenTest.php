<?php

namespace Tests\Feature;

use App\Models\ApiService;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Token aplikasi/layanan: verifikasi login pegawai + master pegawai,
 * tanpa akses kegiatan dan tanpa mengikat token ke user pribadi.
 */
class ServiceTokenTest extends TestCase
{
    protected $admin;
    protected $employee;
    protected $serviceToken;
    protected $personalToken;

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

        Schema::create('api_services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        $this->admin = User::forceCreate([
            'fullname' => 'Admin Uji',
            'username' => 'admin.uji',
            'email' => 'admin.uji@example.test',
            'password' => Hash::make('password-admin'),
            'nip' => '199001012015011000',
            'unit_kerja' => 'BPS Kota Padang Panjang',
        ]);

        $this->employee = User::forceCreate([
            'fullname' => 'Pegawai Uji',
            'username' => 'pegawai.uji',
            'email' => 'pegawai.uji@example.test',
            'password' => Hash::make('password-uji'),
            'nip' => '199001012015011001',
            'organisasi' => 'Seksi IPDS',
            'unit_kerja' => 'BPS Kota Padang Panjang',
            'no_hp' => '081234567890',
        ]);

        $service = ApiService::create(['name' => 'Sepakat']);
        $this->serviceToken = $service->createToken('Sepakat', ApiService::ABILITIES, now()->addDays(90))->plainTextToken;
        $this->personalToken = $this->employee->createToken('Muse', ['master:read', 'activities:read', 'activities:create'], now()->addDays(90))->plainTextToken;
    }

    protected function serviceHeaders()
    {
        return ['Authorization' => 'Bearer ' . $this->serviceToken, 'Accept' => 'application/json'];
    }

    public function test_verify_benar_dengan_username_dan_email()
    {
        $this->withHeaders($this->serviceHeaders())
            ->postJson('/api/v1/auth/verify', ['username' => 'pegawai.uji', 'password' => 'password-uji'])
            ->assertOk()
            ->assertJsonPath('data.id', $this->employee->id)
            ->assertJsonPath('data.fullname', 'Pegawai Uji')
            ->assertJsonPath('data.no_hp', '081234567890')
            ->assertJsonMissingPath('data.token');

        $this->withHeaders($this->serviceHeaders())
            ->postJson('/api/v1/auth/verify', ['username' => 'pegawai.uji@example.test', 'password' => 'password-uji'])
            ->assertOk()
            ->assertJsonPath('data.username', 'pegawai.uji');
    }

    public function test_verify_salah_seragam_tidak_membocorkan()
    {
        $wrongPassword = $this->withHeaders($this->serviceHeaders())
            ->postJson('/api/v1/auth/verify', ['username' => 'pegawai.uji', 'password' => 'salah'])
            ->assertStatus(401);

        $unknownUser = $this->withHeaders($this->serviceHeaders())
            ->postJson('/api/v1/auth/verify', ['username' => 'tidak.ada', 'password' => 'password-uji'])
            ->assertStatus(401);

        $this->assertSame($wrongPassword->json(), $unknownUser->json());
    }

    public function test_token_pribadi_tidak_bisa_verify_dan_employees()
    {
        $headers = ['Authorization' => 'Bearer ' . $this->personalToken, 'Accept' => 'application/json'];

        $this->withHeaders($headers)
            ->postJson('/api/v1/auth/verify', ['username' => 'pegawai.uji', 'password' => 'password-uji'])
            ->assertStatus(403);

        $this->withHeaders($headers)->getJson('/api/v1/master/employees')->assertStatus(403);
    }

    public function test_token_layanan_bisa_employees_tapi_tidak_kegiatan()
    {
        $this->withHeaders($this->serviceHeaders())
            ->getJson('/api/v1/master/employees')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.username', 'pegawai.uji');

        $this->withHeaders($this->serviceHeaders())->getJson('/api/v1/activities')->assertStatus(403);
        $this->withHeaders($this->serviceHeaders())->getJson('/api/v1/master/assignments')->assertStatus(403);
    }

    public function test_admin_buat_dan_cabut_token_layanan()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api-tokens/service', ['service_name' => 'PANDAWA', 'service_expires_days' => 180]);

        $response->assertRedirect(route('api-tokens.index'));
        $this->assertNotEmpty(session('plain_text_token'));

        $token = DB::table('personal_access_tokens')
            ->where('tokenable_type', ApiService::class)
            ->where('name', 'PANDAWA')
            ->first();
        $this->assertNotNull($token);
        $this->assertSame(['auth:verify', 'employees:read'], json_decode($token->abilities, true));
        $this->assertNotNull($token->expires_at);
        // Tersimpan ter-hash, bukan token aslinya.
        $this->assertStringNotContainsString(session('plain_text_token'), $token->token);

        $this->actingAs($this->admin)
            ->delete('/api-tokens/service/' . $token->id)
            ->assertRedirect(route('api-tokens.index'));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
    }

    public function test_bukan_admin_tidak_bisa_kelola_token_layanan()
    {
        $this->actingAs($this->employee)
            ->post('/api-tokens/service', ['service_name' => 'Sepakat', 'service_expires_days' => 90])
            ->assertStatus(403);
    }
}
