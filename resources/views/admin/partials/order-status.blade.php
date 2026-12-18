@php
$map = [
    'pending'    => ['label' => 'Pending',    'class' => 'badge-amber'],
    'confirmed'  => ['label' => 'Dikonfirmasi','class' => 'badge-blue'],
    'processing' => ['label' => 'Diproses',   'class' => 'badge-purple'],
    'shipped'    => ['label' => 'Dikirim',    'class' => 'badge-blue'],
    'delivered'  => ['label' => 'Diterima',   'class' => 'badge-green'],
    'cancelled'  => ['label' => 'Dibatalkan', 'class' => 'badge-red'],
    'returned'   => ['label' => 'Dikembalikan','class' => 'badge-zinc'],
];
$item = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-zinc'];
@endphp
<span class="badge {{ $item['class'] }}">{{ $item['label'] }}</span>
