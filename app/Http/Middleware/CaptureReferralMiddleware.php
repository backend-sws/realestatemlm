<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Associate;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CaptureReferralMiddleware
{
    /**
     * Capture ?ref=SPON-XXXXXX query parameters into session and increment unique session click counts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('ref')) {
            $refCode = strtoupper(trim((string) $request->query('ref')));

            if ($refCode !== '') {
                $associate = Associate::query()
                    ->where('status', 'ACTIVE')
                    ->where(function ($query) use ($refCode): void {
                        $query->where('referral_code', $refCode)
                            ->orWhere('associate_code', $refCode);
                    })
                    ->first();

                if ($associate !== null) {
                    $request->session()->put('referral_code', $associate->associate_code);
                    $request->session()->put('referred_by_associate_id', $associate->id);

                    $viewerAssociateId = Auth::user()?->associate?->id;
                    $clickKey = "ref_clicked_{$associate->id}";

                    if ($viewerAssociateId !== $associate->id && ! $request->session()->has($clickKey)) {
                        $associate->increment('referral_clicks');
                        $request->session()->put($clickKey, true);
                    }
                }
            }
        }

        return $next($request);
    }
}
