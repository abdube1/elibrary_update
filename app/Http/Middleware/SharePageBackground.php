<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SharePageBackground
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $backgroundPath = AppSetting::where('key', 'inside_pages_background_path')->value('value');
        View::share('pageBackgroundUrl', filled($backgroundPath) ? route('page-background.image') : null);

        return $next($request);
    }
}
