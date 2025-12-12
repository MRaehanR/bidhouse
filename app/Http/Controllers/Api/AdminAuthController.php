<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class AdminAuthController extends Controller
{
    /**
     * Login admin
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $admin = Admin::where('username', $request->username)->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return Response::error('The provided credentials are incorrect', HttpFoundationResponse::HTTP_UNAUTHORIZED);
        }

        $token = $admin->createToken('admin-token')->plainTextToken;

        return Response::success('Admin login successful', HttpFoundationResponse::HTTP_OK, [
            'admin' => $admin,
            'token' => $token,
        ]);
    }

    /**
     * Logout admin
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return Response::success('Admin logged out successfully', HttpFoundationResponse::HTTP_OK);
    }

    /**
     * Get authenticated admin
     */
    public function me(Request $request)
    {
        return Response::success('Admin data retrieved successfully', HttpFoundationResponse::HTTP_OK, [
            'admin' => $request->user(),
        ]);
    }
}
