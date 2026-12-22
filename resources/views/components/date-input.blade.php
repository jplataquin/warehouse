@props([
    'name',
    'value' => null,
    'required' => false,
    'id' => null,
])

@php
    $id = $id ?? $name ?? 'date_' . uniqid();
    $month = '';
    $day = '';
    $year = '';

    if ($value) {
        try {
            $parsed = \Carbon\Carbon::parse($value);
            $month = $parsed->format('m');
            $day = $parsed->format('d');
            $year = $parsed->format('Y');
            $value = $parsed->format('Y-m-d');
        } catch (\Exception $e) {
            // Keep empty if invalid
        }
    }
@endphp

<div class="multi-part-date-container d-inline-block" data-date-container>
    <div class="input-group">
        <input type="text" 
               inputmode="numeric" 
               pattern="[0-9]*" 
               maxlength="2" 
               class="form-control text-center date-part-month px-1" 
               placeholder="MM" 
               value="{{ $month }}" 
               style="max-width: 45px;" 
               aria-label="Month"
               {{ $required ? 'required' : '' }}>
        <span class="input-group-text px-1 bg-transparent border-start-0 border-end-0 text-muted">/</span>
        <input type="text" 
               inputmode="numeric" 
               pattern="[0-9]*" 
               maxlength="2" 
               class="form-control text-center date-part-day px-1 border-start-0" 
               placeholder="DD" 
               value="{{ $day }}" 
               style="max-width: 45px;" 
               aria-label="Day"
               {{ $required ? 'required' : '' }}>
        <span class="input-group-text px-1 bg-transparent border-start-0 border-end-0 text-muted">/</span>
        <input type="text" 
               inputmode="numeric" 
               pattern="[0-9]*" 
               maxlength="4" 
               class="form-control text-center date-part-year px-1 border-start-0" 
               placeholder="YYYY" 
               value="{{ $year }}" 
               style="max-width: 65px;" 
               aria-label="Year"
               {{ $required ? 'required' : '' }}>
    </div>
    <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}">
    <div class="invalid-feedback d-none date-error-feedback small">
        Please enter a valid date.
    </div>
</div>
