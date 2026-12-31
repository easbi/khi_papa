<?php

namespace Tests\Feature;

use App\Helpers\MotivasiHarian;
use App\Models\Motivasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Kata motivasi dari database yang dikelola admin: yang tampil hanya
 * aktif, kutipan API masuk menunggu, rotasi harian satu untuk semua.
 */
class MotivasiDbTest extends TestCase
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
        Cache::flush();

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

        Schema::create('motivasi', function (Blueprint $table) {
            $table->id();
            $table->text('isi');
            $table->char('isi_hash', 64)->unique();
            $table->string('penulis')->nullable();
            $table->string('jenis', 20)->default('kutipan');
            $table->string('tema', 50)->nullable();
            $table->boolean('aktif')->default(false);
            $table->string('sumber', 20)->default('manual');
            $table->date('terakhir_tampil')->nullable();
            $table->unsignedInteger('jumlah_tampil')->default(0);
            $table->timestamps();
        });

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

    public function test_admin_crud_dan_aktif_nonaktif(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin-settings.motivasi.store'), [
                'isi' => 'Kerja tim membuat mimpi jadi nyata.',
                'penulis' => 'John C. Maxwell',
                'jenis' => 'kutipan',
                'tema' => 'tim',
                'aktif' => '1',
            ])->assertRedirect(route('admin-settings.index'));

        $motivasi = Motivasi::first();
        $this->assertTrue($motivasi->aktif);
        $this->assertSame('manual', $motivasi->sumber);

        $this->actingAs($this->admin)
            ->put(route('admin-settings.motivasi.update', $motivasi->id), [
                'isi' => 'Kerja tim membuat mimpi jadi nyata, bersama.',
                'penulis' => 'John C. Maxwell',
                'jenis' => 'kutipan',
                'tema' => 'tim',
                'aktif' => '1',
            ])->assertRedirect(route('admin-settings.index'));
        $this->assertStringContainsString('bersama', $motivasi->fresh()->isi);

        $this->actingAs($this->admin)
            ->post(route('admin-settings.motivasi.toggle', $motivasi->id))
            ->assertRedirect(route('admin-settings.index'));
        $this->assertFalse($motivasi->fresh()->aktif);

        $this->actingAs($this->admin)
            ->delete(route('admin-settings.motivasi.destroy', $motivasi->id))
            ->assertRedirect(route('admin-settings.index'));
        $this->assertSame(0, Motivasi::count());
    }

    public function test_bukan_admin_ditolak(): void
    {
        $motivasi = Motivasi::create(['isi' => 'Contoh.', 'jenis' => 'kutipan', 'aktif' => true]);

        $this->actingAs($this->employee)
            ->post(route('admin-settings.motivasi.store'), [
                'isi' => 'Tidak boleh.', 'jenis' => 'kutipan',
            ])->assertForbidden();
        $this->actingAs($this->employee)
            ->post(route('admin-settings.motivasi.toggle', $motivasi->id))
            ->assertForbidden();
        $this->actingAs($this->employee)
            ->post(route('admin-settings.motivasi.api.preview'))
            ->assertForbidden();
    }

    public function test_ambil_api_masuk_menunggu_lalu_admin_mengaktifkan(): void
    {
        Http::fake([
            'zenquotes.io/api/quotes' => Http::response([
                ['q' => 'Discipline equals freedom.', 'a' => 'Jocko Willink'],
                ['q' => 'Teamwork makes the dream work.', 'a' => 'John C. Maxwell'],
            ]),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin-settings.motivasi.api.preview'))
            ->assertRedirect(route('admin-settings.index'));
        $this->assertSame(0, Motivasi::count(), 'Pratinjau belum menyimpan apa pun');

        $this->actingAs($this->admin)
            ->post(route('admin-settings.motivasi.api.confirm'))
            ->assertRedirect(route('admin-settings.index'));

        $this->assertSame(2, Motivasi::count());
        $this->assertSame(0, Motivasi::aktif()->count(), 'Dari API masuk menunggu, belum tampil');
        $this->assertSame('api', Motivasi::first()->sumber);

        // Belum ada yang aktif: pengingat memakai cadangan, bukan API.
        Http::fake();
        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-01'));
        $this->assertContains($kutipan, MotivasiHarian::HADIST);
        Http::assertNothingSent();

        $this->actingAs($this->admin)
            ->post(route('admin-settings.motivasi.toggle', Motivasi::first()->id));
        $this->assertSame(1, Motivasi::aktif()->count());
    }

    public function test_pilihan_harian_hanya_dari_aktif_dan_bergilir(): void
    {
        $lama = Motivasi::create([
            'isi' => 'Paling lama belum tampil.', 'jenis' => 'kutipan',
            'aktif' => true, 'terakhir_tampil' => '2026-12-01',
        ]);
        Motivasi::create([
            'isi' => 'Baru kemarin tampil.', 'jenis' => 'kutipan',
            'aktif' => true, 'terakhir_tampil' => '2026-12-31',
        ]);
        Motivasi::create([
            'isi' => 'Menunggu, tidak boleh tampil.', 'jenis' => 'kutipan',
            'aktif' => false, 'terakhir_tampil' => null,
        ]);

        Http::fake();
        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-04'));
        $this->assertSame('"Paling lama belum tampil."', $kutipan);
        Http::assertNothingSent();

        // Hari yang sama: pilihan sama, jumlah tampil tidak bertambah lagi.
        $this->assertSame($kutipan, MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-04')));
        $this->assertSame(1, $lama->fresh()->jumlah_tampil);
        $this->assertSame('2027-01-04', $lama->fresh()->terakhir_tampil->format('Y-m-d'));
    }

    public function test_database_kosong_memakai_cadangan(): void
    {
        Http::fake(['zenquotes.io/*' => Http::response(null, 500)]);

        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-02'));
        $this->assertContains($kutipan, MotivasiHarian::CADANGAN);
    }
}
