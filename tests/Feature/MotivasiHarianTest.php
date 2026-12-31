<?php

namespace Tests\Feature;

use App\Helpers\MotivasiHarian;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Kutipan motivasi harian pengingat WA: rotasi API/hadist, cache
 * per hari, dan cadangan lokal bila API gagal.
 */
class MotivasiHarianTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_hari_genap_mengambil_dari_api_dan_di_cache(): void
    {
        Http::fake([
            'zenquotes.io/*' => Http::response([
                ['q' => 'Teamwork makes the dream work.', 'a' => 'John C. Maxwell', 'date' => '2027-01-02'],
            ]),
        ]);

        // 2 Januari 2027 = dayOfYear 2 (genap) -> API.
        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-02'));
        $this->assertSame('"Teamwork makes the dream work." - John C. Maxwell', $kutipan);

        // Panggilan kedua memakai cache, API tidak dipanggil lagi.
        MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-02'));
        Http::assertSentCount(1);
    }

    public function test_api_gagal_memakai_cadangan_lokal(): void
    {
        Http::fake(['zenquotes.io/*' => Http::response(null, 500)]);

        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-02'));
        $this->assertContains($kutipan, MotivasiHarian::CADANGAN);
    }

    public function test_hari_ganjil_hadist_tanpa_memanggil_api(): void
    {
        Http::fake();

        // 1 Januari 2027 = dayOfYear 1 (ganjil) -> hadist.
        $kutipan = MotivasiHarian::kutipanHariIni(Carbon::parse('2027-01-01'));
        $this->assertContains($kutipan, MotivasiHarian::HADIST);
        Http::assertNothingSent();
    }
}
