<!-- text input -->
<div @include('crud::inc.field_wrapper_attributes') >
    <label>{!! $field['label'] !!}</label>
    @include('crud::inc.field_translatable_icon')
    <input type="text" id="autocomplete" class="form-control"><span></span>
    <input hidden="hidden" type="text" id="tags-storage" data-removed-tags="[]" data-new-tags="[]" />
    <input hidden="hidden" type="text"  id="company_id" value="{{ $entry->company_id }}" name="companyId" />
    <div class="tags-wrapper">
        @foreach($field['value'] as $tag)
            <span class="Polaris-Tag product-tag-with-remove">
                <span title="{{ $tag['tags'] }}" class="Polaris-Tag__TagText">{{ $tag['tags']}}</span>
                <button type="button" data-tag-id={{ $tag['id'] }} aria-label="Remove {{ $tag['tags'] }}" class="Polaris-Tag__Button remove-tag">
                    <span class="Polaris-Icon">
                        <svg viewBox="0 0 20 20" class="Polaris-Icon__Svg" focusable="false" aria-hidden="true">
                            <path d="M11.414 10l4.293-4.293a.999.999 0 1 0-1.414-1.414L10 8.586 5.707 4.293a.999.999 0 1 0-1.414 1.414L8.586 10l-4.293 4.293a.999.999 0 1 0 1.414 1.414L10 11.414l4.293 4.293a.997.997 0 0 0 1.414 0 .999.999 0 0 0 0-1.414L11.414 10z"
                                  fill-rule="evenodd"></path>
                        </svg>
                    </span>
                </button>
            </span>
        @endforeach
    </div>
    {{-- HINT --}}
    @if (isset($field['hint']))
        <p class="help-block">{!! $field['hint'] !!}</p>
    @endif
</div>

@push('after_styles')
    <style>
        .product-tag {
            margin: 2px 0;
            padding-right: 0.8rem;
        }
        .product-tag-with-remove {
            margin: 2px 4px 2px 0;
        }

        .autocomplete-suggestions {
            -webkit-box-sizing: border-box;
            -moz-box-sizing: border-box;
            box-sizing: border-box;
            background: #FFF;
            cursor: default;
            overflow: auto;
            -webkit-box-shadow: 1px 3px 2px rgba(50, 50, 50, 0.64);
            -moz-box-shadow: 1px 3px 2px rgba(50, 50, 50, 0.64);
            box-shadow: 1px 3px 2px rgba(50, 50, 50, 0.64);
            border-left: 1px solid #3c8dbc;
            border-right: 1px solid #3c8dbc;
            border-bottom: 1px solid #3c8dbc;
        }

        .autocomplete-suggestion {
            padding: 2px 5px;
            white-space: nowrap;
            overflow: hidden;
        }

        .autocomplete-no-suggestion {
            padding: 2px 5px;
        }

        .autocomplete-selected {
            background: #F0F0F0;
        }

        .autocomplete-suggestions strong {
            font-weight: bold;
            color: #000;
        }

        .autocomplete-suggestions::-webkit-scrollbar {
            width: 4px;
        }

        /* Track */
        .autocomplete-suggestions::-webkit-scrollbar-track {
            background: #f1f1f1;
            -webkit-border-radius: 3px;
            -moz-border-radius: 3px;
            border-radius: 3px;
        }

        /* Handle */
        .autocomplete-suggestions::-webkit-scrollbar-thumb {
            background: #aaa;
            -webkit-border-radius: 3px;
            -moz-border-radius: 3px;
            border-radius: 3px;
        }

        /* Handle on hover */
        .autocomplete-suggestions::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        .autocomplete-suggestion {
            padding: 7px;
        }

        .autocomplete-suggestion:before {
            font: normal normal normal 14px/1 FontAwesome;
            content: "\f055";
            padding-right: 5px;
        }

        .autocomplete-group {
            padding: 2px 5px;
            font-weight: bold;
            font-size: 16px;
            color: #000;
            display: block;
            border-bottom: 1px solid #000;
        }

        #autocomplete {
            margin: 5px 0;
        }

        #autocomplete+span {
            top: 40px;
            right: 25px;
            position: absolute;
            font: normal normal normal 14px/1 FontAwesome;
        }
        #autocomplete+span::after {
            content: "\f002";
        }
    </style>
@endpush

