<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class TotpController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $pendingSecret = null;
        $otpUri = null;
        $recoveryCount = 0;

        if ($user->totp_enabled && $user->totp_recovery_codes) {
            $codes = json_decode(Crypt::decryptString($user->totp_recovery_codes), true) ?: [];
            $recoveryCount = count($codes);
        } elseif (!$user->totp_enabled) {
            $pendingSecret = $request->session()->get('totp_setup_secret');
            if (!$pendingSecret) {
                $pendingSecret = TotpService::generateSecret(32);
                $request->session()->put('totp_setup_secret', $pendingSecret);
            }
            $otpUri = TotpService::otpAuthUri('YetAnotherPress', $user->email, $pendingSecret);
        }

        $newRecoveryCodes = $request->session()->pull('totp_new_recovery_codes');

        return view('admin.2fa-setup', compact('user', 'pendingSecret', 'otpUri', 'recoveryCount', 'newRecoveryCodes'));
    }

    public function enable(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $secret = (string) $request->session()->get('totp_setup_secret', '');
        if ($secret === '') {
            return back()->with('error', __('セットアップセッションが切れました。ページを再読込してください。'));
        }

        if (!TotpService::verifyCode($secret, $data['code'])) {
            return back()->with('error', __('6桁の確認コードが一致しません。認証アプリの時刻とコードをご確認ください。'));
        }

        $recoveryCodes = TotpService::generateRecoveryCodes(8);
        $user = $request->user();
        $user->forceFill([
            'totp_secret' => Crypt::encryptString($secret),
            'totp_enabled' => true,
            'totp_confirmed_at' => now(),
            'totp_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
        ])->save();

        $request->session()->forget('totp_setup_secret');
        $request->session()->put('totp_new_recovery_codes', $recoveryCodes);

        SecurityLog::record('security_change', 'info', ['action' => '2fa_enabled'], $user->id);

        return redirect()->route('admin.2fa.setup')->with('status', __('2段階認証（TOTP）を有効化しました。下のリカバリーコードを必ず安全な場所に保管してください。'));
    }

    public function disable(Request $request)
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();

        if (!Hash::check($data['password'], $user->password)) {
            return back()->with('error', __('現在のパスワードが正しくありません。'));
        }

        $user->forceFill([
            'totp_secret' => null,
            'totp_enabled' => false,
            'totp_confirmed_at' => null,
            'totp_recovery_codes' => null,
        ])->save();

        SecurityLog::record('security_change', 'warning', ['action' => '2fa_disabled'], $user->id);

        return redirect()->route('admin.2fa.setup')->with('status', __('2段階認証（TOTP）を無効化しました。'));
    }
}
