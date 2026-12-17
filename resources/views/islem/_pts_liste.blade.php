{{-- Satış gruplarından otomatik oluşan PTS Transfer Numaraları --}}
@php($noLar = collect($liste)->pluck('no')->filter()->values())
<div class="card border-success mt-3"><div class="card-header bg-success text-white"><i class="bi bi-send-check me-1"></i>PTS Transfer No</div><div class="card-body">
@foreach($liste as $i => $p)
  <div class="d-flex flex-wrap gap-2 py-1 {{ ! $loop->last ? 'border-bottom' : '' }}">
    <span class="text-muted">PTS {{ $i + 1 }}</span><span>{{ $p['adet'] }} ürün</span>
    @if($p['no'])<b class="font-monospace ms-auto user-select-all">{{ $p['no'] }}</b>@else<span class="text-danger ms-auto">Gönderilemedi: {{ $p['hata'] }}</span>@endif
  </div>
@endforeach
@if($noLar->isNotEmpty())<button type="button" class="btn btn-outline-success btn-sm mt-2" onclick="navigator.clipboard.writeText(@js($noLar->implode(', ')));this.textContent='Kopyalandı'"><i class="bi bi-clipboard me-1"></i>Numaraları kopyala</button>@endif
<div class="small text-muted mt-2">Bu numarayı alıcıya iletin; alıcı Mal Alım için PTS Sorgu ekranında kullanır. Hatalı satırlar PTS'ye dahil edilmemiştir.</div>
</div></div>
