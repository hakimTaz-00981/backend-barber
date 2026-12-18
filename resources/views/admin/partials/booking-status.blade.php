@php
$map = [
    'pending'     => ['label' => 'Pending',      'class' => 'badge-amber'],
    'confirmed'   => ['label' => 'Dikonfirmasi', 'class' => 'badge-blue'],
    'in_progress' => ['label' => 'Berlangsung',  'class' => 'badge-purple'],
    'completed'   => ['label' => 'Selesai',      'class' => 'badge-green'],
    'cancelled'   => ['label' => 'Dibatalkan',   'class' => 'badge-red'],
    'no_show'     => ['label' => 'Tidak Hadir',  'class' => 'badge-zinc'],
];
$item = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-zinc'];
@endphp
<span class="badge {{ $item['class'] }}">{{ $item['label'] }}</span>
