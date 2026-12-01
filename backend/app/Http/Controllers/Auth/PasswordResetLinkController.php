<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

class PasswordResetLinkController extends Controller
{
    /**
     * Minimum time (in microseconds) every request takes, so the response time
     * does not reveal whether an email is registered (sending mail is slower).
     */
    public const MINIMUM_RESPONSE_MICROSECONDS = 500_000;

    /**
     * Email a password reset link to the user, if the account exists.
     *
     * The response is always the same, whether the email exists or not,
     * so attackers cannot use this endpoint to discover registered emails.
     */
    public function store(ForgotPasswordRequest $request): JsonResponse
    {
        (new Timebox)->call(
            fn () => Password::sendResetLink($request->only('email')),
            self::MINIMUM_RESPONSE_MICROSECONDS,
        );

        return response()->json([
            'message' => __('If an account exists for that email, a password reset link has been sent.'),
        ]);
    }
}
