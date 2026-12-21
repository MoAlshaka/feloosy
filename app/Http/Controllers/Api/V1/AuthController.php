<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly OnboardingService $onboarding) {}

    public function register(Request $request)
    {
        abort_unless(config('feloosy.registration_open'), 403, __('errors.registration_closed'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'base_currency' => config('feloosy.base_currency', 'EGP'),
            'locale' => $request->input('locale', 'ar'),
        ]);

        $this->onboarding->bootstrap($user);

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
            'user' => $this->profile($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::query()->where('email', mb_strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('errors.bad_credentials')]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => __('errors.account_suspended')]);
        }

        $user->forceFill(['last_active_at' => now()])->saveQuietly();

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
            'user' => $this->profile($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function updateMe(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'base_currency' => ['sometimes', 'string', 'size:3'],
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
            'daily_nudge_enabled' => ['sometimes', 'boolean'],
            'daily_nudge_time' => ['sometimes', 'date_format:H:i'],
            'remind_before_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
        ]);

        if (isset($data['base_currency'])) {
            $data['base_currency'] = strtoupper($data['base_currency']);
        }

        $user->update($data);

        return response()->json(['user' => $this->profile($user->refresh())]);
    }

    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'base_currency' => $user->base_currency,
            'locale' => $user->locale,
            'plan' => $user->plan,
            'is_admin' => $user->isAdmin(),
            'daily_nudge_enabled' => $user->daily_nudge_enabled,
            'daily_nudge_time' => $user->daily_nudge_time,
            'remind_before_days' => $user->remind_before_days,
        ];
    }
}
