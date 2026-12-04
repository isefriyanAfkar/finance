<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SecretAccess;
use Illuminate\Support\Facades\Cookie;

class AccessController extends Controller
{
    public function enter(string $key)
    {
        $token = SecretAccess::token();

        if ($token === null || ! hash_equals($token, hash('sha256', $key))) {
            abort(404);
        }

        return redirect()->route('dashboard')
            ->withCookie(Cookie::make(SecretAccess::COOKIE, $token, 60 * 24 * 365, null, null, null, true, false, 'lax'));
    }

    public function leave()
    {
        return redirect('/')->withCookie(Cookie::forget(SecretAccess::COOKIE));
    }
}
