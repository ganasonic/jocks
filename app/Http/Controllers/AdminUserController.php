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

        $users = User::orderByMemberType()->orderBy('users.id')->get();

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
            'password' => array_merge(['required'], $this->passwordRules()),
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
     * ユーザー編集画面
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
     * ユーザー情報更新
     */
    public function update(Request $request, User $user)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'bail',
                'required',
                'string',
                'max:255',
                'email',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => array_merge([
                'nullable',
                Rule::requiredIf($request->input('password') !== null || $request->filled('password_confirmation')),
            ], $this->passwordRules()),
            'role' => [
                'required',
                'integer',
                Rule::in(array_keys(User::roles())),
            ],

            'member_type' => [
                'present',
                Rule::requiredIf($user->member_type !== null),
                'nullable',
                'integer',
                Rule::in(array_keys(User::memberTypes())),
            ],
        ], [
            'email.unique' => 'このメールアドレスは既に使われています。',
        ], [
            'name' => 'アカウント名',
            'email' => 'メールアドレス',
            'password' => '新しいパスワード',
            'role' => 'アプリ権限',
            'member_type' => 'メンバー区分',
        ]);

        $password = $validated['password'] ?? null;
        unset($validated['password']);
        $user->fill($validated);
        if ($password !== null) {
            $user->password = Hash::make($password);
        }
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('status', $user->name . ' のユーザー情報を更新しました。');
    }

    public function destroy(User $user)
    {
        $this->checkAdmin();
        abort_if($user->is(Auth::user()), 403, 'ログイン中のアカウントは削除できません。');

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', $user->name . ' のアカウントを削除しました。');
    }

    private function passwordRules(): array
    {
        return ['bail', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
            if (strlen($value) > 72) {
                $fail('パスワードは72バイト以内で入力してください。');
            }
            if (strpos($value, "\0") !== false) {
                $fail('パスワードに使用できない文字が含まれています。');
            }
        }];
    }
}
