@php($map = ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success'])
<span class="badge bg-{{ $map[$status] ?? 'secondary' }} {{ $status === 'partial' ? 'text-dark' : '' }}">{{ __(ucfirst($status)) }}</span>
