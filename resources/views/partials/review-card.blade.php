<article class="clay-inset review-card">
    <div class="row between">
        <div class="row" style="gap:.6rem">
            @php($author = ($showFullName ?? false) ? $review->student?->name : $review->authorDisplayName())
            <x-avatar :user="$review->student" :size="34" :label="$author" />
            <div>
                <div class="bold small">{{ $author }}</div>
                <div class="xs muted bold">{{ $review->lesson?->type->label() }} · {{ $review->created_at->diffForHumans() }}</div>
            </div>
        </div>
        <x-stars :rating="$review->rating" :size="15" />
    </div>
    @if($review->comment)<p class="small text-2 mt-1" style="font-weight:600">“{{ $review->comment }}”</p>@endif
</article>
