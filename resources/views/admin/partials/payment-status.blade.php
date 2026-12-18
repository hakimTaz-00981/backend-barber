@php
$map = [
    'unpaid'   => ['label' => 'Belum Bayar', 'class' => 'badge-amber'],
    'paid'     => ['label' => 'Lunas',       'class' => 'badge-green'],
    'refunded' => ['label' => 'Dikembalikan','class' => 'badge-zinc'],
];
$item = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-zinc'];
@endphp
<span class="badge {{ $item['class'] }}">{{ $item['label'] }}</span>
