<?php

namespace App\Http\Controllers;

use App\Models\Passkey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\WebAuthnException;

class PasskeyController extends Controller
{
    public function index(Request $request): View
    {
        return view('auth.passkeys', [
            'passkeys' => $request->user()->passkeys()->latest()->get(),
        ]);
    }

    public function registerOptions(Request $request): JsonResponse
    {
        $user = $request->user();
        $existingCredentialIds = $user->passkeys()
            ->pluck('credential_id')
            ->map(fn (string $credentialId): string => self::base64UrlDecode($credentialId))
            ->all();

        $webAuthn = $this->webAuthn($request);
        $args = $webAuthn->getCreateArgs(
            (string) $user->id,
            $user->email,
            $user->name,
            60,
            'preferred',
            'preferred',
            null,
            $existingCredentialIds
        );

        $request->session()->put('passkey_register_challenge', self::base64UrlEncode(
            $webAuthn->getChallenge()->getBinaryString()
        ));

        return response()->json($args);
    }

    public function registerVerify(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'id' => ['required', 'string'],
            'response.clientDataJSON' => ['required', 'string'],
            'response.attestationObject' => ['required', 'string'],
        ]);

        $challenge = $request->session()->pull('passkey_register_challenge');
        if (!$challenge) {
            return response()->json(['message' => 'Sesi registrasi passkey sudah kedaluwarsa.'], 422);
        }

        try {
            $data = $this->webAuthn($request)->processCreate(
                self::base64UrlDecode($request->input('response.clientDataJSON')),
                self::base64UrlDecode($request->input('response.attestationObject')),
                self::base64UrlDecode($challenge),
                false,
                true,
                false,
                false
            );
        } catch (WebAuthnException $exception) {
            return response()->json(['message' => 'Passkey gagal diverifikasi: '.$exception->getMessage()], 422);
        }

        $credentialId = self::base64UrlEncode($data->credentialId);

        if (Passkey::where('credential_id', $credentialId)->exists()) {
            return response()->json(['message' => 'Passkey ini sudah terdaftar.'], 422);
        }

        $request->user()->passkeys()->create([
            'name' => $request->string('name')->trim()->value() ?: 'Passkey '.now()->format('d M Y H:i'),
            'credential_id' => $credentialId,
            'public_key' => $data->credentialPublicKey,
            'sign_count' => (int) ($data->signatureCounter ?? 0),
            'transports' => $request->input('transports', []),
        ]);

        return response()->json(['message' => 'Passkey berhasil ditambahkan.']);
    }

    public function loginOptions(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)->where('is_active', true)->first();
        if (!$user || $user->passkeys()->doesntExist()) {
            return response()->json(['message' => 'Akun ini belum punya passkey aktif.'], 404);
        }

        $credentialIds = $user->passkeys()
            ->pluck('credential_id')
            ->map(fn (string $credentialId): string => self::base64UrlDecode($credentialId))
            ->all();

        $webAuthn = $this->webAuthn($request);
        $args = $webAuthn->getGetArgs($credentialIds, 60, true, true, true, true, true, 'preferred');

        $request->session()->put('passkey_login_challenge', self::base64UrlEncode(
            $webAuthn->getChallenge()->getBinaryString()
        ));
        $request->session()->put('passkey_login_user_id', $user->id);

        return response()->json($args);
    }

    public function loginVerify(Request $request): JsonResponse
    {
        $request->validate([
            'id' => ['required', 'string'],
            'response.clientDataJSON' => ['required', 'string'],
            'response.authenticatorData' => ['required', 'string'],
            'response.signature' => ['required', 'string'],
        ]);

        $challenge = $request->session()->pull('passkey_login_challenge');
        $userId = $request->session()->pull('passkey_login_user_id');
        if (!$challenge || !$userId) {
            return response()->json(['message' => 'Sesi login passkey sudah kedaluwarsa.'], 422);
        }

        $passkey = Passkey::where('credential_id', $request->id)
            ->where('user_id', $userId)
            ->with('user')
            ->first();

        if (!$passkey || !$passkey->user?->is_active) {
            return response()->json(['message' => 'Passkey tidak valid untuk akun ini.'], 403);
        }

        try {
            $webAuthn = $this->webAuthn($request);
            $webAuthn->processGet(
                self::base64UrlDecode($request->input('response.clientDataJSON')),
                self::base64UrlDecode($request->input('response.authenticatorData')),
                self::base64UrlDecode($request->input('response.signature')),
                $passkey->public_key,
                self::base64UrlDecode($challenge),
                $passkey->sign_count,
                false,
                true
            );
        } catch (WebAuthnException $exception) {
            return response()->json(['message' => 'Login passkey gagal: '.$exception->getMessage()], 422);
        }

        $passkey->update([
            'sign_count' => (int) ($webAuthn->getSignatureCounter() ?? $passkey->sign_count),
            'last_used_at' => now(),
        ]);

        Auth::login($passkey->user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login passkey berhasil.',
            'redirect' => route('dashboard'),
        ]);
    }

    public function destroy(Request $request, Passkey $passkey): RedirectResponse
    {
        abort_unless($passkey->user_id === $request->user()->id, 403);

        $passkey->delete();

        return back()->with('success', 'Passkey berhasil dihapus.');
    }

    private function webAuthn(Request $request): WebAuthn
    {
        return new WebAuthn(config('app.name', 'POS SaaS'), $request->getHost(), ['none'], true);
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/'));
    }
}
