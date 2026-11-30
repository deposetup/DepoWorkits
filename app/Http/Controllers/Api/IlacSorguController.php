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
        $v = $request->validate(['kodlar' => 'required|array|min:1|max:500', 'kodlar.*' => 'required|string|max:300']);

        $cozulen = [];
        foreach ($v['kodlar'] as $i => $kod) {
            try {
                $k = Gs1Parser::parse($kod);
                $cozulen[$i] = ['kod' => $kod, 'k' => $k, 'hata' => $k['gtin'] ? null : 'GTIN (01) bulunamadı.'];
            } catch (InvalidArgumentException $e) {
                $cozulen[$i] = ['kod' => $kod, 'k' => null, 'hata' => $e->getMessage()];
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

    /** @return array<string,string> 14 haneli GTIN => ilaç adı (reçete listesi; yoksa fiyat listesi) */
    private function adlar(array $gtinler): array
    {
        $anahtarlar = array_values(array_unique(array_filter(array_map(fn ($g) => IlacRecete::anahtar($g), $gtinler))));
        $adlar = [];
        foreach (['ilac_receteleri', 'ilac_fiyatlari'] as $tablo) {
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
