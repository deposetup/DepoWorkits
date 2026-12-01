<?php

namespace Tests\Feature;

use App\Models\IlacRecete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IlacApiTest extends TestCase
{
    use RefreshDatabase;

    private const KOD = '010869961765015317301231'.'10LOT1'."\x1D".'21SN1';

    private function h(string $t = 'gizli-anahtar'): array
    {
        return ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'];
    }

    public function test_anahtar_tanimli_degilse_api_kapali(): void
    {
        config(['its.ilac_api_anahtari' => null]);
        $this->postJson('/api/v1/ilac-sorgu', ['kodlar' => [self::KOD]], $this->h())->assertStatus(503);
    }

    public function test_yanlis_veya_eksik_anahtar_reddedilir(): void
    {
        config(['its.ilac_api_anahtari' => 'gizli-anahtar']);
        $this->postJson('/api/v1/ilac-sorgu', ['kodlar' => [self::KOD]])->assertStatus(401);
        $this->postJson('/api/v1/ilac-sorgu', ['kodlar' => [self::KOD]], $this->h('yanlis'))->assertStatus(401);
    }

    public function test_karekodu_cozer_ad_parti_ve_miad_doner(): void
    {
        config(['its.ilac_api_anahtari' => 'gizli-anahtar']);
        IlacRecete::create(['gtin' => '08699617650153', 'ad' => 'ORNEK ILAC 500 MG', 'recete_tipi' => 'Kırmızı']);
        $r = $this->postJson('/api/v1/ilac-sorgu', ['kodlar' => [self::KOD, 'bozuk-kod']], $this->h())->assertOk();
        $r->assertJsonPath('sonuclar.0.gtin', '08699617650153')->assertJsonPath('sonuclar.0.ad', 'ORNEK ILAC 500 MG')
            ->assertJsonPath('sonuclar.0.parti', 'LOT1')->assertJsonPath('sonuclar.0.skt', '2030-12-31')->assertJsonPath('sonuclar.0.seri', 'SN1')
            ->assertJsonMissingPath('sonuclar.0.recete_tipi');
        $this->assertNotNull($r->json('sonuclar.1.hata'));
        $this->assertStringNotContainsString('Kırmızı', $r->getContent());
    }

    public function test_dogrulama(): void
    {
        config(['its.ilac_api_anahtari' => 'gizli-anahtar']);
        $this->postJson('/api/v1/ilac-sorgu', ['kodlar' => []], $this->h())->assertStatus(422);
        $this->postJson('/api/v1/ilac-sorgu', [], $this->h())->assertStatus(422);
    }

    public function test_gtin_ile_sorgu_ve_fiyat_listesi_adi_oncelikli(): void
    {
        config(['its.ilac_api_anahtari' => 'gizli-anahtar']);
        IlacRecete::create(['gtin' => '08699617650153', 'ad' => 'RECETE ADI', 'recete_tipi' => 'Kırmızı']);
        IlacRecete::create(['gtin' => '08699617650160', 'ad' => 'SADECE RECETEDE', 'recete_tipi' => 'Beyaz']);
        \App\Models\IlacFiyat::create(['gtin' => '08699617650153', 'ad' => 'FIYAT LISTESI ADI']);
        $r = $this->postJson('/api/v1/ilac-sorgu', ['gtinler' => ['8699617650153', '08699617650160', '123', '09999999999999']], $this->h())->assertOk();
        $r->assertJsonPath('sonuclar.0.gtin', '08699617650153')->assertJsonPath('sonuclar.0.ad', 'FIYAT LISTESI ADI')
            ->assertJsonPath('sonuclar.1.ad', 'SADECE RECETEDE')->assertJsonPath('sonuclar.2.hata', 'Geçersiz GTIN.')
            ->assertJsonPath('sonuclar.3.ad', null)->assertJsonPath('sonuclar.3.hata', null);
    }
}
