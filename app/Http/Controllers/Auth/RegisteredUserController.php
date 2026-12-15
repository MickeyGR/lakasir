<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;

class RegisteredUserController extends Controller
{
    public function __invoke(RegisterRequest $request)
    {
        $company = $request->register();

        return response()->json([
            'success' => true,
            'message' => 'tenant registered',
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'domain' => $company->domain,
            ],
        ]);
    }
}
