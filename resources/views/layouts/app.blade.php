<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('baslik', 'DepoWork ITS')</title>
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
  /* Renk paleti: Cavamed portalı (beyaz zemin, #555 metin, #428bca mavi) */
  :root { --yan-genislik: 250px; --lacivert: #555555; --lacivert2: #428bca; --vurgu: #3892d4; --acik: #f5f5f5; --cizgi: #e0e0e0; --metin: #555555; --soluk: #888888;
    --bs-primary: #428bca; --bs-primary-rgb: 66,139,202; --bs-link-color: #428bca; --bs-link-hover-color: #2f6da3; --bs-body-color: #555555; --bs-body-font-family: Poppins, "Helvetica Neue", sans-serif;
    --bs-success: #5cb85c; --bs-success-rgb: 92,184,92; --bs-warning: #f0ad4e; --bs-warning-rgb: 240,173,78; --bs-danger: #d9534f; --bs-danger-rgb: 217,83,79; --bs-info: #2aabd2; --bs-info-rgb: 42,171,210; }
  body { background: var(--acik); color: var(--metin); font-family: Poppins, "Helvetica Neue", sans-serif; }
  .btn-primary { --bs-btn-bg: #428bca; --bs-btn-border-color: #357ebd; --bs-btn-hover-bg: #3892d4; --bs-btn-hover-border-color: #2f6da3; --bs-btn-active-bg: #2f6da3; --bs-btn-active-border-color: #285e8e; --bs-btn-disabled-bg: #428bca; --bs-btn-disabled-border-color: #357ebd; }
  .btn-success { --bs-btn-bg: #5cb85c; --bs-btn-border-color: #4cae4c; --bs-btn-hover-bg: #449d44; --bs-btn-hover-border-color: #398439; }
  .btn-warning { --bs-btn-bg: #f0ad4e; --bs-btn-border-color: #eea236; --bs-btn-hover-bg: #ec971f; --bs-btn-hover-border-color: #d58512; --bs-btn-color: #fff; --bs-btn-hover-color: #fff; }
  .btn-danger { --bs-btn-bg: #d9534f; --bs-btn-border-color: #d43f3a; --bs-btn-hover-bg: #c9302c; --bs-btn-hover-border-color: #ac2925; }
  .btn-outline-primary { --bs-btn-color: #428bca; --bs-btn-border-color: #428bca; --bs-btn-hover-bg: #428bca; --bs-btn-hover-border-color: #428bca; }
  .bg-primary { background-color: #428bca !important; }
  .text-primary { color: #428bca !important; }
  .yan { width: var(--yan-genislik); background: #fff; color: var(--metin); border-right: 1px solid var(--cizgi); }
  @media (min-width: 992px) {
    .yan { position: fixed; inset: 0 auto 0 0; display: flex !important; flex-direction: column; z-index: 1030; }
    .icerik-alan { margin-left: var(--yan-genislik); }
  }
  .yan .offcanvas-body { display: flex; flex-direction: column; padding: 0; overflow: hidden; }
  .yan-marka { display: flex; align-items: center; gap: .6rem; padding: 1.1rem 1.25rem; font-weight: 700; font-size: 1.1rem; color: var(--metin); text-decoration: none; border-bottom: 1px solid var(--cizgi); }
  .yan-marka .nokta { color: var(--lacivert2); }
  .yan-marka small { display: block; font-weight: 400; font-size: .7rem; color: var(--soluk); letter-spacing: .02em; }
  .yan-menu { flex: 1; overflow-y: auto; padding: .75rem .65rem; scrollbar-width: thin; scrollbar-color: #ccc transparent; }
  .yan-bolum { font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; color: var(--soluk); padding: .6rem .75rem .3rem; }
  .yan-link, .yan-grup { display: flex; align-items: center; gap: .7rem; width: 100%; padding: .55rem .8rem; border: 0; background: transparent; color: var(--metin); font-weight: 500; border-radius: .35rem; text-decoration: none; text-align: left; transition: background .15s, color .15s; }
  .yan-link:hover, .yan-grup:hover { background: var(--acik); color: var(--lacivert2); }
  .yan-link i, .yan-grup > i:first-child { font-size: 1.05rem; width: 1.2rem; text-align: center; color: var(--soluk); }
  .yan-link:hover i, .yan-grup:hover > i:first-child { color: var(--lacivert2); }
  .yan-link.aktif, .yan-grup.aktif { background: var(--lacivert2); color: #fff; }
  .yan-link.aktif i, .yan-grup.aktif > i:first-child { color: #fff; }
  .yan-grup .ok { margin-left: auto; font-size: .75rem; transition: transform .3s; }
  .yan-grup:not(.collapsed) .ok { transform: rotate(180deg); }
  .yan-alt { list-style: none; margin: .15rem 0 .35rem 1.15rem; padding: 0 0 0 .85rem; border-left: 1px solid var(--cizgi); }
  .yan-alt .yan-link { font-size: .88rem; padding: .4rem .7rem; font-weight: 400; }
  .yan-alt .yan-link i { font-size: .9rem; }
  .yan-alt .yan-link.aktif { background: #e9f1f9; color: var(--lacivert2); font-weight: 600; }
  .yan-alt .yan-link.aktif i { color: var(--lacivert2); }
  .yan-alt-sarmal.collapsing { transition: height .35s ease; }
  .yan-kullanici { border-top: 1px solid var(--cizgi); padding: .75rem .65rem; background: var(--acik); }
  .yan-kullanici .kim { padding: .25rem .8rem .6rem; font-size: .85rem; color: var(--metin); }
  .yan-kullanici .kim .firma { color: var(--soluk); font-size: .75rem; display: block; }
  html, body { min-height: 100%; }
  .icerik-alan, .icerik-kap { min-height: 100vh; display: flex; flex-direction: column; }
  .icerik-alan > main, .icerik-kap > main { flex: 1 0 auto; width: 100%; }
  .alt-bilgi { border-top: 1px solid var(--cizgi); background: #fff; color: var(--soluk); font-size: .8rem; padding: .8rem 1rem; display: flex; flex-wrap: wrap; gap: .4rem 1.5rem; justify-content: space-between; }
  .ust-serit { background: #fff; border-bottom: 1px solid var(--cizgi); }
  main .card, main .table { box-shadow: none; }
  main .card { border-color: var(--cizgi); }
  main h4 { font-weight: 600; color: var(--metin); margin-bottom: 1rem; }
  .hizli { display: flex; gap: .9rem; align-items: center; padding: 1rem 1.1rem; background: #fff; border: 1px solid var(--cizgi); border-radius: .5rem; text-decoration: none; color: var(--metin); height: 100%; transition: border-color .15s, box-shadow .15s; }
  .hizli:hover { box-shadow: 0 2px 8px rgba(0,0,0,.08); border-color: var(--lacivert2); color: var(--metin); }
  .hizli .ikon { width: 2.8rem; height: 2.8rem; flex: none; display: grid; place-items: center; border-radius: .5rem; background: #e9f1f9; color: var(--lacivert2); font-size: 1.35rem; }
  .hizli small { display: block; color: var(--soluk); font-weight: 400; }
  .hizli strong { display: block; }
</style>
</head>
<body>
@php
  $u = auth()->user();
  $menu = null;
  if ($u && ! $u->superAdminMi()) {
    $menu = [
      ['Ana Sayfa', 'bi-house-door', 'home', []],
      ...(($u->tenant?->bildirimYapabilir() ?? true) ? [['Alım', 'bi-box-arrow-in-down', null, [
        ['PTS Sorgu', 'bi-search', route('pts'), ['pts', 'pts.paket', 'pts.excel', 'pts.yukle', 'pts.al', 'pts.mal-alim', 'pts.dogrula']],
        ['Mal Kabul', 'bi-check2-square', route('islem', 'kabul'), ['islem:kabul']],
        ['Manuel Ekle', 'bi-plus-square', route('manuel.ekle'), ['manuel.*']],
      ]]] : []),
      ...(($u->tenant?->bildirimYapabilir() ?? true) ? [['Satış & Çıkış', 'bi-box-arrow-up', null, [
        ...(($u->tenant?->satisYapabilir() ?? true) ? [
          ['Satış', 'bi-cart-check', route('islem', 'satis'), ['islem:satis']],
          ['Satış İptal', 'bi-cart-x', route('islem', 'satis_iptal'), ['islem:satis_iptal']],
          ['PTS Gönderimleri', 'bi-send', route('pts.gonderimler'), ['pts.gonderimler']],
        ] : []),
        ...(($u->tenant?->devirYapabilir() ?? true) ? [
          ['Mal Devir', 'bi-arrow-left-right', route('islem', 'devir'), ['islem:devir']],
          ['Mal Devir İptal', 'bi-x-circle', route('islem', 'devir_iptal'), ['islem:devir_iptal']],
        ] : []),
        ...(($u->tenant?->ihracatYapabilir() ?? false) ? [
          ['İhracat', 'bi-airplane', route('islem', 'ihracat'), ['islem:ihracat']],
          ['İhracat İptal', 'bi-airplane-engines', route('islem', 'ihracat_iptal'), ['islem:ihracat_iptal']],
        ] : []),
        ...(($u->tenant?->sarfYapabilir() ?? true) ? [
          ['Hastane Sarf', 'bi-hospital', route('islem', 'sarf'), ['islem:sarf']],
          ['Sarf İptal', 'bi-arrow-counterclockwise', route('islem', 'sarf_iptal'), ['islem:sarf_iptal']],
        ] : []),
        ['Ürün İade', 'bi-arrow-return-left', route('islem', 'iade'), ['islem:iade']],
        ['Deaktive', 'bi-slash-circle', route('islem', 'deaktive'), ['islem:deaktive']],
        ['Deaktivasyon İptal', 'bi-check-circle', route('islem', 'deaktive_iptal'), ['islem:deaktive_iptal']],
      ]]] : []),
      ['Stok', 'bi-boxes', null, [
        ['Stok Özeti', 'bi-bar-chart-line', route('stok'), ['stok']],
        ['Barkod Bazlı Stok', 'bi-upc', route('stok.barkod'), ['stok.barkod']],
        ['Stok Listesi (Karekod)', 'bi-upc-scan', route('stok.liste'), ['stok.liste']],
        ...(($u->tenant?->bildirimYapabilir() ?? true) ? [['Stok İçe Aktar (İTS Doğrulamalı)', 'bi-cloud-download', route('stok.ice-aktar'), ['stok.ice-aktar*']]] : []),
        ['Kritik / Miad', 'bi-exclamation-triangle', route('kritik-miad'), ['kritik-miad']],
        ['Karekod Oluşturucu', 'bi-qr-code', route('karekod.olustur'), ['karekod.olustur']],
      ]],
      ['Reyon - Raf', 'bi-grid-3x3-gap', null, [
        ['Reyon - Raf Özeti', 'bi-geo-alt', route('stok.reyon-raf'), ['stok.reyon-raf']],
        ['Red Odası', 'bi-archive', route('stok.red-odasi'), ['stok.red-odasi']],
        ['Karantina Odası', 'bi-shield-exclamation', route('stok.karantina'), ['stok.karantina']],
      ]],
      ['Sorgular', 'bi-patch-question', null, [
        ['Durum Sorgu', 'bi-shield-check', route('durum'), ['durum*']],
        ['Paydaşlar', 'bi-building', route('paydaslar'), ['paydaslar']],
        ['İlaç Fiyat Listesi (TEST)', 'bi-tags', route('ilac-fiyat'), ['ilac-fiyat']],
      ]],
      ['Cari Kartlar', 'bi-person-lines-fill', 'cari.index', []],
      ['Analiz', 'bi-graph-up', 'analiz', []],
    ];
  }
  $aktifMi = function (array $desenler) {
    foreach ($desenler as $d) {
      if (str_starts_with($d, 'islem:')) {
        if (request()->routeIs('islem', 'islem.calistir') && request()->route('tur') === substr($d, 6)) return true;
      } elseif (request()->routeIs($d)) return true;
    }
    return false;
  };
@endphp
@auth
<aside class="yan offcanvas-lg offcanvas-start" tabindex="-1" id="yanMenu" aria-label="Ana menü">
  <div class="offcanvas-body">
    <a class="yan-marka" href="{{ route('home') }}"><i class="bi bi-capsule-pill fs-3"></i><span>DepoWork <span class="nokta">İTS</span><small>İlaç Takip Sistemi Portalı</small></span></a>
    <nav class="yan-menu" id="yanAkordeon">
      @if($menu)
        @foreach($menu as $n => [$ad, $ikon, $rota, $alt])
          @if(! $alt)
            <a class="yan-link {{ request()->routeIs($rota, str_contains($rota, '.') ? explode('.', $rota)[0].'.*' : $rota) ? 'aktif' : '' }}" href="{{ route($rota) }}"><i class="bi {{ $ikon }}"></i>{{ $ad }}</a>
          @else
            @php $grupAktif = collect($alt)->contains(fn ($a) => $aktifMi($a[3])); @endphp
            <button class="yan-grup {{ $grupAktif ? 'aktif' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#grup{{ $n }}" aria-expanded="{{ $grupAktif ? 'true' : 'false' }}"><i class="bi {{ $ikon }}"></i>{{ $ad }}<i class="bi bi-chevron-down ok"></i></button>
            <div class="collapse yan-alt-sarmal {{ $grupAktif ? 'show' : '' }}" id="grup{{ $n }}" data-bs-parent="#yanAkordeon">
              <ul class="yan-alt">
                @foreach($alt as [$altAd, $altIkon, $url, $desen])
                  <li><a class="yan-link {{ $aktifMi($desen) ? 'aktif' : '' }}" href="{{ $url }}"><i class="bi {{ $altIkon }}"></i>{{ $altAd }}</a></li>
                @endforeach
              </ul>
            </div>
          @endif
        @endforeach
        <div class="yan-bolum">Hesap</div>
        <a class="yan-link {{ request()->routeIs('ayarlar.its') ? 'aktif' : '' }}" href="{{ route('ayarlar.its') }}"><i class="bi bi-plug"></i>İTS Bağlantısı</a>
      @else
        @php $yeniTalep = \Illuminate\Support\Facades\Schema::hasTable('destek_talepleri') ? \App\Models\DestekTalebi::where('durum', 'yeni')->count() : 0; @endphp
        <a class="yan-link {{ request()->routeIs('admin.tenants.*', 'admin.kullanici.*') ? 'aktif' : '' }}" href="{{ route('admin.tenants.index') }}"><i class="bi bi-people"></i>Müşteriler</a>
        <a class="yan-link {{ request()->routeIs('admin.ilac-recete*') ? 'aktif' : '' }}" href="{{ route('admin.ilac-recete') }}"><i class="bi bi-capsule"></i>İlaç Reçete Listesi</a>
        <a class="yan-link {{ request()->routeIs('admin.ilac-fiyat*') ? 'aktif' : '' }}" href="{{ route('admin.ilac-fiyat') }}"><i class="bi bi-tags"></i>İlaç Fiyat Listesi (TEST)</a>
        <a class="yan-link {{ request()->routeIs('admin.yoneticiler*') ? 'aktif' : '' }}" href="{{ route('admin.yoneticiler') }}"><i class="bi bi-shield-lock"></i>Kullanıcılar</a>
        <a class="yan-link {{ request()->routeIs('admin.talepler*') ? 'aktif' : '' }}" href="{{ route('admin.talepler') }}"><i class="bi bi-life-preserver"></i>Destek Talepleri @if($yeniTalep)<span class="badge text-bg-warning ms-auto">{{ $yeniTalep }}</span>@endif</a>
        <a class="yan-link {{ request()->routeIs('admin.paydas-degisimleri') ? 'aktif' : '' }}" href="{{ route('admin.paydas-degisimleri') }}"><i class="bi bi-bell"></i>Paydaş Değişimleri</a>
        <a class="yan-link {{ request()->routeIs('admin.mail-ayarlari*') ? 'aktif' : '' }}" href="{{ route('admin.mail-ayarlari') }}"><i class="bi bi-envelope-at"></i>Mail Ayarları</a>
        <a class="yan-link {{ request()->routeIs('admin.giris-kayitlari') ? 'aktif' : '' }}" href="{{ route('admin.giris-kayitlari') }}"><i class="bi bi-clock-history"></i>Giriş Kayıtları</a>
      @endif
      <a class="yan-link {{ request()->routeIs('kilavuz') ? 'aktif' : '' }}" href="{{ route('kilavuz') }}"><i class="bi bi-book"></i>Kullanım Kılavuzu</a>
      <a class="yan-link {{ request()->routeIs('sifre') ? 'aktif' : '' }}" href="{{ route('sifre') }}"><i class="bi bi-key"></i>Şifre Değiştir</a>
    </nav>
    <div class="yan-kullanici">
      <div class="kim"><i class="bi bi-person-circle me-1"></i><strong>{{ $u->name }}</strong>@if($u->tenant)<span class="firma">{{ $u->tenant->unvan }}</span>@endif</div>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="yan-link"><i class="bi bi-box-arrow-right"></i>Çıkış Yap</button></form>
    </div>
  </div>
</aside>
<div class="icerik-alan">
@if(session('musteri_gozu_yonetici_id'))
<div class="bg-warning-subtle border-bottom border-warning py-2 px-3 d-flex flex-wrap gap-2 justify-content-between align-items-center" style="position:sticky;top:0;z-index:1040">
  <span><i class="bi bi-eye-fill me-1"></i><strong>Müşteri gözü:</strong> {{ auth()->user()->tenant?->unvan }} ekranını görüntülüyorsunuz. Salt okunur, hiçbir işlem yapılmaz.</span>
  <form method="post" action="{{ route('musteri-gozu.bitir') }}">@csrf<button class="btn btn-sm btn-dark"><i class="bi bi-box-arrow-left me-1"></i>Yönetici görünümüne dön</button></form>
</div>
@endif
  <div class="ust-serit d-lg-none d-flex align-items-center gap-2 px-3 py-2 sticky-top">
    <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#yanMenu" aria-controls="yanMenu" aria-label="Menüyü aç"><i class="bi bi-list fs-5"></i></button>
    <strong class="text-dark"><i class="bi bi-capsule-pill me-1"></i>DepoWork İTS</strong>
  </div>
@else
<div class="ust-serit px-3 py-3 text-center"><strong style="color:var(--lacivert)"><i class="bi bi-capsule-pill me-1"></i>DepoWork İTS</strong></div>
<div class="icerik-kap">
@endauth
<main class="container-xl py-4">
  @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
  @if(session('hata'))<div class="alert alert-danger">{{ session('hata') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
  @yield('icerik')
</main>
<footer class="alt-bilgi">
  <span>&copy; {{ now()->year }} {{ config('its.firma') }}</span>
  <span>DepoWork İTS &middot; Sürüm {{ config('its.surum') }}</span>
</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
