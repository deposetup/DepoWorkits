<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IlacRecete;
use App\Support\Gs1Parser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Karekodları çözer; yalnızca ilaç barkodu (GTIN), ilaç adı, parti, SKT (miad) ve seri no döner.
 * Müşteri, stok veya reçete tipi bilgisi dönmez.
 */
class IlacSorguController extends Controller
{
    public function __invoke(Request $request)
    {
        $v = $request->validate([
            'kodlar' => 'required_without:gtinler|array|min:1|max:500', 'kodlar.*' => 'required|string|max:300',
            'gtinler' => 'required_without:kodlar|array|min:1|max:500', 'gtinler.*' => 'required|string|max:20',
        ]);

        $cozulen = [];
        // Yalnızca barkod (GTIN) ile sorgu: 8-14 haneli rakam, 14 haneye soldan sıfırla tamamlanır.
        foreach ($v['gtinler'] ?? [] as $g) {
            $a = IlacRecete::anahtar($g);
            $cozulen[] = ['kod' => $g, 'k' => $a ? ['gtin' => $a, 'seri' => null, 'lot' => null, 'skt' => null] : null, 'hata' => $a ? null : 'Geçersiz GTIN.'];
        }
        foreach ($v['kodlar'] ?? [] as $kod) {
            try {
                $k = Gs1Parser::parse($kod);
                $cozulen[] = ['kod' => $kod, 'k' => $k, 'hata' => $k['gtin'] ? null : 'GTIN (01) bulunamadı.'];
            } catch (InvalidArgumentException $e) {
                $cozulen[] = ['kod' => $kod, 'k' => null, 'hata' => $e->getMessage()];
            }
        }
        $adlar = $this->adlar(collect($cozulen)->pluck('k.gtin')->filter()->unique()->values()->all());

        $sonuclar = [];
        foreach ($cozulen as $c) {
            $gtin = $c['k']['gtin'] ?? null;
            $sonuclar[] = [
                'kod' => $c['kod'],
                'gtin' => $gtin,
                'ad' => $gtin ? ($adlar[IlacRecete::anahtar($gtin)] ?? null) : null,
                'parti' => $c['k']['lot'] ?? null,
                'skt' => $c['k']['skt'] ?? null,
                'seri' => $c['k']['seri'] ?? null,
                'hata' => $c['hata'],
            ];
        }

        return response()->json(['sonuclar' => $sonuclar]);
    }

    /** @return array<string,string> 14 haneli GTIN => ilaç adı (fiyat listesi; yoksa reçete listesi) */
    private function adlar(array $gtinler): array
    {
        $anahtarlar = array_values(array_unique(array_filter(array_map(fn ($g) => IlacRecete::anahtar($g), $gtinler))));
        $adlar = [];
        // Önce İlaç Fiyat Listesi (resmi, geniş liste), bulunamayanlar için Reçete Listesi.
        foreach (['ilac_fiyatlari', 'ilac_receteleri'] as $tablo) {
            if (! $anahtarlar || ! Schema::hasTable($tablo)) {
                continue;
            }
            foreach (array_chunk($anahtarlar, 500) as $parca) {
                foreach (DB::table($tablo)->whereIn('gtin', $parca)->whereNotNull('ad')->pluck('ad', 'gtin') as $g => $ad) {
                    $adlar[$g] ??= $ad;
                }
            }
            $anahtarlar = array_values(array_diff($anahtarlar, array_keys($adlar)));
        }

        return $adlar;
    }
}
