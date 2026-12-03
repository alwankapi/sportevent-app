@props(['label' => '', 'name' => '', 'options' => [], 'required' => false, 'error' => '', 'placeholder' => 'Pilih...'])

<div class="space-y-1.5">
    @if($label)
    <label for="{{ $name }}" class="block text-sm font-medium text-text-primary">
        {{ $label }}
        @if($required)<span class="text-destructive">*</span>@endif
    </label>
    @endif
    
    <select 
        id="{{ $name }}"
        name="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-border bg-white px-4 py-2.5 text-sm text-text-primary focus:border-midnight focus:outline-none focus:ring-2 focus:ring-midnight focus:ring-offset-1 disabled:opacity-60 disabled:cursor-not-allowed' . ($error ? ' border-destructive focus:border-destructive focus:ring-destructive' : '')]) }}
    >
        @if($placeholder)
        <option value="">{{ $placeholder }}</option>
        @endif
        
        @foreach($options as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
    
    @if($error)
    <p class="text-xs text-destructive mt-1" role="alert">{{ $error }}</p>
    @endif
</div>
