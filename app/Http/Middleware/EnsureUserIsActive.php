<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * إذا أوقفت الإدارة حساباً أثناء جلسته، يُسجَّل خروجه في الطلب التالي.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'هذا الحساب موقوف. تواصل مع إدارة المنصة لإعادة تفعيله.',
            ]);
        }

        return $next($request);
    }
}
