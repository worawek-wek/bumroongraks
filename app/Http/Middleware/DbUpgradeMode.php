<?php

namespace App\Http\Middleware;

use Closure;

/**
 * โหมดปรับปรุงฐานข้อมูล — ล็อกอินได้ แต่ทุกหน้าในระบบถูกพาไปหน้าแจ้งเตือน
 * ยกเว้นอีเมลใน config('maintenance.allow_emails') และ route logout
 */
class DbUpgradeMode
{
    public function handle($request, Closure $next)
    {
        if (!config('maintenance.db_upgrade')) {
            return $next($request);
        }

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $user = $request->user();
        if ($user && in_array(strtolower((string) $user->email), config('maintenance.allow_emails', []), true)) {
            return $next($request);
        }

        $message = 'ระบบกำลังปรับปรุงฐานข้อมูล กรุณาลองใหม่ภายหลัง';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => $message, 'redirect' => route('maintenance.db')], 503);
        }

        return redirect()->route('maintenance.db');
    }
}
