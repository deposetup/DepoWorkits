<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Cari ile yapılan stok hareketi kaydı (cari ekstresinin temeli). */
class CariHareket extends Model
{
    protected $table = 'cari_hareketleri';
    protected $guarded = [];

    public const TURLER = ['mal_alim' => 'Mal Alım'];

    protected function casts(): array
    {
        return ['tarih' => 'datetime'];
    }

    public static function tabloVar(): bool
    {
        static $var = null;

        return $var ??= Schema::hasTable('cari_hareketleri');
    }

    /**
     * PTS paketiyle yapılan Mal Alım'ı gönderen cariye yazar. Tekrar denemelerde aynı kayıt güncellenir.
     * Hata, Mal Alım işlemini etkilemez.
     */
    public static function malAlimKaydet(PtsPaketi $paket, array $ilerleme): void
    {
        if (! $paket->kaynak_gln || ! static::tabloVar() || ($ilerleme['basarili'] ?? 0) < 1) {
            return;
        }
        try {
            $cari = Cari::where(['tenant_id' => $paket->tenant_id, 'gln' => $paket->kaynak_gln])->first();
            static::updateOrCreate(
                ['tenant_id' => $paket->tenant_id, 'tur' => 'mal_alim', 'pts_paketi_id' => $paket->id],
                ['cari_id' => $cari?->id, 'gln' => $paket->kaynak_gln, 'transfer_id' => $paket->transfer_id, 'belge_no' => $paket->belge_no,
                 'bildirim_id' => $ilerleme['bildirim'] ?? null, 'adet' => (int) $ilerleme['basarili'], 'hatali' => (int) ($ilerleme['hatali'] ?? 0), 'tarih' => now()]
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
