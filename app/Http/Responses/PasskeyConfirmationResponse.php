<?php

namespace App\Http\Responses;

use App\Support\PasskeyProof;
use Laravel\Passkeys\Http\Responses\PasskeyConfirmationResponse as BaseResponse;

/** Confirming with a passkey also opens the admin area for a while. */
class PasskeyConfirmationResponse extends BaseResponse
{
    public function toResponse($request)
    {
        PasskeyProof::give($request->user());

        return parent::toResponse($request);
    }
}
