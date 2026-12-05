{{-- Payment status of a booked lesson + record / undo actions (instructor & office). --}}
@if($lesson->student_id && $lesson->status !== \App\Enums\LessonStatus::Available)
    <section class="card">
        <div class="card-head">
            <h2><span class="blob blob-sm tone-mint"><x-icon name="wallet" :size="17" /></span> Payment</h2>
            @if($lesson->isPaid())
                <span class="badge badge-green">Paid</span>
            @else
                <span class="badge badge-amber">Unpaid</span>
            @endif
        </div>

        <div class="row between">
            <span class="text-2 bold">Amount</span>
            <span class="price">{{ number_format($lesson->price) }}<small>{{ config('driving.currency') }}</small></span>
        </div>

        @if($lesson->isPaid())
            <div class="clay-inset mt-2" style="padding:.85rem 1rem;display:grid;gap:.35rem">
                <span class="meta-line"><x-icon :name="$lesson->payment_method?->icon() ?? 'wallet'" :size="15" /> {{ $lesson->payment_method?->label() }}@if($lesson->payment_reference) · ref. {{ $lesson->payment_reference }}@endif</span>
                <span class="meta-line"><x-icon name="clock" :size="15" /> {{ $lesson->paid_at->format('d M Y, H:i') }}@if($lesson->paymentRecorder) · by {{ $lesson->paymentRecorder->name }}@endif</span>
            </div>
            <div class="row-wrap mt-2">
                <a href="{{ route('payments.receipt', $lesson) }}" class="btn btn-ghost btn-sm" target="_blank"><x-icon name="book" :size="15" /> Receipt {{ $lesson->receiptNumber() }}</a>
                @can('recordPayment', $lesson)
                    <button type="button" class="btn btn-soft-pink btn-sm" data-open="unpay-{{ $lesson->id }}"><x-icon name="x" :size="15" /> Mark unpaid</button>
                @endcan
            </div>

            @can('recordPayment', $lesson)
                <x-modal id="unpay-{{ $lesson->id }}" title="Remove this payment?" icon="alert" tone="pink">
                    <p class="modal-text">Use this only if the payment was recorded by mistake. The lesson will show as unpaid again.</p>
                    <form method="POST" action="{{ route('payments.destroy', $lesson) }}" class="modal-actions">
                        @csrf @method('DELETE')
                        <button type="button" class="btn btn-ghost" data-close>Keep payment</button>
                        <button type="submit" class="btn btn-pink">Mark unpaid</button>
                    </form>
                </x-modal>
            @endcan
        @else
            @can('recordPayment', $lesson)
                <button type="button" class="btn btn-mint btn-block mt-2" data-open="pay-{{ $lesson->id }}"><x-icon name="check" :size="16" :stroke="3" /> Record payment</button>

                <x-modal id="pay-{{ $lesson->id }}" title="Record payment" icon="wallet" tone="mint">
                    <p class="modal-text">{{ $lesson->student?->name }} paid <strong>{{ number_format($lesson->price) }} {{ config('driving.currency') }}</strong> for this lesson.</p>
                    <form method="POST" action="{{ route('payments.store', $lesson) }}" class="form">
                        @csrf
                        <input type="hidden" name="_modal" value="pay-{{ $lesson->id }}">
                        <div class="field">
                            <span class="label">Method</span>
                            <div class="tiles tiles-2">
                                @foreach(\App\Enums\PaymentMethod::cases() as $method)
                                    <label class="tile tone-mint">
                                        <input type="radio" name="payment_method" value="{{ $method->value }}" @checked(old('payment_method', 'cash') === $method->value)>
                                        <span class="tile-body"><x-icon :name="$method->icon()" :size="17" /> {{ $method->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <x-field name="payment_reference" label="Reference" :optional="true" hint="e.g. the mobile money transaction ID.">
                            <input id="payment_reference" type="text" name="payment_reference" maxlength="100" value="{{ old('payment_reference') }}">
                        </x-field>
                        <div class="modal-actions" style="margin-top:0">
                            <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                            <button type="submit" class="btn btn-mint">Record payment</button>
                        </div>
                    </form>
                </x-modal>
            @endcan
        @endif
    </section>
@endif
