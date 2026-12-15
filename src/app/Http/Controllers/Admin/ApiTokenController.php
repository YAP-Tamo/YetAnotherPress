<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\SecurityLog;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index()
    {
        $tokens = ApiToken::with('user')->latest('id')->get();
        $availableScopes = ApiToken::AVAILABLE_SCOPES;

        return view('admin.api_tokens.index', compact('tokens', 'availableScopes'));
    }

    public function store(Request $request)
    {
        $validScopeKeys = array_keys(ApiToken::AVAILABLE_SCOPES);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', 'in:' . implode(',', $validScopeKeys)],
            'allowed_ips' => ['nullable', 'string', 'max:500'],
            'expires_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $plain = ApiToken::generatePlainToken();
        $token = ApiToken::create([
            'user_id' => auth()->id(),
            'name' => trim($data['name']),
            'token_prefix' => substr($plain, 0, 18) . '...',
            'token_hash' => ApiToken::hashToken($plain),
            'scopes' => array_values(array_unique($data['scopes'])),
            'allowed_ips' => trim((string) ($data['allowed_ips'] ?? '')) ?: null,
            'expires_at' => !empty($data['expires_days']) ? now()->addDays((int) $data['expires_days']) : null,
        ]);

        SecurityLog::record('security_change', 'warning', [
            'action' => 'api_token_created',
            'token_id' => $token->id,
            'name' => $token->name,
            'scopes' => $token->scopes,
        ]);

        return redirect()
            ->route('admin.api_tokens.index')
            ->with('status', __('API キー「:name」を発行しました。以下のキーはこの画面を閉じると再表示できませんので必ず控えてください。', ['name' => $token->name]))
            ->with('new_plain_token', $plain);
    }

    public function revoke(ApiToken $apiToken)
    {
        $apiToken->update(['revoked_at' => now()]);
        SecurityLog::record('security_change', 'warning', [
            'action' => 'api_token_revoked',
            'token_id' => $apiToken->id,
            'name' => $apiToken->name,
        ]);

        return back()->with('status', __('API キー「:name」を即時失効しました。', ['name' => $apiToken->name]));
    }

    public function destroy(ApiToken $apiToken)
    {
        $name = $apiToken->name;
        $apiToken->delete();
        SecurityLog::record('security_change', 'warning', [
            'action' => 'api_token_deleted',
            'name' => $name,
        ]);

        return back()->with('status', __('API キー「:name」を削除しました。', ['name' => $name]));
    }
}
