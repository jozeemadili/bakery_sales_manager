@php($map = ['pending' => ['warning', 'Waiting for station'], 'received' => ['success', 'Received'], 'discrepancy' => ['danger', 'Received with shortage']])
<span class="badge bg-{{ $map[$status][0] ?? 'secondary' }} {{ $status === 'pending' ? 'text-dark' : '' }}">{{ __($map[$status][1] ?? $status) }}</span>
