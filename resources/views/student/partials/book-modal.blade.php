@can('book', $lesson)
    <x-modal id="book-{{ $lesson->id }}" title="Book this lesson" icon="calendar-plus" :tone="$lesson->type->color()">
        <div class="clay-inset" style="padding:1rem;margin-bottom:1.1rem">
            <div class="bold">{{ $lesson->type->label() }} with {{ $lesson->instructor->name }}</div>
            <div class="small text-2">{{ $lesson->starts_at->format('l d M Y') }} · {{ $lesson->starts_at->format('H:i') }}–{{ $lesson->ends_at->format('H:i') }} · {{ $lesson->location }}</div>
        </div>
        <form method="POST" action="{{ route('student.book.store', $lesson) }}">
            @csrf
            <input type="hidden" name="_modal" value="book-{{ $lesson->id }}">
            <x-field name="notes" label="Note for your instructor" :optional="true">
                <textarea id="notes" name="notes" maxlength="500" placeholder="e.g. I'd like to practise parallel parking">{{ old('_modal') === 'book-'.$lesson->id ? old('notes') : '' }}</textarea>
            </x-field>
            <p class="xs muted bold mt-1">Your instructor will confirm the booking. You can cancel free of charge up to {{ \App\Models\Lesson::STUDENT_CANCELLATION_HOURS }} hours before.</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close>Not now</button>
                <button type="submit" class="btn btn-primary"><x-icon name="check" :size="17" :stroke="3" /> Send request</button>
            </div>
        </form>
    </x-modal>
@endcan
