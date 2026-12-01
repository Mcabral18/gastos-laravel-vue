<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

class VerifyEmailController extends Controller
{
    /**
     * Mark the logged-in user's email as verified.
     *
     * The route is protected by a signed URL (it expires and cannot be altered),
     * and EmailVerificationRequest checks the link belongs to the logged-in user.
     */
    public function __invoke(EmailVerificationRequest $request): UserResource
    {
        $request->fulfill();

        return new UserResource($request->user());
    }
}
