<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // abort(403) จาก AJAX (Perm::authorize / switchBranch) → JSON ให้ script กลาง inc_js เด้ง Swal "ไม่มีสิทธิ์"
        $this->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 403 && ($request->ajax() || $request->wantsJson())) {
                $msg = $e->getMessage() ?: \App\Support\Perm::message();
                return response()->json(['message' => $msg, 'title' => 'ไม่มีสิทธิ์', 'text' => $msg, 'permission' => true], 403);
            }
        });
    }
}
