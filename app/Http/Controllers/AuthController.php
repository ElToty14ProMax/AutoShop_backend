<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Responses\ApiResponses;

class AuthController extends Controller
{
    use ApiResponses;
    /**
     * Create a new user
     * @param Request $request
     * @return JsonResponse
     */
    public function create(Request $request): JsonResponse
    {
        try {
            $rules = [
                'name' => 'required|string|max:100',
                'email' => 'required|string|email|max:100|unique:users',
                'password' => 'required|string|min:8',
                'phone' => 'nullable|string|max:30'
            ];

            $validator = Validator::make($request->input(), $rules);

            if ($validator->fails()) {
                return $this->fail('Datos inválidos', 400, $validator->errors()->toArray());
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'role' => 'client',
                'specialty' => null,
            ]);

            return $this->ok([
                'token' => $user->createToken('API TOKEN')->plainTextToken,
                'user' => $user
            ], 'User created successfully');

        } catch (\Throwable $th) {
            return $this->fail($th->getMessage(), 500);
        }
    }

    /**
     * Login user
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $rules = [
                'email' => 'required|string|email',
                'password' => 'required|string'
            ];

            $validator = Validator::make($request->input(), $rules);

            if ($validator->fails()) {
                return $this->fail('Datos inválidos', 400, $validator->errors()->toArray());
            }

            if (!Auth::attempt($request->only('email', 'password'))) {
                return $this->fail('Unauthorized', 401);
            }

            $user = User::where('email', $request->email)->first();

            return $this->ok([
                'data' => $user,
                'token' => $user->createToken('API TOKEN')->plainTextToken
            ], 'User logged in successfully');

        } catch (\Throwable $th) {
            return $this->fail($th->getMessage(), 500);
        }
    }

    /**
     * Logout user
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        try {
            auth()->user()->tokens()->delete();

            return $this->ok(null, 'User logged out successfully');

        } catch (\Throwable $th) {
            return $this->fail($th->getMessage(), 500);
        }
    }
}
