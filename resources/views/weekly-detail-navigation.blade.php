<nav class="d-flex gap-4 {{ $spacing }}" aria-label="表示する週を移動" data-weekly-navigation>
    <a class="btn btn-outline-primary" href="{{ route('weekly-detail', ['date' => $previousWeek, 'tab' => $activeTab]) }}">前週</a>
    <a class="btn btn-outline-primary" href="{{ route('weekly-detail', ['date' => $nextWeek, 'tab' => $activeTab]) }}">翌週</a>
</nav>
