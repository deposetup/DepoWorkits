<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** ILAC_API_ANAHTARI ile Bearer doğrulaması. Anahtar tanımlı değilse API kapalıdır (503). */
class EnsureIlacApiAnahtari
{
    public function handle(Request $request, Closure $next)
    {
        $anahtar = (string) config('its.ilac_api_anahtari');
        if ($anahtar === '') {
            return response()->json(['hata' => 'API etkin değil.'], 503);
        }
        if (! hash_equals($anahtar, (string) $request->bearerToken())) {
            return response()->json(['hata' => 'Yetkisiz.'], 401);
        }

        return $next($request);
    }
}
