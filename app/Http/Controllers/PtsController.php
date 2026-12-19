<?php

namespace App\Http\Controllers;

use App\Services\Its\ItsClient;
use Illuminate\Http\Request;
use App\Models\PtsPaketi;
use App\Services\StokServisi;
use App\Support\PtsXmlParser;
use Illuminate\Support\Carbon;

class PtsController extends Controller
{
    public function index(Request $request, ItsClient $its)
    {
        $v = $request->validate([
            'baslangic' => 'nullable|date',
            'bitis' => 'nullable|date|after_or_equal:baslangic',
            'kaynak_gln' => 'nullable|digits:13',
            'sadece_alinmayan' => 'nullable|boolean',
        ]);

        // Kullanıcı paketten geri döndüğünde aynı sorgu ekranı korunur; "Temizle" ile sıfırlanır.
        if ($request->boolean('temizle')) {
            $request->session()->forget('pts_sorgu');

            return redirect()->route('pts');
        }
        if ($request->hasAny(['baslangic', 'bitis'])) {
            $request->session()->put('pts_sorgu', $request->only(['baslangic', 'bitis', 'kaynak_gln', 'sadece_alinmayan']));
        } elseif (! $request->query() && ($kayitli = $request->session()->get('pts_sorgu'))) {
            return redirect()->route('pts', $kayitli);
        }

        $sonuc = null;
        $hata = null;
        if ($request->hasAny(['baslangic', 'bitis'])) {
            if (empty($v['baslangic']) || empty($v['bitis'])) {
                $hata = 'Başlangıç ve bitiş tarihini birlikte girin.';
            } elseif (Carbon::parse($v['baslangic'])->diffInDays(Carbon::parse($v['bitis'])) > 31) {
                $hata = 'Tarih aralığı en fazla 31 gün olabilir (İTS kuralı).';
            } else {
                try {
                    $sonuc = $its->ptsSorgula($request->user()->tenant, $v['baslangic'], $v['bitis'], (bool) ($v['sadece_alinmayan'] ?? false), $v['kaynak_gln'] ?? null);
                } catch (\Throwable $e) {
                    $hata = $e->getMessage();
                }
            }
        }

        if (is_array($sonuc) && $request->boolean('excel')) {
            return \App\Support\XlsxYazici::indir('pts-sorgu-'.now()->format('Ymd-His').'.xlsx',
                ['Transfer No', 'Gönderen GLN', 'Alıcı GLN', 'Tarih', 'Durum'],
                array_map(fn ($r) => [$r['transferId'], $r['gonderen'], $r['alici'], $r['tarih'] ? Carbon::parse($r['tarih'])->format('d.m.Y H:i') : '', $r['alindi'] === null ? '' : ($r['alindi'] ? 'Alındı' : 'Alınmadı')], $sonuc),
                'PTS');
        }

        // Gönderen GLN cari değilse, kimin olduğu İTS paydaş listesinden bulunur (kırmızı gösterilir).
        $paydasAdlari = [];
        if (is_array($sonuc) && $sonuc) {
            $cariler = \App\Models\Cari::adlar($request->user()->tenant_id);
            $cariDegil = array_values(array_diff(array_unique(array_column($sonuc, 'gonderen')), array_keys($cariler)));
            $paydasAdlari = \App\Support\PaydasAdi::coz($cariDegil, $request->user()->tenant, $its);
        }

        // Daha önce mal alımı yapılmış / başlanmış paketler işaretlenir.
        $paketDurum = [];
        if (is_array($sonuc) && $sonuc) {
            $paketDurum = PtsPaketi::where('tenant_id', $request->user()->tenant_id)
                ->whereIn('transfer_id', array_column($sonuc, 'transferId'))
                ->get(['id', 'transfer_id', 'durum', 'ilerleme', 'updated_at'])->keyBy('transfer_id')->all();
        }

        return view('pts.index', ['sonuc' => $sonuc, 'hata' => $hata, 'paydasAdlari' => $paydasAdlari, 'paketDurum' => $paketDurum]);
    }

    /** Paketi İTS'ten indirir, saklar ve önizlemeye yönlendirir (kılavuz §43; mal kabul sayılmaz). */
    public function al(Request $request, ItsClient $its)
    {
        $v = $request->validate(['transfer_id' => 'required|digits_between:1,20']);
        try {
            $paket = $this->paketiIndir($request, $its, $v['transfer_id']);
        } catch (\Throwable $e) {
            return redirect()->route('pts')->withErrors(['pts' => $e->getMessage()]);
        }

        $cariMesaj = $this->cariyeEkle($request, $its, $paket);

        return redirect()->route('pts.paket', $paket)->with($cariMesaj ? ['ok' => $cariMesaj] : []);
    }

    /** Gönderen firma cari değilse İTS paydaş listesinden bulup cariye ekler; hata olursa paket alma etkilenmez. */
    private function cariyeEkle(Request $request, ItsClient $its, PtsPaketi $paket): ?string
    {
        $gln = $paket->kaynak_gln;
        if (! $gln) {
            return null;
        }
        try {
            $tid = $request->user()->tenant_id;
            if (\App\Models\Cari::where(['tenant_id' => $tid, 'gln' => $gln])->exists()) {
                return null;
            }
            $f = \App\Support\PaydasAdi::coz([$gln], $request->user()->tenant, $its)[$gln] ?? null;
            if (! $f) {
                return null;
            }
            $cari = \App\Models\Cari::create(['tenant_id' => $tid, 'user_id' => $request->user()->id, 'gln' => $gln,
                'unvan' => $f['unvan'], 'tip' => array_key_exists($f['tip'], PaydasController::TIPLER) ? $f['tip'] : null, 'aktif' => true]);
            \App\Models\AuditLog::kaydet('cari_ekle', ['cari' => $cari->id, 'gln' => $gln, 'kaynak' => 'pts']);
            \App\Models\Cari::onbellekTemizle();

            return $cari->unvan.' cariye otomatik eklendi.';
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Sorgu listesindeki bir paketin kutu (ürün) sayısını döner; paket daha önce indirilmediyse indirip saklar. */
    public function say(Request $request, ItsClient $its)
    {
        $v = $request->validate(['transfer_id' => 'required|digits_between:1,20']);
        set_time_limit(120);
        $paket = PtsPaketi::where(['tenant_id' => $request->user()->tenant_id, 'transfer_id' => $v['transfer_id']])->first();
        try {
            $paket ??= $this->paketiIndir($request, $its, $v['transfer_id']);
        } catch (\Throwable $e) {
            return response()->json(['mesaj' => $e->getMessage()], 500);
        }

        return response()->json(['transfer_id' => $v['transfer_id'], 'adet' => (int) $paket->urun_sayisi]);
    }

    private function paketiIndir(Request $request, ItsClient $its, string $transferId): PtsPaketi
    {
        $tenant = $request->user()->tenant;
        $r = $its->ptsPaketAl($tenant, $transferId);

        $adet = 0; $kaynak = $belge = null;
        foreach ($r['xmller'] as $xml) {
            try {
                $p = PtsXmlParser::parse($xml);
                $adet += count($p['urunler']);
                $kaynak ??= $p['kaynak'];
                $belge ??= $p['belge'];
            } catch (\InvalidArgumentException) {
                // önizlemede hata olarak gösterilir
            }
        }

        return PtsPaketi::updateOrCreate(
            ['tenant_id' => $tenant->id, 'transfer_id' => $transferId],
            ['kaynak_gln' => $kaynak && preg_match('/^\d{13}$/', $kaynak) ? $kaynak : null, 'belge_no' => $belge ? mb_substr($belge, 0, 40) : null,
             'urun_sayisi' => $adet, 'md5_uyumlu' => $r['md5_uyumlu'], 'xml' => json_encode($r['xmller'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]
        );
    }

    /** Elle yüklenen XML/ZIP dosyasını PTS paketi gibi içeri alır (İTS'e hiçbir şey göndermez). */
    public function yukle(Request $request)
    {
        $request->validate(['dosya' => ['required', 'file', 'max:20480', 'extensions:xml,zip']], [
            'dosya.required' => 'Bir XML veya ZIP dosyası seçin.', 'dosya.max' => 'Dosya en fazla 20 MB olabilir.', 'dosya.extensions' => 'Yalnızca .xml veya .zip dosyası yüklenebilir.',
        ]);
        $tenant = $request->user()->tenant;
        $bayt = (string) file_get_contents($request->file('dosya')->getRealPath());

        try {
            $xmller = \App\Support\PtsDosya::xmllerCikar($bayt);
        } catch (\RuntimeException $e) {
            return redirect()->route('pts')->withErrors(['pts' => $e->getMessage()]);
        }

        $adet = 0; $kaynak = $belge = $alici = null; $hatalar = []; $yapi = [];
        foreach ($xmller as $ad => $xml) {
            try {
                $p = PtsXmlParser::parse($xml);
                $adet += count($p['urunler']);
                $kaynak ??= $p['kaynak']; $belge ??= $p['belge']; $alici ??= $p['alici'];
                $yapi = $yapi + $p['yapi'];
            } catch (\InvalidArgumentException $e) {
                $hatalar[] = $ad.': '.$e->getMessage();
            }
        }
        if ($adet === 0) {
            $ipucu = $yapi ? ' Dosyada bulunan etiketler: '.implode(', ', array_slice(array_keys($yapi), 0, 15)).'.' : '';

            return redirect()->route('pts')->withErrors(['pts' => 'Dosyada GTIN ve seri numarası içeren ürün bulunamadı.'.($hatalar ? ' '.implode(' | ', $hatalar) : '').$ipucu]);
        }

        $paket = PtsPaketi::updateOrCreate(
            ['tenant_id' => $tenant->id, 'transfer_id' => 'DOSYA-'.substr(sha1($bayt), 0, 12)],
            ['kaynak_gln' => $kaynak && preg_match('/^\d{13}$/', $kaynak) ? $kaynak : null, 'belge_no' => $belge ? mb_substr($belge, 0, 40) : null,
             'urun_sayisi' => $adet, 'md5_uyumlu' => null, 'xml' => json_encode($xmller, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]
        );

        $uyari = 'Dosyadan '.$adet.' ürün okundu. Bu dosya İTS PTS üzerinden alınmadı; ürünlerin size ait olduğunu Mal Alım sırasında İTS doğrular.';
        if ($alici && preg_match('/^\d{13}$/', $alici) && $alici !== $tenant->gln) {
            $uyari .= ' DİKKAT: dosyadaki alıcı GLN ('.$alici.') sizin GLN\'inizden farklı.';
        }

        return redirect()->route('pts.paket', $paket)->with('ok', $uyari);
    }

    /** Müşterinin kendi PTS Havuzu (Arada Kalanlar) özetini temizler; paketler silinmez, ürünler stoğa alınmaz. */
    public function havuzTemizle(Request $request)
    {
        $tid = $request->user()->tenant_id;
        abort_unless($tid, 403);
        $adet = PtsPaketi::where('tenant_id', $tid)->where('durum', 'indirildi')->update(['durum' => 'sifirlandi']);
        \App\Models\AuditLog::kaydet('pts_havuz_temizle', ['tenant' => $tid, 'paket' => $adet]);

        return back()->with('ok', 'PTS havuzu temizlendi ('.$adet.' paket havuzdan çıkarıldı).');
    }

    public function paket(Request $request, PtsPaketi $paket)
    {
        abort_unless($paket->tenant_id === $request->user()->tenant_id, 404);
        [$urunler, $yapi, $hatalar] = $this->oku($paket);

        return view('pts.paket', ['paket' => $paket, 'urunler' => $urunler, 'yapi' => $yapi, 'hatalar' => $hatalar]);
    }

    /** Paketteki her ürünü (karekod bilgisiyle) Excel'e aktarır. */
    public function excel(Request $request, PtsPaketi $paket)
    {
        abort_unless($paket->tenant_id === $request->user()->tenant_id, 404);
        [$urunler] = $this->oku($paket);

        return \App\Support\XlsxYazici::indir('pts-paket-'.$paket->transfer_id.'.xlsx',
            ['GTIN', 'Seri No', 'Parti', 'SKT', 'Karekod'],
            array_map(fn ($u) => [$u['gtin'], $u['sn'], $u['bn'], $u['xd'], '01'.$u['gtin'].($u['xd'] ? '17'.date('ymd', strtotime($u['xd'])) : '').($u['bn'] ? '10'.$u['bn'] : '').'21'.$u['sn']], $urunler),
            'PTS Paketi');
    }

    /** Her adımda işlenen ürün sayısı; nginx/PHP zaman aşımına takılmamak için Mal Alım parça parça yapılır. */
    private const MAL_ALIM_ADIM = 500;

    /**
     * Mal Alım'ı bir parça işler ve ilerlemeyi JSON döner. Ekran bitene kadar tekrar çağırır.
     * `basla=1` ilerlemeyi sıfırlar; hata olursa aynı parça yeniden denenir.
     */
    public function malAlim(Request $request, PtsPaketi $paket, StokServisi $servis)
    {
        abort_unless($paket->tenant_id === $request->user()->tenant_id, 404);
        set_time_limit(120);

        $kilit = \Illuminate\Support\Facades\Cache::lock('pts-mal-alim-'.$paket->id, 120);
        if (! $kilit->get()) {
            return response()->json(['mesaj' => 'Bu paket için işlem zaten sürüyor.'], 409);
        }
        try {
            [$urunler] = $this->oku($paket);
            $ilerleme = $paket->ilerleme;
            if ($request->boolean('basla') || ! is_array($ilerleme) || ($ilerleme['toplam'] ?? 0) !== count($urunler)) {
                $ilerleme = ['toplam' => count($urunler), 'islenen' => 0, 'basarili' => 0, 'hatali' => 0, 'hatalar' => [], 'bildirim' => null, 'bitti' => false];
            }

            if (! $ilerleme['bitti']) {
                $parca = array_slice($urunler, $ilerleme['islenen'], self::MAL_ALIM_ADIM);
                $kalemler = array_map(fn ($u) => $u + ['kod' => $u['gtin'].' / '.$u['sn']], $parca);
                try {
                    $sonuc = $servis->kalemleriIsle($request->user(), 'kabul', $kalemler);
                } catch (\Throwable $e) {
                    $paket->update(['ilerleme' => $ilerleme]);

                    return response()->json($ilerleme + ['hata' => $e->getMessage()], 500);
                }
                foreach ($sonuc['satirlar'] as $s) {
                    // Daha önce işlenmiş (zaten stokta) ürün tekrar denemede hata sayılmaz.
                    if ($s['durum'] === 'tamam' || ($s['mesaj'] ?? '') === 'Ürün zaten stokta.') {
                        $ilerleme['basarili']++;
                    } else {
                        $ilerleme['hatali']++;
                        if (count($ilerleme['hatalar']) < 200) { $ilerleme['hatalar'][] = ['kod' => $s['kod'], 'mesaj' => $s['mesaj']]; }
                    }
                }
                $ilerleme['bildirim'] = $sonuc['bildirim'] ?? $ilerleme['bildirim'];
                $ilerleme['islenen'] += count($parca);
                $ilerleme['bitti'] = $ilerleme['islenen'] >= $ilerleme['toplam'];
            }

            $paket->ilerleme = $ilerleme;
            if ($ilerleme['bitti'] && $ilerleme['toplam'] > 0 && $ilerleme['hatali'] === 0) {
                $paket->durum = 'mal_alindi';
            }
            $paket->save();
            if ($ilerleme['bitti']) {
                \App\Models\CariHareket::malAlimKaydet($paket, $ilerleme);
            }

            return response()->json($ilerleme);
        } finally {
            $kilit->release();
        }
    }

    /** @return array{0:array,1:array,2:array} ürünler, yapı özeti, okuma hataları */
    private function oku(PtsPaketi $paket): array
    {
        $urunler = []; $yapi = []; $hatalar = [];
        foreach (json_decode($paket->xml, true) ?: [] as $ad => $xml) {
            try {
                $p = PtsXmlParser::parse((string) $xml);
                $urunler = array_merge($urunler, $p['urunler']);
                foreach ($p['yapi'] as $k => $n) { $yapi[$k] = ($yapi[$k] ?? 0) + $n; }
            } catch (\InvalidArgumentException $e) {
                $hatalar[] = $ad.': '.$e->getMessage();
            }
        }

        return [$urunler, $yapi, $hatalar];
    }
}
