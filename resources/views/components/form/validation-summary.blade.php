{{-- Ringkasan error; tiap item menaut ke field terkait. Fokus dipindah ke sini saat muncul. --}}
@if ($errors->any())
  <div role="alert" tabindex="-1" x-data x-init="$el.focus()" wire:key="error-summary-{{ md5(json_encode($errors->keys())) }}"
       class="rounded-card border-2 border-danger bg-white p-5">
    <p class="font-semibold text-danger">Periksa {{ $errors->count() }} isian berikut:</p>
    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-midnight">
      @foreach ($errors->messages() as $key => $messages)
        <li>@if ($key === 'form'){{ $messages[0] }}@else<a class="underline hover:text-danger" href="#field-{{ str_replace('.', '-', $key) }}">{{ $messages[0] }}</a>@endif</li>
      @endforeach
    </ul>
  </div>
@endif
