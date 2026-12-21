<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\Auth\Config;
use App\Models\Auth\EmailOtp;
use App\Models\Auth\Permission;
use App\Models\Auth\PermissionRole;
use App\Models\Auth\Role;
use App\Models\Auth\UserPermission;
use App\Models\Auth\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
// :::::::::::::::::::::::::::::::::::::::::::::: 2FA IMPORT
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function checkEmail(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
            ]);

            $exists = User::where('email', $validated['email'])->exists();

            return response()->json([
                'available' => ! $exists,
                'message' => $exists ? 'Email is already registered.' : 'Email is available.',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        }
    }

    public function sendRegisterOtp(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
            ]);

            if (User::where('email', $validated['email'])->exists()) {
                throw ValidationException::withMessages(['email' => ['Email is already registered.']]);
            }

            $this->generateAndSendOtp($validated['email'], EmailOtp::PURPOSE_REGISTER);

            return response()->json(['message' => 'Verification code sent to your email.']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to send verification code.'], 500);
        }
    }

    public function register(Request $request)
    {
        try {
            // :::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name' => 'required|string|min:3|max:100',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6|max:30',
                'otp_code' => 'required|string|size:6',
            ]);

            $this->verifyOtp($validated['email'], EmailOtp::PURPOSE_REGISTER, $validated['otp_code']);

            DB::beginTransaction();

            // :::::::::::::::::::::::::::::::::::: CREATE USER
            $newUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'is_register_user' => true,
            ]);

            // :::::::::::::::::::::::::::::::::::: ASSIGN ROLE TO USER
            $guestRole = Role::where('name', 'Guest')->first();
            if ($guestRole) {
                UserRole::create([
                    'user_id' => $newUser->id,
                    'role_id' => $guestRole->id,
                ]);
            }

            // :::::::::::::::::::::::::::::::::::: AUTO-LOGIN
            $token = JWTAuth::fromUser($newUser);

            DB::table('sessions')->insert([
                'id' => Str::uuid()->toString(),
                'user_id' => $newUser->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Account created successfully',
                'access_token' => $token,
                'token_type' => 'bearer',
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'error' => 'Failed to create account',
            ], 500);
        }
    }

    public function sendForgotPasswordOtp(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
            ]);

            if (! User::where('email', $validated['email'])->exists()) {
                throw ValidationException::withMessages(['email' => ['No account found with this email.']]);
            }

            $this->generateAndSendOtp($validated['email'], EmailOtp::PURPOSE_RESET_PASSWORD);

            return response()->json(['message' => 'Verification code sent to your email.']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to send verification code.'], 500);
        }
    }

    public function resetPasswordWithOtp(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
                'otp_code' => 'required|string|size:6',
                'password' => 'required|string|min:6|max:30',
            ]);

            $this->verifyOtp($validated['email'], EmailOtp::PURPOSE_RESET_PASSWORD, $validated['otp_code']);

            $user = User::where('email', $validated['email'])->first();
            if (! $user) {
                throw ValidationException::withMessages(['email' => ['No account found with this email.']]);
            }

            $user->password = Hash::make($validated['password']);
            $user->save();

            // Force re-login everywhere after a password reset.
            DB::table('sessions')->where('user_id', $user->id)->delete();

            return response()->json(['message' => 'Password reset successfully. Please login.']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to reset password.'], 500);
        }
    }

    private function getAppName(): string
    {
        $configApp = Config::where('key', 'app_config')->first();

        return $configApp->value['app_name'] ?? config('app.name', 'System');
    }

    // Shared by the register and forgot-password flows: rate-limits to one
    // code per email+purpose per 60s, then stores a hashed code and emails it.
    private function generateAndSendOtp(string $email, string $purpose): void
    {
        $recentlySent = EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->where('created_at', '>', now()->subSeconds(60))
            ->exists();

        if ($recentlySent) {
            throw ValidationException::withMessages(['email' => ['Please wait a minute before requesting another code.']]);
        }

        $code = (string) random_int(100000, 999999);

        EmailOtp::create([
            'email' => $email,
            'code' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        Mail::to($email)->send(new OtpMail($code, $purpose, $this->getAppName()));
    }

    // Shared by the register and forgot-password flows. Throws
    // ValidationException on any failure so callers can just let it bubble
    // into their existing ValidationException catch block.
    private function verifyOtp(string $email, string $purpose, string $code): void
    {
        $otp = EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages(['otp_code' => ['Code expired or not requested. Please request a new code.']]);
        }

        if ($otp->attempts >= 5) {
            throw ValidationException::withMessages(['otp_code' => ['Too many incorrect attempts. Please request a new code.']]);
        }

        if (! Hash::check($code, $otp->code)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages(['otp_code' => ['Invalid verification code.']]);
        }

        $otp->update(['consumed_at' => now()]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = $request->input('login');
        $password = $request->input('password');

        // Username (any upper/lower case) or phone number.
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower(trim($login))])
            ->orWhere('phone_number', trim($login))
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        // A deactivated account (or staff member) can't sign in.
        if (! $user->is_active) {
            return response()->json(['error' => 'This account is disabled.'], 403);
        }

        if ($user->enable_2fa) {
            $randomKey = Str::random(32);
            $expiresAt = now()->addMinutes(10)->timestamp;
            $key = "{$randomKey}-{$expiresAt}";
            $user->two_factor_key = $key;
            $user->save();
        }

        // 2FA not enabled, issue token immediately
        $token = JWTAuth::fromUser($user);
        DB::table('sessions')->insert([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        return response()->json([
            'verify' => $user->enable_2fa ? true : false,
            'access_token' => $token,
            'token_type' => 'bearer',
            'two_factor_key' => $key ?? null,
        ]);
    }

    public function refreshToken(Request $request)
    {
        try {
            $token = $request->bearerToken();

            if (! $token) {
                return response()->json(['error' => 'Access token is required'], 400);
            }
            JWTAuth::setToken($token);
            $newToken = JWTAuth::refresh();

            return response()->json([
                'access_token' => $newToken,
                'access_expires_in' => JWTAuth::factory()->getTTL() * 60,
                'refresh_expires_in' => config('jwt.refresh_ttl') * 60,
            ]);
        } catch (TokenExpiredException $e) {
            return response()->json(['error' => 'Token expired and cannot be refreshed'], 401);
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Invalid token'], 401);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Token is required or invalid'], 400);
        }
    }

    public function logout()
    {
        $user = JWTAuth::user();
        JWTAuth::invalidate(JWTAuth::getToken());
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return response()->json(['message' => 'Successfully logged out']);
    }

    public function deleteAccount()
    {
        $user = JWTAuth::user();
        $user->delete();

        return response()->json([
            'message' => 'Account deleted successfully',
        ]);
    }

    public function getUserPermissions($user): \Illuminate\Support\Collection
    {
        $rootConfig = Config::where('key', 'root_user')->first();
        if ($rootConfig && isset($rootConfig->value['username']) && $user->email === $rootConfig->value['username']) {
            return Permission::where('is_active', true)
                ->whereHas('module', fn ($q) => $q->where('is_active', true))
                ->pluck('name');
        }
        $roleIds = UserRole::where('user_id', $user->id)
            ->whereHas('role', function ($query) {
                $query->where('is_active', true)->whereNull('deleted_at');
            })
            ->pluck('role_id');

        $rolePermissionNames = PermissionRole::whereIn('role_id', $roleIds)
            ->whereHas('permission', function ($query) {
                $query->where('is_active', true)
                    ->whereHas('module', fn ($q) => $q->where('is_active', true));
            })
            ->with(['permission' => function ($query) {
                $query->select('id', 'name')
                    ->where('is_active', true)
                    ->whereHas('module', fn ($q) => $q->where('is_active', true));
            }])
            ->get()
            ->pluck('permission.name');

        $userPermissionNames = UserPermission::where('user_id', $user->id)
            ->whereHas('permission', function ($query) {
                $query->where('is_active', true)
                    ->whereHas('module', fn ($q) => $q->where('is_active', true));
            })
            ->with(['permission' => function ($query) {
                $query->select('id', 'name')
                    ->where('is_active', true)
                    ->whereHas('module', fn ($q) => $q->where('is_active', true));
            }])
            ->get()
            ->pluck('permission.name');

        return $rolePermissionNames->merge($userPermissionNames)->unique()->values();
    }

    public function me()
    {
        $user = JWTAuth::parseToken()->authenticate();

        $allPermissions = $this->getUserPermissions($user);

        $rootConfig = Config::where('key', 'root_user')->first();
        $isRoot = $rootConfig && $user->email === $rootConfig->value['username'];
        $user['is_root'] = $isRoot;
        // Branch: a user with one is locked to it; without one they may switch.
        $user->load(['branch:id,code,name_kh,name_en', 'branches:id,code,name_kh,name_en']);

        // ::::::::::::::::::::::::::::::::::::: BUILD NAVIGATOR BASED ON PERMISSION
        $navigator = [];

        // ── Dashboard (billing stats), above Home ──
        if ($isRoot || $allPermissions->contains('view-billing-dashboard')) {
            $navigator[] = [
                'title' => __('navigation.dashboard'),
                'to' => ['name' => 'dashboard'],
                'icon' => ['icon' => 'mdi-chart-pie'],
            ];
        }

        // ── Home ──
        $navigator[] = [
            'title' => __('navigation.home'),
            'to' => ['name' => 'root'],
            'icon' => ['icon' => 'mdi-home-outline'],
        ];

        // ── Water authority sections: [heading, [permission, title, route, icon], …] ──
        $sections = [
            ['navigation.heading.customer', [
                // Connections and meters are managed inside the customer form.
                ['view-customers', 'navigation.customer', 'customers', 'mdi-account-group-outline'],
            ]],
            ['navigation.heading.billing', [
                ['view-billing-periods', 'navigation.billing-period', 'billing-periods', 'mdi-calendar-month-outline'],
                ['view-meter-readings', 'navigation.meter-reading', 'meter-readings', 'mdi-clipboard-text-outline'],
                ['view-invoices', 'navigation.invoice', 'invoices', 'mdi-file-document-outline'],
                ['view-payments', 'navigation.payment', 'payments', 'mdi-cash'],
            ]],
            ['navigation.heading.report', [
                ['view-collection-report', 'navigation.report.collection', 'reports-collection', 'mdi-file-chart-outline'],
                ['view-debt-report', 'navigation.report.debt', 'reports-debt', 'mdi-chart-box-outline'],
            ]],
            ['navigation.heading.service', [
                ['view-service-requests', 'navigation.service-request', 'service-requests', 'mdi-wrench-outline'],
            ]],
        ];

        foreach ($sections as [$heading, $items]) {
            $sectionNav = [];
            foreach ($items as [$permission, $title, $route, $icon]) {
                if ($isRoot || $allPermissions->contains($permission)) {
                    $sectionNav[] = [
                        'title' => __($title),
                        'to' => ['name' => $route],
                        'icon' => ['icon' => $icon],
                    ];
                }
            }
            if (! empty($sectionNav)) {
                $navigator[] = ['heading' => __($heading)];
                array_push($navigator, ...$sectionNav);
            }
        }

        // ── Administration Section ──
        $adminItems = [
            ['view-users', 'navigation.user', 'users', 'mdi-account-multiple-outline'],
            ['view-employees', 'navigation.employee', 'employees', 'mdi-card-account-details-outline'],
        ];

        $adminNav = [];
        foreach ($adminItems as [$permission, $title, $route, $icon]) {
            if ($isRoot || $allPermissions->contains($permission)) {
                $adminNav[] = [
                    'title' => __($title),
                    'to' => ['name' => $route],
                    'icon' => ['icon' => $icon],
                ];
            }
        }

        // Master data: the lists the billing runs on.
        $masterItems = [
            ['view-branches', 'navigation.master-data.branch', 'master-data-branches', 'mdi-domain'],
            ['view-zones', 'navigation.master-data.zone', 'master-data-zones', 'mdi-map-outline'],
            ['view-tariffs', 'navigation.master-data.tariff', 'master-data-tariffs', 'mdi-cash-multiple'],
            ['view-payment-channels', 'navigation.master-data.payment-channel', 'master-data-payment-channels', 'mdi-bank-outline'],
            ['view-customer-types', 'navigation.master-data.customer-type', 'master-data-customer-types', 'mdi-account-group-outline'],
            ['view-meter-sizes', 'navigation.master-data.meter-size', 'master-data-meter-sizes', 'mdi-gauge'],
            ['view-reading-types', 'navigation.master-data.reading-type', 'master-data-reading-types', 'mdi-clipboard-text-outline'],
            ['view-request-types', 'navigation.master-data.request-type', 'master-data-request-types', 'mdi-wrench-outline'],
            ['view-company-setting', 'navigation.master-data.company-setting', 'master-data-company-setting', 'mdi-office-building-cog-outline'],
        ];
        $masterChildren = [];
        foreach ($masterItems as [$permission, $title, $route, $icon]) {
            if ($isRoot || $allPermissions->contains($permission)) {
                // shortcutIcon: the page's own icon for the home Quick Access
                // tiles (the sidebar sub-item keeps its dot).
                $masterChildren[] = ['title' => __($title), 'to' => $route, 'shortcutIcon' => $icon];
            }
        }
        if (! empty($masterChildren)) {
            $adminNav[] = [
                'title' => __('navigation.master-data'),
                'icon' => ['icon' => 'mdi-database-outline'],
                'children' => $masterChildren,
            ];
        }

        if ($isRoot || $allPermissions->contains('view-setting')) {
            $settingItems = [
                ['view-role-setting', 'navigation.setting.activity', 'settings-activity', 'mdi-history'],
                ['view-role-setting', 'navigation.setting.model-log', 'settings-model-log', 'mdi-database-clock-outline'],
                ['view-role-setting', 'navigation.setting.role', 'settings-role', 'mdi-shield-account-outline'],
                ['view-module-setting', 'navigation.setting.permission', 'settings-permission', 'mdi-key-outline'],
                ['view-config-setting', 'navigation.setting.config', 'settings-config', 'mdi-tune'],
                ['view-config-setting', 'navigation.setting.integrate', 'settings-integrate', 'mdi-api'],
                ['view-config-setting', 'navigation.setting.translate', 'settings-translate', 'mdi-translate'],
                ['view-config-setting', 'navigation.setting.export-config', 'settings-export-config', 'mdi-database-export-outline'],
            ];

            $children = [];
            foreach ($settingItems as [$permission, $title, $route, $icon]) {
                if ($isRoot || $allPermissions->contains($permission)) {
                    $children[] = ['title' => __($title), 'to' => $route, 'shortcutIcon' => $icon];
                }
            }

            if (! empty($children)) {
                $adminNav[] = [
                    'title' => __('navigation.setting'),
                    'icon' => ['icon' => 'mdi-cog-outline'],
                    'children' => $children,
                ];
            }
        }

        if (! empty($adminNav)) {
            $navigator[] = ['heading' => __('navigation.heading.administration')];
            array_push($navigator, ...$adminNav);
        }

        // ── Account Section ──
        $navigator[] = ['heading' => __('navigation.heading.account')];

        if (true) {
            $navigator[] = [
                'title' => __('navigation.account'),
                'to' => ['name' => 'account'],
                'icon' => ['icon' => 'mdi-account-circle-outline'],
            ];
        }

        return response()->json([
            'user' => $user,
            'permissions' => $allPermissions,
            'navigator' => $navigator,
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            // :::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'name' => 'required|string|min:1|max:100',
                'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:10000',
                'phone_number' => 'required|string',
            ]);

            $updateData = [
                'name' => $validated['name'],
                'phone_number' => $validated['phone_number'],
            ];

            DB::transaction(function () use ($request, $user, $updateData) {
                // :::::::::::::::::::::::::::::::::::: UPDATE PROFILE
                $user->update($updateData);

                // :::::::::::::::::::::::::::::::::::: HANDLE PHOTO
                if ($request->hasFile('avatar')) {
                    if ($user->avatar) {
                        Storage::disk('public')->delete($user->avatar);
                    }

                    $user->avatar = $request->file('avatar')->store('avatars', 'public');
                    $user->save();
                }
            });

            return response()->json(['message' => 'Updated successfully']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'error' => 'Failed to update',
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            // :::::::::::::::::::::::::::::::::::: VALIDATE
            $validated = $request->validate([
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:6|confirmed',
            ]);

            $user = JWTAuth::parseToken()->authenticate();

            // :::::::::::::::::::::::::::::::::::: CHECK CURRENT PASSWORD
            if (! Hash::check($validated['current_password'], $user->password)) {
                return response()->json(['error' => 'Current password is incorrect'], 400);
            }

            DB::beginTransaction();

            // :::::::::::::::::::::::::::::::::::: UPDATE PASSWORD
            $user->password = Hash::make($validated['new_password']);
            $user->save();

            DB::commit();

            return response()->json(['message' => 'Password updated successfully']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'error' => 'Failed to update password',
            ], 500);
        }
    }

    // ::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: 2FA WITH GOOGLE

    public function setup2FA()
    {
        $user = JWTAuth::parseToken()->authenticate();
        $google2fa = new Google2FA;

        // Generate secret key
        $secret = $google2fa->generateSecretKey();

        $user->update([
            'temp_2fa_secret' => $secret,
        ]);

        // Generate QR Code URL
        $configApp = Config::where('key', 'app_config')->first();
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            $configApp->value['app_name'] ?? 'SYSTEM',
            $user->email,
            $secret
        );

        return response()->json([
            'otpauth_url' => $qrCodeUrl,
        ]);
    }

    public function verifySetup(Request $request)
    {
        $request->validate([
            'otp' => 'required|string',
        ]);

        $user = JWTAuth::parseToken()->authenticate();
        $google2fa = new Google2FA;

        $tempSecret = $user->temp_2fa_secret;

        if (! $tempSecret) {
            return response()->json([
                'error' => 'Temporary 2FA secret not found.',
            ], 400);
        }

        $isValid = $google2fa->verifyKey($tempSecret, $request->otp);

        if (! $isValid) {
            return response()->json([
                'error' => 'Invalid verification code.',
            ], 422);
        }

        // Set permanent 2FA fields on user
        $user->google2fa_secret = $tempSecret;
        $user->enable_2fa = true;
        $user->temp_2fa_secret = null;
        $user->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        return response()->json([
            'message' => '2FA setup successful.',
        ]);
    }

    public function disable2FA()
    {
        $user = JWTAuth::parseToken()->authenticate();
        $user->update([
            'enable_2fa' => false,
            'temp_2fa_secret' => null,
            'google2fa_secret' => null,
        ]);

        return response()->json([
            'message' => '2FA disable successful.',
        ]);
    }

    public function verify2FA(Request $request)
    {
        $request->validate([
            'two_factor_key' => 'required|string',
            'otp' => 'required|string',
        ]);

        // Find user by key
        $user = User::where('two_factor_key', $request->two_factor_key)->first();

        if (! $user) {
            return response()->json(['message' => 'Invalid or expired 2FA key'], 403);
        }

        $google2fa = new Google2FA;

        if (! $google2fa->verifyKey($user->google2fa_secret, $request->otp)) {
            return response()->json(['message' => 'Invalid OTP'], 422);
        }

        [$actualKey, $timestamp] = explode('-', $request->two_factor_key);

        if (now()->timestamp > (int) $timestamp) {
            return response()->json(['message' => '2FA key has expired'], 401);
        }

        // Transaction: clear key, save user, create session
        try {
            DB::beginTransaction();

            $user->two_factor_key = null;
            $user->save();

            $token = JWTAuth::fromUser($user);

            DB::table('sessions')->insert([
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);

            DB::commit();

            return response()->json([
                'message' => '2FA verified successfully',
                'access_token' => $token,
                'token_type' => 'bearer',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Something went wrong during 2FA verification'], 500);
        }
    }
}
