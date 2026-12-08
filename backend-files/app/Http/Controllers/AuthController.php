<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\CampusEmail;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function whatsappRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (!is_string($value) || !Phone::isValid($value)) {
                $fail('Nomor WhatsApp tidak valid (contoh: 081234567890).');
            }
        };
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'string', 'max:150', 'unique:users,email', new CampusEmail],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'prodi'    => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', $this->whatsappRule()],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $info = CampusEmail::parse($data['email']);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'prodi'    => $data['prodi'],
            'whatsapp' => Phone::normalize($data['whatsapp']),
            'angkatan' => $data['angkatan'] ?? $info['angkatan'],
            'fakultas' => $info['faculty_code'],
        ]);

        return response()->json([
            'user'  => $this->userPayload($user),
            'token' => $user->createToken('web')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Email atau password salah.']]);
        }

        return response()->json([
            'user'  => $this->userPayload($user),
            'token' => $user->createToken('web')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'prodi'    => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', $this->whatsappRule()],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $user = $request->user();
        $user->update([
            'name'     => $data['name'],
            'prodi'    => $data['prodi'],
            'whatsapp' => Phone::normalize($data['whatsapp']),
            'angkatan' => $data['angkatan'] ?? $user->angkatan,
        ]);

        return response()->json(['user' => $this->userPayload($user->fresh())]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'email'            => $user->email,
            'prodi'            => $user->prodi,
            'whatsapp'         => $user->whatsapp,   // hanya dikirim ke pemilik akun
            'angkatan'         => $user->angkatan,
            'fakultas'         => $user->fakultas,
            'fakultas_name'    => $user->fakultas_name,
            'reports_received' => $user->reportsReceived()->count(),
        ];
    }
}
