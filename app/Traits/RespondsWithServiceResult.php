<?php

declare(strict_types=1);

namespace App\Traits;

use App\Support\ServiceResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsWithServiceResult
{
    /**
     * Convert a ServiceResult into a JSON response (AJAX/API) or Blade redirect with toast flash.
     */
    protected function respondWithResult(
        Request $request,
        ServiceResult $result,
        ?string $redirectRoute = null,
        array $routeParams = [],
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => $result->success,
                'message' => $result->message,
                'data' => $result->data,
                'errors' => $result->errors,
            ], $result->statusCode);
        }

        if ($request->filled('redirect_tab') && ! array_key_exists('tab', $routeParams)) {
            $routeParams['tab'] = $request->string('redirect_tab')->toString();
        }

        $redirect = $redirectRoute !== null
            ? redirect()->route($redirectRoute, $routeParams)
            : redirect()->back();

        if ($result->success) {
            return $redirect->with('toast', [
                'type' => 'success',
                'message' => $result->message,
            ]);
        }

        return $redirect
            ->withInput()
            ->withErrors($result->errors !== [] ? $result->errors : ['general' => $result->message])
            ->with('toast', [
                'type' => 'error',
                'message' => $result->message,
            ]);
    }
}
