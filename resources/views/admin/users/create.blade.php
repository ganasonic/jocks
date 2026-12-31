@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h1 class="h5 mb-0">新規ユーザー登録</h1>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('admin.users.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">名前</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}"
                                   class="form-control @error('name') is-invalid @enderror" maxlength="255" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="account" class="form-label fw-bold">アカウントID</label>
                            <div class="input-group has-validation">
                                <input id="account" name="account" type="text" value="{{ old('account') }}"
                                       class="form-control @error('account') is-invalid @enderror" maxlength="64"
                                       aria-describedby="account-domain account-help" autocapitalize="none"
                                       spellcheck="false" required>
                                <span id="account-domain" class="input-group-text">{{ $accountDomain }}</span>
                                @error('account')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div id="account-help" class="form-text">ログイン時は {{ $accountDomain }} まで入力します。</div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">初期パスワード</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label fw-bold">初期パスワード（確認）</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   class="form-control" autocomplete="new-password" minlength="8" required>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label fw-bold">アプリ権限</label>
                            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                @foreach($roles as $value => $label)
                                    <option value="{{ $value }}" {{ (string) old('role', 0) === (string) $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="member_type" class="form-label fw-bold">メンバー区分</label>
                            <select id="member_type" name="member_type"
                                    class="form-select @error('member_type') is-invalid @enderror" required>
                                <option value="">選択してください</option>
                                @foreach($memberTypes as $value => $label)
                                    <option value="{{ $value }}" {{ (string) old('member_type') === (string) $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('member_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">登録</button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">キャンセル</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
