<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id')->get();
        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10'],
            'role' => ['required', 'in:admin,designer,editor,author'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'bio' => $data['bio'] ?? null,
            'is_active' => true,
        ]);

        SecurityLog::record('security_change', 'info', ['action' => 'user_create', 'target_id' => $user->id, 'role' => $user->role]);

        return back()->with('status', __('ユーザーを作成しました。'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'in:admin,designer,editor,author'],
            'is_active' => ['nullable'],
            'new_password' => ['nullable', 'string', 'min:10'],
        ]);

        if ($user->id === auth()->id() && !$request->boolean('is_active', true)) {
            return back()->with('error', __('自分自身のアカウントは無効化できません。'));
        }

        $user->role = $data['role'];
        $user->is_active = $request->boolean('is_active');
        if (!empty($data['new_password'])) {
            $user->password = Hash::make($data['new_password']);
        }
        $user->save();

        SecurityLog::record('security_change', 'warning', ['action' => 'user_update', 'target_id' => $user->id, 'role' => $user->role, 'active' => $user->is_active]);

        return back()->with('status', __('ユーザー情報を更新しました。'));
    }
}
