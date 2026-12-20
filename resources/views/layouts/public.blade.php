<x-layouts.public :title="$title ?? config('app.name')" :selection="isset($filter) ? $filter->parameters() : ($selection ?? [])">
  <div class="mx-auto max-w-300 px-5 py-12">
    @yield('content')
  </div>
</x-layouts.public>
