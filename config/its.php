<?php

return [
    // Sürüm numarası: her yayında burada artırılır (MAJOR.MINOR.PATCH).
    'surum' => '1.18.4',
    'firma' => 'Depo Setup Yazılım ve Danışmanlık Ltd. Şti.',
    'driver' => env('ITS_DRIVER', 'mock'),
    'base_url' => env('ITS_BASE_URL', 'https://itstest2.saglik.gov.tr'), // canlı: https://its2.saglik.gov.tr
    // false iken ItsRestClient bildirim (yazma) servislerine istek ATMAZ; yalnızca token ve sorgular çalışır.
    'yazma' => env('ITS_YAZMA', false),
    // PTS paket gönderimi (SendPackage). XML şeması doğrulanana kadar varsayılan kapalı; yalnız yazma açıkken de çalışır.
    'pts_gonderim' => env('ITS_PTS_GONDERIM', false),
    'whatsapp' => env('SUPPORT_WHATSAPP', ''),
    // Paydaş (depo) listesi değişiklik bildirimlerinin gideceği adres.
    // Harici uygulamaların (örn. app.depowork.com.tr) ilaç adı sorgusu için API anahtarı. Boşsa API kapalıdır.
    'ilac_api_anahtari' => env('ILAC_API_ANAHTARI'),
    'bildirim_eposta' => env('ITS_BILDIRIM_EPOSTA', 'halilguler@deposetup.com.tr'),
    'max_hatali_giris' => 5,
    'kilit_dakika' => 15,
];
