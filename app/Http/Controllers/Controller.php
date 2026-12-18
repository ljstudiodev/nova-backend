<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

abstract class Controller
{
    use AuthorizesRequests;
    use ValidatesRequests;

    protected function validateHeaders(Request $request, array $customHeaders = [], $isToSkipAcceptHeader = false)
    {
        $requiredHeaders = [];
        if (!$isToSkipAcceptHeader) {
            $requiredHeaders[] = 'Accept';
        }

        if (in_array('auth',$request->route()->gatherMiddleware())){
            $requiredHeaders[] = 'Authorization';
        }

        if (!empty($request->getContent()) && !in_array($request->method(), ['GET', 'HEAD'])){
            $requiredHeaders[] = 'Content-Type';
        }

        if (count($customHeaders) > 0) {
            $requiredHeaders = array_merge($requiredHeaders, $customHeaders);
        }

        foreach ($requiredHeaders as $header) {
            if (!$request->hasHeader($header)) {
                throw new BadRequestHttpException('Missing required header: ' . $header);
            }

            if (empty(trim($request->header($header)))){
                throw new BadRequestHttpException('Missing value of required header: ' . $header);
            }

            if ($request->hasHeader('Authorization') && !preg_match('/^Bearer\s+\S+$/', $request->header('Authorization'))) {
                throw new BadRequestHttpException('Invalid Authorization header format');
            }
        }
    }

    protected function validateNonEmptyBody(Request $request){
        if (empty($request->all())){
            throw new BadRequestHttpException('Body cannot be empty');
        }
    }
}
