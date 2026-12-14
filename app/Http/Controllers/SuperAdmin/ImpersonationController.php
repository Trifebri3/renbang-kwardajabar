<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        if (! $actor || ! $actor->hasRole(UserRole::SuperAdmin)) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat melakukan impersonate.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($actor->id === $user->id) {
            return response()->json([
                'message' => 'Anda sudah masuk menggunakan akun ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $request->session()->has('impersonator_id')) {
            $request->session()->put('impersonator_id', $actor->id);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => "Berhasil masuk sebagai {$user->name} ({$user->email}).",
            'user' => [
                ...$user->toArray(),
                'impersonating' => true,
                'impersonator' => [
                    'id' => $actor->id,
                    'name' => $actor->name,
                    'email' => $actor->email,
                ],
            ],
        ]);
    }

    public function leave(Request $request): JsonResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');

        if (! $impersonatorId) {
            return response()->json([
                'message' => 'Tidak sedang dalam mode impersonate.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $superAdmin = User::find($impersonatorId);

        if (! $superAdmin || ! $superAdmin->hasRole(UserRole::SuperAdmin)) {
            return response()->json([
                'message' => 'Akun Super Admin asal tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        Auth::guard('web')->login($superAdmin);
        $request->session()->regenerate();

        return response()->json([
            'message' => "Kembali ke akun Super Admin ({$superAdmin->name}).",
            'user' => [
                ...$superAdmin->toArray(),
                'impersonating' => false,
                'impersonator' => null,
            ],
        ]);
    }
}
