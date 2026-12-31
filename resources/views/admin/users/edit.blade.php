@extends('layouts.app')
@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>
                        <i class="fas fa-user-cog me-2"></i>
                        ユーザー編集
                    </strong>
                </div>

                <div class="card-body p-4">

                    {{-- ユーザー情報 --}}
                    <div class="mb-4">
                        <div class="text-muted">
                            ID: {{ $user->id }}
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form
                        action="{{ route('admin.users.update', $user->id) }}"
                        method="POST"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="mb-4">
                            <label for="name" class="form-label fw-bold">アカウント名</label>
                            <input id="name" name="name" type="text"
                                   value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   maxlength="255" required>
                        </div>

                        <div class="mb-4">
                            <label for="email" class="form-label fw-bold">メールアドレス</label>
                            <input id="email" name="email" type="email"
                                   value="{{ old('email', $user->email) }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   aria-describedby="email-help" maxlength="255" required>
                            <div id="email-help" class="form-text">
                                ログインに使用するアドレスです。変更後は新しいアドレスでログインします。
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">新しいパスワード</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   aria-describedby="password-help" minlength="8">
                            <div id="password-help" class="form-text">
                                変更する場合は8文字以上で入力してください。
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-bold">新しいパスワード（確認）</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   class="form-control" autocomplete="new-password" minlength="8">
                        </div>

                        {{-- =====================================
                             role
                             ===================================== --}}
                        <div class="mb-4">
                            <label for="role"
                                   class="form-label fw-bold">
                                アプリ権限
                            </label>
                            <select
                                name="role"
                                id="role"
                                class="form-select"
                                required
                            >
                                @foreach($roles as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        {{ (int)old('role', $user->role) === (int)$value ? 'selected' : '' }}
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                このユーザーがアプリ内で行える操作を指定します。
                            </div>
                        </div>

                        {{-- =====================================
                             member_type
                             ===================================== --}}
                        <div class="mb-4">
                            <label for="member_type"
                                   class="form-label fw-bold">
                                メンバー区分
                            </label>
                            <select
                                name="member_type"
                                id="member_type"
                                class="form-select"
                                {{ $user->member_type !== null ? 'required' : '' }}
                            >
                                <option value="">
                                    {{ $user->member_type === null ? '未設定' : '選択してください' }}
                                </option>
                                @foreach($memberTypes as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        {{ (int)old('member_type', $user->member_type) === (int)$value ? 'selected' : '' }}
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                スクール内での立場を指定します。
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                <i class="fas fa-save me-1"></i>
                                保存
                            </button>

                            <a
                                href="{{ route('admin.users.index') }}"
                                class="btn btn-secondary"
                            >
                                キャンセル
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
