{{-- Label mengikuti DESAIN 9.1. Status tidak hanya warna: selalu ada teks. --}}
@props(['status'])
@php
  $labels = ['scheduled'=>'Terjadwal','live'=>'LIVE','break'=>'Istirahat','finished'=>'Selesai',
             'postponed'=>'Ditunda','cancelled'=>'Dibatalkan','suspended'=>'Dihentikan sementara'];
  $live = $status === 'live';
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold',
  'bg-midnight text-lime' => $live, 'bg-line-subtle text-midnight' => ! $live]) }}>
  @if ($live)<span class="size-2 rounded-full bg-lime"></span>@endif
  {{ $labels[$status] ?? $status }}
</span>
