<!-- text input -->
<div @include('crud::inc.field_wrapper_attributes') >
    <label>{!! $field['label'] !!}</label>
    @include('crud::inc.field_translatable_icon')
    @if (! empty($field['value']))
        @foreach($field['value'] as $store)
            @foreach($store as $handle => $data)
                <div class="shopify_store">
                @foreach($data as $name => $domain)
                    @if ($name !== 'published_at')
                        <p>{{ $name }}</p>
                        <p style="margin-bottom: 5px;"><a href="https://{{ $domain }}/products/{{ $handle }}">{{ $domain }}</a><i
                                    class="fa fa-external-link"
                                    aria-hidden="true"></i></p>

                    @elseif ($name === 'published_at')
                        <p style="font-size: 0.8em;"><span>Last synced at: </span><span>{{ $domain }}</span></p>
                    @endif
                @endforeach
                </div>
            @endforeach
        @endforeach
    @else
        <p>Not publised yet.</p>
    @endif
</div>

@push('after_styles')
    <style>
        .shopify_store p:first-child {
            font-weight: 600;
            margin-bottom: 0;
        }

        .shopify_store p > a {
            color: black;
            padding-right: 5px;
        }

        .shopify_store p > i {
            font-size: 0.8em !important;
        }
    </style>
@endpush