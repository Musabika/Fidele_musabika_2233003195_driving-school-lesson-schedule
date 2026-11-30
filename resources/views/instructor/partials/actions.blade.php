{{-- Contextual actions for one lesson; each button only appears when the policy allows it. --}}
@php($id = $lesson->id)
@can('confirm', $lesson)
    <form method="POST" action="{{ route('instructor.lessons.confirm', $lesson) }}" class="inline">
        @csrf @method('PATCH')
        <button type="submit" class="btn btn-mint btn-sm"><x-icon name="check" :size="15" :stroke="3" /> Accept</button>
    </form>
    <button type="button" class="btn btn-soft-pink btn-sm" data-open="reject-{{ $id }}"><x-icon name="x" :size="15" :stroke="3" /> Decline</button>

    <x-modal id="reject-{{ $id }}" title="Decline this request?" icon="x-circle" tone="pink">
        <p class="modal-text">{{ $lesson->student?->name }}'s request for {{ $lesson->starts_at->format('D d M, H:i') }} will be declined and the slot becomes open for other students again.</p>
        <form method="POST" action="{{ route('instructor.lessons.reject', $lesson) }}" class="modal-actions">
            @csrf @method('PATCH')
            <button type="button" class="btn btn-ghost" data-close>Keep request</button>
            <button type="submit" class="btn btn-pink">Decline request</button>
        </form>
    </x-modal>
@endcan

@can('complete', $lesson)
    <a href="{{ route('instructor.lessons.show', $lesson) }}#complete" class="btn btn-primary btn-sm"><x-icon name="award" :size="15" /> Add feedback</a>
@endcan

@unless($compact ?? false)
    @can('update', $lesson)
        <a href="{{ route('instructor.lessons.edit', $lesson) }}" class="btn btn-ghost btn-sm"><x-icon name="pencil" :size="15" /> Edit</a>
    @endcan

    @can('delete', $lesson)
        <button type="button" class="btn btn-soft-pink btn-sm" data-open="delete-{{ $id }}"><x-icon name="trash" :size="15" /> Delete</button>
        <x-modal id="delete-{{ $id }}" title="Delete this slot?" icon="trash" tone="pink">
            <p class="modal-text">The open slot on {{ $lesson->starts_at->format('l d M Y, H:i') }} will be removed permanently. Nobody has booked it yet.</p>
            <form method="POST" action="{{ route('instructor.lessons.destroy', $lesson) }}" class="modal-actions">
                @csrf @method('DELETE')
                <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                <button type="submit" class="btn btn-pink">Delete slot</button>
            </form>
        </x-modal>
    @endcan

    @if($lesson->student_id)
        @can('cancel', $lesson)
            <button type="button" class="btn btn-soft-pink btn-sm" data-open="cancel-{{ $id }}"><x-icon name="x-circle" :size="15" /> Cancel lesson</button>
            <x-modal id="cancel-{{ $id }}" title="Cancel this lesson?" icon="alert" tone="pink">
                <p class="modal-text">{{ $lesson->student?->name }} will see the lesson as cancelled together with your reason.</p>
                <form method="POST" action="{{ route('instructor.lessons.cancel', $lesson) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="_modal" value="cancel-{{ $id }}">
                    <x-field name="reason" label="Reason for the student">
                        <input id="reason" type="text" name="reason" required maxlength="255" value="{{ old('_modal') === 'cancel-'.$id ? old('reason') : '' }}"
                               placeholder="e.g. Vehicle under maintenance">
                    </x-field>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Keep lesson</button>
                        <button type="submit" class="btn btn-pink">Cancel lesson</button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @endif
@endunless
