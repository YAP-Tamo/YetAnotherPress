<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            SecurityLog::record('login_fail', 'warning', ['email' => $credentials['email']]);
            return back()
                ->withErrors(['email' => __('メールアドレスまたはパスワードが正しくありません。')])
                ->onlyInput('email');
        }

        if (!$user->is_active) {
            SecurityLog::record('login_fail', 'warning', ['email' => $credentials['email'], 'reason' => 'inactive']);
            return back()->withErrors(['email' => __('このアカウントは無効化されています。')]);
        }

        // If 2FA (TOTP) is enabled, pause login and challenge
        if ($user->totp_enabled && $user->totp_secret) {
            $request->session()->put('totp_pending_user_id', $user->id);
            $request->session()->put('totp_pending_remember', $request->boolean('remember'));
            $request->session()->put('totp_pending_at', time());
            return redirect()->route('admin.2fa.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        SecurityLog::record('login_ok', 'info', ['email' => $user->email, '2fa' => false], $user->id);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function show2faChallenge(Request $request)
    {
        if (!$request->session()->has('totp_pending_user_id')) {
            return redirect()->route('admin.login');
        }
        return view('admin.2fa-challenge');
    }

    public function verify2faChallenge(Request $request)
    {
        $userId = $request->session()->get('totp_pending_user_id');
        $pendingAt = (int) $request->session()->get('totp_pending_at', 0);
        if (!$userId || (time() - $pendingAt) > 300) {
            $request->session()->forget(['totp_pending_user_id', 'totp_pending_remember', 'totp_pending_at']);
            return redirect()->route('admin.login')->with('error', __('認証の有効期限が切れました。再度ログインしてください。'));
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);
        $user = User::find($userId);
        if (!$user || !$user->is_active || !$user->totp_secret) {
            return redirect()->route('admin.login');
        }

        $inputCode = trim($data['code']);
        $secret = Crypt::decryptString($user->totp_secret);
        $verified = TotpService::verifyCode($secret, $inputCode);
        $usedRecovery = false;

        if (!$verified && $user->totp_recovery_codes) {
            $codes = json_decode(Crypt::decryptString($user->totp_recovery_codes), true) ?: [];
            $upper = strtoupper($inputCode);
            $idx = array_search($upper, $codes, true);
            if ($idx !== false) {
                unset($codes[$idx]);
                $user->totp_recovery_codes = Crypt::encryptString(json_encode(array_values($codes)));
                $user->save();
                $verified = true;
                $usedRecovery = true;
            }
        }

        if (!$verified) {
            SecurityLog::record('2fa_fail', 'warning', ['email' => $user->email], $user->id);
            return back()->withErrors(['code' => __('認証コードまたはリカバリーコードが正しくありません。')]);
        }

        $remember = (bool) $request->session()->pull('totp_pending_remember', false);
        $request->session()->forget(['totp_pending_user_id', 'totp_pending_at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        SecurityLog::record('login_ok', 'info', ['email' => $user->email, '2fa' => true, 'recovery' => $usedRecovery], $user->id);

        return redirect()->intended(route('admin.dashboard'))
            ->with('status', $usedRecovery ? __('リカバリーコードでログインしました（残りのコード数をご確認ください）。') : null);
    }

    public function logout(Request $request)
    {
        $uid = Auth::id();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        SecurityLog::record('logout', 'info', [], $uid);

        return redirect()->route('admin.login')->with('status', __('ログアウトしました。'));
    }
}
