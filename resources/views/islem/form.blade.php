@extends('layouts.app')
@section('baslik', $baslik)
@section('icerik')
<h4>{{ $baslik }}</h4>
@if($tur === 'deaktive_iptal')<div class="alert alert-info small">Deaktive edilmiş ürünleri geri stoğa alır. Deaktivasyonda kullandığınız <b>sebebi</b> seçin. Kılavuz bu servisi eczaneler için tanımlar; depo hesabınızda İTS reddederse sonuç ekranında İTS'in hata mesajı görünür.</div>@endif
@if($tur === 'ihracat')<div class="alert alert-info small">İhracat bildirimi yalnızca <b>ihracat yetkisi olan paydaşlar</b> (depo, üretici, ihracatçı, ihracata yetkili firma) içindir. Ürünler İTS'te sistemden çıkarılır; <b>alıcı bilgisi</b> (en fazla 100 karakter) zorunludur. Hata yaptıysanız sonuç ekranındaki <b>İhracatı geri al</b> butonunu ya da <a href="{{ route('islem', 'ihracat_iptal') }}">İhracat İptal</a> ekranını kullanın.</div>@endif
@if($tur === 'ihracat_iptal')<div class="alert alert-info small">Daha önce bildirdiğiniz ihracatı iptal eder; ürünler tekrar stoğunuza döner. İTS iptali reddederse sonuç ekranında İTS'in hata mesajı görünür.</div>@endif
@if($tur === 'devir')<div class="alert alert-info small">Mal Devir yalnızca <b>aynı role sahip</b> paydaşlar arasında yapılabilir (depo → depo). Hata yaptıysanız <b>Mal Devir İptal</b> kullanın. Karşı paydaşın aktif olup olmadığını <b>Sorgular → Paydaşlar</b> ekranından kontrol edebilirsiniz.</div>@endif
@if($tur === 'satis')<div class="alert alert-info small">Satış bildirimi sonrası ürünler alıcıya hemen geçmez; alıcı kendi <b>Mal Alım</b> bildirimini yapana kadar arada bekler. Hata yaptıysanız sonuç ekranındaki <b>Satışı geri al</b> butonunu ya da daha önceki satışlar için <a href="{{ route('islem', 'satis_iptal') }}">Satış İptal</a> ekranını kullanın.</div>@endif
@if(session('pts_no'))<div class="alert alert-success"><i class="bi bi-send-check me-1"></i>PTS gönderildi. <b>PTS Transfer No: <span class="font-monospace fs-5" id="ptsNo">{{ session('pts_no') }}</span></b> <small class="text-muted">({{ session('pts_ozet') }})</small></div>@endif
<form method="post" action="{{ route('islem.calistir', $tur) }}" class="mb-4" id="islemForm">@csrf
  <label class="form-label">Karekodlar (her satıra bir ürün; okuyucu ile okutun)</label>
  <textarea name="kodlar" rows="8" class="form-control font-monospace" autofocus>{{ old('kodlar') }}</textarea>
  @if($tur === 'kabul' && \App\Models\StokKalemi::lokasyonVar())
  <div class="mt-2 col-md-6"><input name="lokasyon" value="{{ old('lokasyon') }}" list="lokOneri" class="form-control" placeholder="Lokasyon: reyon / raf (isteğe bağlı, örn. Reyon A Raf 3)" maxlength="80"><datalist id="lokOneri">@foreach(\App\Models\StokKalemi::lokasyonlar(auth()->user()->tenant_id) as $l)<option value="{{ $l }}">@endforeach</datalist><div class="form-text">Bu ekranda okutulan tüm ürünler bu lokasyona yazılır. SKT'si geçen ürünler otomatik Red Odası'na alınır.</div></div>
  @endif
  @if(in_array($tur, ['iade', 'satis', 'devir']))
  <div class="mt-2 col-md-6">@include('cari._secici', ['hedef' => 'karsi_gln_input'])<input id="karsi_gln_input" name="karsi_gln" value="{{ old('karsi_gln') }}" class="form-control" placeholder="{{ $tur === 'satis' ? 'Satış yapılan paydaşın GLN\'i (13 hane)' : ($tur === 'devir' ? 'Devir yapılan paydaşın GLN\'i (13 hane)' : 'İade edilen paydaşın GLN\'i (13 hane)') }}" maxlength="13" required></div>
  @endif
  @if($tur === 'ihracat')
  <div class="mt-2 col-md-8"><input name="aciklama" value="{{ old('aciklama') }}" class="form-control" placeholder="İhracat alıcı bilgisi (zorunlu, en fazla 100 karakter)" maxlength="100" required></div>
  @endif
  @if(in_array($tur, ['deaktive', 'deaktive_iptal']))
  <div class="row g-2 mt-2">
    <div class="col-md-4"><select name="sebep" class="form-select" required>
      <option value="">Sebep seçin</option>
      @foreach($sebepler as $k => $ad)<option value="{{ $k }}">{{ $k }} - {{ $ad }}</option>@endforeach
    </select></div>
    <div class="col-md-8"><input name="aciklama" class="form-control" placeholder="Açıklama (isteğe bağlı)" maxlength="255"></div>
  </div>
  @endif
  <button class="btn btn-primary mt-3" id="gonderBtn">Gönder</button>
  @if($tur === 'satis')<button type="submit" formaction="{{ route('satis.pts') }}" class="btn btn-success mt-3 ms-1" id="ptsGonderBtn" title="İTS satış bildirimi YAPMAZ; tüm karekodları tek PTS paketi olarak alıcı GLN'e gönderir ve PTS Transfer No gösterir"><i class="bi bi-send me-1"></i>PTS oluştur (bildirim yok)</button>@endif
</form>
@include('islem._ilerleme')
<script>
(function(){
 const sarf=@json(in_array($tur, ['sarf', 'sarf_iptal'])),GRUP=sarf?500:(@json($tur==='satis')?1000:50),form=document.getElementById('islemForm');
 form.addEventListener('submit',function(e){
  if(e.submitter&&e.submitter.id==='ptsGonderBtn'){
   const n=form.kodlar.value.split(/\r\n|\r|\n/).map(x=>x.trim()).filter(Boolean).length;
   if(!n){e.preventDefault();alert('Önce karekod girin.');return}
   if(!confirm('İTS satış bildirimi YAPILMAYACAK. '+n+' ürün tek bir PTS paketi olarak alıcı GLN\'e gönderilecek. Onaylıyor musunuz?'))e.preventDefault();
   return;
  }
  e.preventDefault();
  const satirlar=form.kodlar.value.split(/\r\n|\r|\n/).map(x=>x.trim()).filter(Boolean);
  if(!satirlar.length){alert('Önce karekod girin.');return}
  const gruplar=[];for(let i=0;i<satirlar.length;i+=GRUP)gruplar.push(satirlar.slice(i,i+GRUP));
  if(!confirm(satirlar.length+' ürün için bildirim İTS\'e gönderilecek'+(gruplar.length>1?' ('+gruplar.length+' grup halinde)':'')+'. Onaylıyor musunuz?'))return;
  topluBildirim({adetler:gruplar.map(g=>g.length),ad:@json($baslik),btn:document.getElementById('gonderBtn'),
   sonucUrl:@json(route('islem.sonuc', $tur)),karsiGln:form.karsi_gln?form.karsi_gln.value:'',
   istek:(i,id)=>{const fd=new FormData(form);fd.set('kodlar',gruplar[i].join('\n'));fd.set('toplu_id',id);
    return fetch(form.action,{method:'POST',headers:{'Accept':'application/json'},body:fd})}});
 });
})();
</script>
@isset($sonuc)
@php
  $tumSatirlar = collect($sonuc['satirlar'])->sortBy(fn ($x) => $x['durum'] === 'tamam' ? 1 : 0)->values();
  $hataSayi = $tumSatirlar->where('durum', '!=', 'tamam')->count();
  $okSayi = $tumSatirlar->count() - $hataSayi;
@endphp
<div class="card"><div class="card-header d-flex flex-wrap align-items-center gap-2">
  <span class="fw-semibold">Sonuç</span>@if($sonuc['bildirim'])<small class="text-muted">Bildirim No: {{ $sonuc['bildirim'] }}</small>@endif
  <span class="badge text-bg-success">{{ $okSayi }} başarılı</span>@if($hataSayi)<span class="badge text-bg-danger">{{ $hataSayi }} başarısız</span>@endif
  <form method="post" action="{{ route('islem.sonuc-excel') }}" class="ms-auto">@csrf
    <input type="hidden" name="veri" value="{{ json_encode($sonuc['satirlar'], JSON_UNESCAPED_UNICODE) }}"><input type="hidden" name="baslik" value="{{ $baslik }}">
    <button class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button></form>
</div>
@if($hataSayi)<div class="alert alert-danger rounded-0 mb-0 py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><b>{{ $hataSayi }} ürün için bildirim yapılamadı.</b> Başarısız satırlar aşağıda en üstte listelenmiştir.</div>@endif
@php
  $geriAlinabilir = in_array($tur, ['satis', 'devir', 'ihracat'], true);
  $iptalTuru = $tur.'_iptal';
  $geriAd = ['satis' => ['satışı', 'satışını', 'Satışı geri al'], 'devir' => ['devri', 'devrini', 'Devri geri al'], 'ihracat' => ['ihracatı', 'ihracatını', 'İhracatı geri al']][$tur] ?? ['', '', '']; 
  $ilacAdlari = \App\Support\IlacAdlari::harita();
  $basarili = collect($sonuc['satirlar'])->where('durum', 'tamam')->pluck('kod')->values();
  $receteler = \App\Models\IlacRecete::tipler($tumSatirlar->map(fn ($x) => \App\Support\IlacAdlari::gtinBul($x['kod'])));
@endphp
<table class="table table-sm mb-0 align-middle">
@foreach($tumSatirlar as $s)
<tr class="{{ $s['durum'] === 'tamam' ? 'table-success' : 'table-danger' }}"><td class="font-monospace small">{{ \Illuminate\Support\Str::limit(\App\Support\IlacAdlari::parantezsiz($s['kod']), 60) }}</td><td>{{ $ilacAdlari[\App\Support\IlacAdlari::gtinBul($s['kod'])] ?? '—' }}</td><td>{!! \App\Models\IlacRecete::rozet($receteler[\App\Support\IlacAdlari::gtinBul($s['kod'])] ?? null) !!}</td><td>{{ $s['durum'] === 'tamam' ? 'Başarılı' : $s['mesaj'] }}</td>
@if($geriAlinabilir)<td class="text-end">@if($s['durum'] === 'tamam')
  <form method="post" action="{{ route('islem.calistir', $iptalTuru) }}" onsubmit="return confirm('Bu ürünün {{ $geriAd[0] }} İTS\'te iptal edilecek. Emin misiniz?')">@csrf<input type="hidden" name="kodlar" value="{{ $s['kod'] }}"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ $geriAd[2] }}</button></form>
@endif</td>@endif
</tr>
@endforeach
</table></div>
@if($geriAlinabilir && $basarili->count() > 1)
<form method="post" action="{{ route('islem.calistir', $iptalTuru) }}" class="mt-3" onsubmit="return confirm('Başarılı {{ $basarili->count() }} ürünün {{ $geriAd[0] }} İTS\'te iptal edilecek. Emin misiniz?')">@csrf<input type="hidden" name="kodlar" value="{{ $basarili->implode("\n") }}"><button class="btn btn-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Başarılı {{ $basarili->count() }} ürünün {{ $geriAd[1] }} geri al</button></form>
@endif
@if($geriAlinabilir && $basarili->isNotEmpty())<div class="small text-muted mt-2">@if($tur === 'ihracat')İTS iptali reddederse hata mesajı sonuç ekranında görünür.@else Geri alma yalnızca alıcı henüz Mal Alım bildirimi yapmadıysa mümkündür; aksi hâlde İTS reddeder ve hata mesajı sonuç ekranında görünür.@endif</div>@endif
@if($tur === 'satis' && isset($sonuc))
@if(! empty($sonuc['pts_liste']))
@include('islem._pts_liste', ['liste' => $sonuc['pts_liste']])
@elseif(isset($ptsGonderim) && $ptsGonderim)
<div class="card border-primary mt-3"><div class="card-header bg-primary text-white"><i class="bi bi-send me-1"></i>PTS verisi gönderimi</div>
<div class="card-body">
  <p class="mb-2">Satış bildirimi @if(collect($sonuc['satirlar'])->contains('durum', 'hata'))<b>kısmen başarılı</b> (hatalı satırlar PTS'ye dahil değildir) @else<b>tamamen başarılı</b> @endif(Bildirim No: {{ $ptsGonderim->bildirim_id ?? '—' }}). Alıcının Mal Alım yapabilmesi için <b>{{ $ptsGonderim->adet }} ürünün</b> PTS verisini <b class="font-monospace">{{ $ptsGonderim->alici_gln }}</b> GLN'li paydaşa göndermek ister misiniz?</p>
  @if(! $ptsAcik)<div class="alert alert-warning small mb-2">PTS paket gönderimi bu ortamda henüz etkinleştirilmedi. Kayıt <a href="{{ route('pts.gonderimler') }}">PTS Gönderimleri</a> ekranında bekletilir; etkinleştirildiğinde oradan gönderebilirsiniz.</div>@endif
  <form method="post" action="{{ route('pts.gonder', $ptsGonderim) }}">@csrf
    <div class="col-md-5 mb-3"><label class="form-label small mb-1">İrsaliye / belge no (isteğe bağlı)</label><input name="belge_no" maxlength="30" class="form-control form-control-sm" placeholder="Boş bırakılırsa otomatik üretilir"></div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="onay" value="1" id="ptsOnay" required><label class="form-check-label" for="ptsOnay">Ürün listesini ve alıcı GLN'ini kontrol ettim; PTS verisinin alıcıya gönderilmesini onaylıyorum.</label></div>
    <button class="btn btn-primary" @disabled(! $ptsAcik)><i class="bi bi-send me-1"></i>PTS verisini gönder</button>
  </form>
  <form method="post" action="{{ route('pts.vazgec', $ptsGonderim) }}" class="d-inline">@csrf<button class="btn btn-link text-muted px-0 mt-2">Şimdi gönderme</button></form>
  <div class="small text-muted mt-1">Satışı geri alırsanız bekleyen PTS kaydından ilgili ürünler otomatik çıkarılır. Gönderim yalnızca bir kez yapılır.</div>
</div></div>
@elseif(collect($sonuc['satirlar'])->contains('durum', 'hata'))
<div class="alert alert-secondary small mt-3">Başarılı satır olmadığı için PTS gönderimi hazırlanmadı. PTS verisi yalnızca İTS'te satışı başarılı olan ürünler için hazırlanır.</div>
@endif
@endif
@if(isset($geri))<a href="{{ $geri }}" class="btn btn-outline-secondary mt-3">Stok listesine dön</a>@endif
@endisset
@if($tur === 'satis')
@php($sonSatislar = \App\Models\PtsGonderim::sonSatislar(auth()->user()->tenant_id))
<div class="card mt-4"><div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i>Satış bildirimi yapılanlar <small class="text-muted fw-normal">(son {{ $sonSatislar->count() }} kayıt)</small></div>
@if($sonSatislar->isEmpty())<div class="card-body text-muted small">Henüz satış kaydı yok.</div>
@else<div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
<thead><tr><th>Tarih</th><th>Alıcı</th><th class="text-end">Ürün</th><th>Bildirim No</th><th>PTS Transfer No</th><th>Durum</th></tr></thead>
@foreach($sonSatislar as $g)
<tr><td class="small">{{ $g->created_at?->format('d.m.Y H:i') }}</td>
<td><span class="font-monospace small">{{ $g->alici_gln }}</span>@if($g->alici_unvan)<br><small class="text-muted">{{ $g->alici_unvan }}</small>@endif</td>
<td class="text-end">{{ $g->adet }}</td><td class="font-monospace small">{{ $g->bildirim_id }}</td>
<td>@if($g->transfer_id)<b class="font-monospace user-select-all">{{ $g->transfer_id }}</b>@else<span class="text-muted">—</span>@endif</td>
<td>@switch($g->durum)@case('gonderildi')<span class="badge text-bg-success">PTS gönderildi</span>@break @case('hata')<span class="badge text-bg-danger" title="{{ $g->hata }}">PTS hatası</span>@break @case('vazgecildi')<span class="badge text-bg-secondary">PTS gönderilmedi</span>@break @default<span class="badge text-bg-warning">PTS bekliyor</span>@endswitch</td></tr>
@endforeach
</table></div>@endif</div>
@endif
@endsection
