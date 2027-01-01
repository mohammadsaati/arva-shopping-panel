@props([
    'name',
    'options'  => [],
    'selected' => null,
    'label'    => null,
    'disabled' => false,
    'required' => false,
    'inline'   => false,
    'hint'     => null,
    'class'    => '',
    'optionsClass' => '',
    'swatches' => [],
    'formId' => null,
])

@php
    $oldValue = old($name, $selected);
    $feedbackId = 'radio_' . str_replace(['.', '[', ']'], '_', $name) . '_feedback';
    $hasError = $errors->has($name);
@endphp

<fieldset class="ui-field flex flex-col gap-1 {{ $class }}" @if($hasError || $hint) aria-describedby="{{ $feedbackId }}" @endif>
    @if($label)
        <legend class="form-label">{{ $label }}</legend>
    @endif

    <div class="{{ $optionsClass ?: ($inline ? 'flex flex-wrap gap-4' : 'flex flex-col gap-2') }}">
        @foreach($options as $optValue => $optLabel)
            @php
                $radioId = 'radio_' . str_replace(['.', '[', ']'], '_', $name) . '_' . $optValue;
                $swatch = $swatches[$optValue] ?? null;
                $hasSwatch = is_string($swatch) && preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{6})\z/i', $swatch) === 1;
            @endphp
            <label class="flex items-center gap-2 cursor-pointer {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}" @if($hasSwatch) title="{{ $optLabel }}" @endif>
                <input
                    type="radio"
                    id="{{ $radioId }}"
                    name="{{ $name }}"
                    value="{{ $optValue }}"
                    @if($formId) form="{{ $formId }}" @endif
                    @if((string) $oldValue === (string) $optValue) checked @endif
                    @if($disabled) disabled @endif
                    @if($required) required @endif
                    @if($hasError) aria-invalid="true" @endif
                    class="radio"
                />
                @if($hasSwatch)
                    <span class="ui-radio-swatch" style="--radio-swatch: {{ $swatch }}" aria-hidden="true"></span>
                    <span class="sr-only">{{ $optLabel }}</span>
                @else
                    <span class="radio-label">{{ $optLabel }}</span>
                @endif
            </label>
        @endforeach
    </div>

    @if($hint && ! $hasError)
        <p id="{{ $feedbackId }}" class="form-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $feedbackId }}" class="text-danger text-xs mt-0.5" role="alert">{{ $message }}</p>
    @enderror
</fieldset>
