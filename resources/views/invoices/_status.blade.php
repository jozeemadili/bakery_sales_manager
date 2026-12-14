@php($map = ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success', 'proforma' => 'info', 'cancelled' => 'secondary'])
<span class="badge bg-{{ $map[$status] ?? 'secondary' }} {{ $status === 'partial' ? 'text-dark' : '' }}" @if($status === 'proforma') style="background:#dbeafe!important;color:#1d4ed8" @endif>{{ __(ucfirst($status)) }}</span>
