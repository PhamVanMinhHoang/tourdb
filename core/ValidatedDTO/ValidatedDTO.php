<?php

namespace Vietiso\Core\ValidatedDTO;

use Vietiso\Core\ValidatedDTO\ValidationException;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Http\Request;
use Vietiso\Core\BaseDTO\BaseDTO;

class ValidatedDTO extends BaseDTO
{
    public static function failedValidation(Request $request, ValidationException $th): Response
    {
        if ($request->wantsJson() || is_null($request->session())) {
            return Response::json([
                'message' => $th->getMessage(),
                'errors' => $th->getErrors()
            ])->setStatusCode($th->getStatusCode());
        }

        return Response::redirect()->back()
            ->withErrors($th->getErrors())
            ->withInput();
    }
}