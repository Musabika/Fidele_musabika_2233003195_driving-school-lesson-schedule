{{-- Rating summary: big average + 5→1 star breakdown. Expects $summary from ReviewService::summaryFor() --}}
<div class="review-summary">
    <div class="review-score">
        <strong>{{ $summary['average'] !== null ? number_format($summary['average'], 1) : '—' }}</strong>
        <x-stars :rating="(int) round($summary['average'] ?? 0)" :size="18" />
        <span class="xs muted bold">{{ $summary['count'] }} {{ Str::plural('review', $summary['count']) }}</span>
    </div>
    <div class="hbars" style="flex:1;gap:.5rem">
        @foreach($summary['breakdown'] as $stars => $count)
            <div class="hbar" style="grid-template-columns:44px minmax(0,1fr) 28px">
                <span class="name bold">{{ $stars }} <x-icon name="star" :size="13" :stroke="0" style="fill:var(--lemon)" /></span>
                <span class="track"><span class="fill" style="width: {{ $summary['count'] ? $count / $summary['count'] * 100 : 0 }}%; background: var(--lemon)"></span></span>
                <span class="num">{{ $count }}</span>
            </div>
        @endforeach
    </div>
</div>
