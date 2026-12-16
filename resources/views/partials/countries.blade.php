@php
// Names live in app/Support/country-names.php
$countries = \App\Support\Countries::forCurrentLanguage();
@endphp

@php
    $selected = $selected ?? old('country');
@endphp
@foreach($countries as $code => $name)
    <option value="{{ $code }}" {{ $selected == $code ? 'selected' : '' }}>{{ $name }}</option>
@endforeach
