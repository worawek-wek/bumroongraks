<?php

namespace App\Http\Middleware;

use App\Support\Perm;
use Closure;

/**
 * กันเข้าหน้า/endpoint ที่ถูกปิดสิทธิ์ (เดิมสิทธิ์แค่ซ่อนเมนู พิมพ์ URL ตรงยังเข้าได้)
 *   route ->middleware('perm:21,59')  = ปิดตัวใดตัวหนึ่ง → เข้าไม่ได้
 *   AJAX/JSON → 403 {message, permission:true} (script กลาง inc_js เด้ง Swal "ไม่มีสิทธิ์")
 *   เปิดหน้าเว็บ (GET) → พาไปหน้าแรกที่มีสิทธิ์ + แจ้งเตือน ; ไม่มีหน้าไหนเลย → หน้า 403
 */
class CheckPermission
{
    public function handle($request, Closure $next, ...$ids)
    {
        if (!Perm::denied($ids)) {
            return $next($request);
        }

        $message = Perm::message('เข้าถึงหน้านี้');
        if ($request->ajax() || $request->wantsJson() || !$request->isMethod('GET')) {
            return response()->json(['message' => $message, 'title' => 'ไม่มีสิทธิ์', 'text' => $message, 'permission' => true], 403);
        }

        $landing = Perm::landingUrl();
        if ($landing && '/' . ltrim($request->path(), '/') !== $landing) {
            return redirect($landing); // พาไปเงียบ ๆ ไม่เด้งแจ้งเตือน (ผู้ใช้ขอ)
        }
        abort(403, $message);
    }
}
