@props(['name', 'options' => [], 'value' => null])

<select
    name="{{ $name }}"
    id="{{ $attributes->get('id', $name) }}"
    {{ $attributes->except('id')->class('block h-11 w-full rounded-xl border-2 border-[#b3838a] bg-white pl-4 text-[15px] text-ink transition focus:border-accent focus:ring-accent') }}
>
    @foreach ($options as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
    @endforeach
</select>
