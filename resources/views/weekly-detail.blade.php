@extends('layouts.app')

@section('content')
<div class="container d-none d-lg-block weekly-detail">
    <h1 class="mb-3">週間シフト詳細</h1>

    <form action="{{ route('weekly-detail') }}" method="GET" class="d-flex align-items-center gap-2 mb-3">
        <label for="weekly-start-date" class="form-label mb-0">開始日</label>
        <input type="date" id="weekly-start-date" name="date" class="form-control w-auto"
               value="{{ old('date', $startDate) }}" required>
        <button type="submit" class="btn btn-primary">表示</button>
    </form>
    @error('date')
        <p class="text-danger" role="alert">開始日を正しく入力してください。</p>
    @enderror

    @php
        $items = [
            'breakfast' => ['朝食', 'fa-mug-hot', 'meal'],
            'am_shift' => ['午前', 'fa-sun', 'attendance'],
            'lunch' => ['昼食', 'fa-utensils', 'meal'],
            'pm_shift' => ['午後', 'fa-running', 'attendance'],
            'dinner' => ['夕食', 'fa-utensils', 'meal'],
            'stay' => ['宿泊', 'fa-bed', 'stay'],
        ];
        if ($showTransport) {
            $items['bus_outward'] = ['往路', 'fa-car-side', 'transport'];
            $items['bus_return'] = ['復路', 'fa-car-side', 'transport'];
        }
    @endphp

    @include('weekly-detail-navigation', ['spacing' => 'mb-3'])

    <ul class="nav nav-tabs mb-3" role="tablist" aria-label="週間シフトの表示方法">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="weekly-items-tab" data-bs-toggle="tab" data-bs-target="#weekly-items"
                    type="button" role="tab" aria-controls="weekly-items" aria-selected="true">項目別表示</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="weekly-members-tab" data-bs-toggle="tab" data-bs-target="#weekly-members"
                    type="button" role="tab" aria-controls="weekly-members" aria-selected="false">メンバー別表示</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane active form-switch ps-0" id="weekly-items" role="tabpanel" aria-labelledby="weekly-items-tab" tabindex="0">
            <input class="form-check-input weekly-member-switch ms-0" type="checkbox" role="switch" id="weekly-show-names" checked>
            <label class="form-check-label mb-3" for="weekly-show-names">メンバー表示</label>

            @foreach ($days as $date => $day)
                <section class="weekly-day mb-3">
                    <h2 class="detail-date-header mb-2">
                        <time datetime="{{ $date }}">{{ $date }} {{ $day['weekday'] }}</time>
                    </h2>
                    <div class="weekly-item-grid d-flex flex-nowrap gap-2">
                        @foreach ($items as $key => [$label, $icon, $style])
                            <div class="detail-summary-card {{ $style }}">
                                <div class="detail-summary-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></div>
                                <div class="detail-summary-title">{{ $label }}</div>
                                <div class="detail-summary-count">{{ count($day['names'][$key]) }} <small>名</small></div>
                                <div class="detail-summary-names">
                                    @forelse ($day['names'][$key] as $name)
                                        <div>{{ $name }}</div>
                                    @empty
                                        <span class="text-muted">なし</span>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="tab-pane" id="weekly-members" role="tabpanel" aria-labelledby="weekly-members-tab" tabindex="0">
            <table class="table table-bordered align-middle weekly-member-table">
                <thead class="table-light">
                    <tr>
                        <th scope="col">日付</th>
                        <th scope="col">名前</th>
                        <th scope="col">アイコン</th>
                    </tr>
                </thead>
                @foreach ($days as $date => $day)
                    <tbody>
                        <tr class="table-light">
                            <th scope="rowgroup" rowspan="{{ max(1, $day['shifts']->count()) + 1 }}" class="align-top">
                                <time datetime="{{ $date }}">{{ $date }} {{ $day['weekday'] }}</time>
                            </th>
                            <th scope="row">集計</th>
                            <td>
                                <div class="weekly-member-icons">
                                    @foreach ($items as $key => [$label, $icon, $style])
                                        <div class="detail-summary-card {{ $style }}">
                                            <div class="detail-summary-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></div>
                                            <div class="detail-summary-title">{{ $label }}</div>
                                            <div class="detail-summary-count">{{ count($day['names'][$key]) }} <small>名</small></div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                        @forelse ($day['shifts'] as $shift)
                            <tr>
                                <th scope="row">{{ $shift->user->name }}</th>
                                <td>
                                    <div class="weekly-member-icons">
                                        @foreach ($items as $key => [$label, $icon, $style])
                                            <div class="detail-member-status {{ $style }}{{ $shift->{$key} == 1 ? ' selected' : '' }}">
                                                <i class="fas {{ $icon }}" aria-hidden="true"></i>
                                                <span>{{ $label }}</span>
                                                <span class="visually-hidden">{{ $shift->{$key} == 1 ? 'あり' : 'なし' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if (!empty($shift->comment))
                                        <div class="detail-member-comment">
                                            <i class="far fa-comment" aria-hidden="true"></i> {{ $shift->comment }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-muted">シフト登録なし</td>
                            </tr>
                        @endforelse
                    </tbody>
                @endforeach
            </table>
        </div>
    </div>

    @include('weekly-detail-navigation', ['spacing' => 'mt-4'])
</div>
@endsection
