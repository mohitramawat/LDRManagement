<?php

namespace App\Http\Controllers;

use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Execute a domain service callback and map business-rule exceptions to 422 validation errors.
     */
    protected function runService(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (DomainException|InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'domain' => [$e->getMessage()],
            ]);
        }
    }

    protected function actionResponse(
        Request $request,
        array $payload,
        string $message,
        int $jsonStatus = 200,
        ?string $redirectTo = null
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                ...$payload,
            ], $jsonStatus);
        }

        return ($redirectTo ? redirect()->to($redirectTo) : back())->with('status', $message);
    }
}
