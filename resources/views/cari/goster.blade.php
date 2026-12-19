@extends('layouts.app')
@section('baslik', $cari->unvan)
@section('icerik')
<div class="d-flex align-items-center gap-2 mb-3"><h4 class="mb-0">{{ $cari->unvan }}</h4><a href="{{ route('cari.index') }}" class="btn btn-sm btn-outline-secondary ms-auto">Cari Kartlar</a><a href="{{ route('cari.duzelt', $cari) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Düzelt</a></div>
<div class="card mb-3"><div class="card-body small"><div class="row g-2">
<div class="col-md-3"><span class="text-muted">GLN</span><br><span class="font-monospace">{{ $cari->gln }}</span></div>
<div class="col-md-2"><span class="text-muted">Tip</span><br>{{ $tipler[$cari->tip] ?? '—' }}</div>
<div class="col-md-3"><span class="text-muted">İl / İlçe</span><br>{{ $cari->il ?: '—' }} {{ $cari->ilce ? '/ '.$cari->ilce : '' }}</div>
<div class="col-md-2"><span class="text-muted">Telefon</span><br>{{ $cari->telefon ?: '—' }}</div>
<div class="col-md-2"><span class="text-muted">E-posta</span><br>{{ $cari->eposta ?: '—' }}</div>
</div></div></div>
<div class="card"><div class="card-header fw-semibold"><i class="bi bi-journal-text me-1"></i>Hareketler @if($hareketler)<small class="text-muted fw-normal">({{ $hareketler->total() }} kayıt)</small>@endif</div>
@if(! $hareketler || $hareketler->isEmpty())<div class="card-body text-muted small">Bu cariyle henüz kayıtlı hareket yok. PTS ile yapılan Mal Alım işlemleri burada listelenir.</div>
@else<div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
<thead><tr><th>Tarih</th><th>Tür</th><th>Belge / Transfer No</th><th>Bildirim No</th><th class="text-end">Ürün</th><th class="text-end">Hatalı</th></tr></thead>
@foreach($hareketler as $h)
<tr><td class="small text-nowrap">{{ $h->tarih->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}</td><td>{{ \App\Models\CariHareket::TURLER[$h->tur] ?? $h->tur }}</td>
<td class="small">@if($h->pts_paketi_id)<a href="{{ route('pts.paket', $h->pts_paketi_id) }}">{{ $h->belge_no ?: $h->transfer_id }}</a>@else{{ $h->belge_no ?: $h->transfer_id }}@endif</td>
<td class="font-monospace small">{{ $h->bildirim_id ?: '—' }}</td><td class="text-end">{{ $h->adet }}</td><td class="text-end">@if($h->hatali)<span class="text-danger">{{ $h->hatali }}</span>@else<span class="text-muted">0</span>@endif</td></tr>
@endforeach
</table></div>@endif</div>
@if($hareketler){{ $hareketler->links('pagination::bootstrap-5') }}@endif
@endsection
