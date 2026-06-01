<!-- text input -->
<div @include('crud::inc.field_wrapper_attributes') >
    <label>{!! $field['label'] !!}</label>
    @include('crud::inc.field_translatable_icon')
    <div class="automatic-tags-wrapper">
        @foreach($field['value'] as $tag)
            <span class="Polaris-Tag product-tag">
                <span title="{{ $tag }}" class="Polaris-Tag__TagText">{{ $tag }}</span>
            </span>
        @endforeach
    </div>
    {{-- HINT --}}
    @if (isset($field['hint']))
        <p class="help-block">{!! $field['hint'] !!}</p>
    @endif
</div>

