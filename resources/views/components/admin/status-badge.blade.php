@props([
    'status',
    'label',
    'type' => null,
    'record' => null,
    'options' => [],
    'confirmation' => null,
    'confirmedTotal' => null,
])
@php
    $tone = match (strtolower((string) $status)) {
        'paid', 'completed', 'confirmed', 'active', 'approved', 'picked_up', 'success' => 'success',
        'pending', 'waiting', 'menunggu', 'expire' => 'warning',
        'processing', 'ready_for_pickup', 'in_progress' => 'info',
        'canceled', 'cancel', 'failure', 'deny', 'rejected' => 'danger',
        default => 'secondary',
    };
    $isInteractive = filled($type) && filled($record) && count($options) > 1;
@endphp

@if ($isInteractive)
    <details class="admin-status-menu">
        <summary class="admin-status admin-status--{{ $tone }} admin-status-badge" aria-label="Ubah status: {{ $label }}">
            {{ $label }}
            <svg viewBox="0 0 16 16" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
        </summary>
        <div class="admin-status-menu-panel" role="menu">
            <p>Ubah status</p>
            @foreach ($options as $value => $optionLabel)
                <form method="POST" action="{{ route('admin.status.update', ['type' => $type, 'record' => $record]) }}" data-admin-status-form>
                    @csrf
                    <input type="hidden" name="status" value="{{ $value }}">
                    @if ($type === 'payment' && $value === 'paid')
                        <input type="hidden" name="confirmed_total" value="{{ number_format((float) $confirmedTotal, 2, '.', '') }}">
                    @endif
                    <button type="submit" role="menuitem" @class(['is-current' => (string) $status === (string) $value]) @if ((string) $status === (string) $value) disabled aria-current="true" @elseif ($type === 'payment' && $value === 'paid' && filled($confirmation)) data-confirm-payment="{{ $confirmation }}" @elseif (in_array($value, ['canceled', 'rejected'], true)) data-confirm-status="{{ $optionLabel }}" @endif>
                        <span>{{ $optionLabel }}</span>
                        @if ((string) $status === (string) $value)
                            <span aria-hidden="true">✓</span>
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </details>
@else
    <span {{ $attributes->merge(['class' => 'admin-status admin-status--' . $tone]) }}>{{ $label }}</span>
@endif
