<?php

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private const ACCOUNT_DOMAIN = '@jocks.jp';

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * 管理者チェック
     */
    private function checkAdmin()
    {
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            abort(403, 'この操作を行う権限がありません。');
        }
    }

    /**
     * ユーザー一覧
     */
    public function index()
    {
        $this->checkAdmin();

        $users = User::orderBy('id', 'asc')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $this->checkAdmin();

        return view('admin.users.create', [
            'accountDomain' => self::ACCOUNT_DOMAIN,
            'roles' => User::roles(),
            'memberTypes' => User::memberTypes(),
        ]);
    }

    public function store(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'account' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9_+-]+(?:\.[a-z0-9_+-]+)*\z/i'],
            'password' => ['required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('パスワードは72バイト以内で入力してください。');
                }
            }],
            'role' => ['required', 'integer', Rule::in(array_keys(User::roles()))],
            'member_type' => ['required', 'integer', Rule::in(array_keys(User::memberTypes()))],
        ], [
            'account.regex' => 'アカウントIDは半角英数字と記号（. _ + -）で入力してください。ピリオドは先頭・末尾や連続して使用できません。',
        ], [
            'name' => '名前',
            'account' => 'アカウントID',
            'password' => 'パスワード',
            'role' => 'アプリ権限',
            'member_type' => 'メンバー区分',
        ]);

        $email = strtolower($validated['account']) . self::ACCOUNT_DOMAIN;
        Validator::make(['account' => $email], [
            'account' => ['unique:users,email'],
        ], [
            'account.unique' => 'このアカウントIDは既に使われています。',
        ])->validate();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $email,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'member_type' => $validated['member_type'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', $user->name . '（' . $user->email . '）を登録しました。');
    }

    /**
     * 権限編集画面
     */
    public function edit(User $user)
    {
        $this->checkAdmin();

        $roles = User::roles();
        $memberTypes = User::memberTypes();

        return view('admin.users.edit', compact(
            'user',
            'roles',
            'memberTypes'
        ));
    }

    /**
     * 権限更新
     */
    public function update(Request $request, User $user)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'role' => [
                'required',
                'integer',
                Rule::in(array_keys(User::roles())),
            ],

            'member_type' => [
                'required',
                'integer',
                Rule::in(array_keys(User::memberTypes())),
            ],
        ]);

        $user->update([
            'role'        => $validated['role'],
            'member_type' => $validated['member_type'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', $user->name . ' の権限情報を更新しました。');
    }
}
