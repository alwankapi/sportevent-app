{{-- Ringkasan error; tiap item menaut ke field terkait. Fokus dipindah ke sini saat muncul. --}}
@if ($errors->any())
  <div role="alert" tabindex="-1" x-data x-init="$el.focus()" wire:key="error-summary-{{ md5(json_encode($errors->keys())) }}"
       class="rounded-card border-2 border-danger bg-white p-5">
    <p class="font-semibold text-danger">Periksa {{ $errors->count() }} isian berikut:</p>
    @php($isAdmin = request()->routeIs('internal.*'))
    <ul @class(['mt-2 space-y-1 text-sm text-midnight', 'list-disc pl-5' => ! $isAdmin])>
      @foreach ($errors->messages() as $key => $messages)
        <li>
          @if ($key === 'form')
            {{ $messages[0] }}
          @else
            <a href="#field-{{ str_replace('.', '-', $key) }}" @class([
              'inline-flex min-h-11 items-center gap-2 rounded-xl px-2 font-medium hover:bg-danger/10 hover:text-danger' => $isAdmin,
              'underline hover:text-danger' => ! $isAdmin,
            ])>
              @if ($isAdmin)<x-ui.icon name="edit" class="text-danger" />@endif
              {{ $messages[0] }}
            </a>
          @endif
        </li>
      @endforeach
    </ul>
  </div>
@endif
