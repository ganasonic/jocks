<nav class="d-flex gap-4 {{ $spacing }}" aria-label="表示する週を移動">
    <a class="btn btn-outline-primary" href="{{ route('weekly-detail', ['date' => $previousWeek]) }}">前週</a>
    <a class="btn btn-outline-primary" href="{{ route('weekly-detail', ['date' => $nextWeek]) }}">翌週</a>
</nav>
