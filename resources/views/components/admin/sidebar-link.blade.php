@props(['href', 'active' => false])
<a href="{{ $href }}" @if($active) aria-current="page" @endif
   {{ $attributes->class(['block rounded-full px-4 py-2.5', 'bg-lime font-semibold text-midnight' => $active, 'hover:text-white' => ! $active]) }}>{{ $slot }}</a>
