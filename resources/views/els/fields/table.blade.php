<div @include('crud::inc.field_wrapper_attributes') >

    <label>{!! $field['label'] !!}</label>
    @include('crud::inc.field_translatable_icon')

    <input class="array-json" type="hidden" id="{{ $field['name'] }}" name="{{ $field['name'] }}">

    <div class="array-container form-group">

        <table class="table table-bordered table-striped m-b-0">

            <thead>
            <tr>
                @foreach( $field['columns'] as $prop )
                    <th style="font-weight: 600!important;">
                        {{ $prop }}
                    </th>
                @endforeach
            </tr>
            </thead>

            <tbody class="table-striped">
            @foreach($variants as $variant)
                <tr class="array-row" id="{{$variant['id']}}">
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['sku']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['color_name']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['size']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['quantity']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['width']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['original_price']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['current_price']}}" disabled>
                    </td>
                    <td>
                        <input class="form-control input-sm" type="text" value="{{$variant['last_valued_cost']}}" disabled>
                    </td>

                    {{--<td>--}}
                        {{--<span class="btn btn-sm btn-default save_variant_changes">Save</span>--}}
                    {{--</td>--}}
                </tr>
            @endforeach

            </tbody>

        </table>

    </div>

</div>

{{-- ########################################## --}}
{{-- Extra CSS and JS for this particular field --}}
{{-- If a field type is shown multiple times on a form, the CSS and JS will only be loaded once --}}


{{-- FIELD CSS - will be loaded in the after_styles section --}}
@push('crud_fields_styles')
    {{-- @push('crud_fields_styles')
        {{-- YOUR CSS HERE --}}
@endpush

{{-- FIELD JS - will be loaded in the after_scripts section --}}
@push('after_scripts')
    <script>
        $('.save_variant_changes').on('click', function (e) {
          var productId = $(this).closest('form').attr('id');
          var $tr = $(this).closest('tr');
          var $inputs = $tr.find('input');
          var $values = $inputs.map(function (index, input) {
            return $(input).val();
          });
          var rowData = {
            variantId: $tr.attr('id'),
            size: $values[0],
            width: $values[1],
            current_price: $values[2],
            original_price: $values[3],
            sku: $values[4]
          };
          $.ajax({
            headers: {
              'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            type: "POST",
            url: '{{backpack_url()}}' + '/products/'  + productId + '/variant',
            data: rowData,
            success: function (data) {
              if (!data.hasOwnProperty('error')) {
                new PNotify({
                  title: "Info",
                  icon: false,
                  hide: true,
                  delay: 2000,
                  text: data,
                  type: "info"
                });
              } else {
                new PNotify({
                  title: "Error",
                  icon: false,
                  hide: true,
                  delay: 2000,
                  text: data.error,
                  type: "error"
                });
              }
            },
            dataType: 'json',
          });
        });

        {{--$('.delete_variant').on('click', function (e) {--}}
          {{--var productId = $(this).closest('form').attr('id'),--}}
            {{--$tr = $(this).closest('tr'),--}}
            {{--variantId = $tr.attr('id'),--}}
            {{--isDelete = confirm('Delete selected variant?');--}}
          {{--if (isDelete) {--}}
            {{--$.ajax({--}}
              {{--headers: {--}}
                {{--'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')--}}
              {{--},--}}
              {{--type: "DELETE",--}}
              {{--url: '{{backpack_url()}}' + '/products/' + productId + '/variant/' + variantId + '/delete',--}}
              {{--success: function (response) {--}}
                {{--if (!response.hasOwnProperty('error')) {--}}
                  {{--new PNotify({--}}
                    {{--title: "Info",--}}
                    {{--icon: false,--}}
                    {{--hide: true,--}}
                    {{--delay: 2000,--}}
                    {{--text: response.message,--}}
                    {{--type: "info",--}}
                  {{--});--}}
                  {{--$('table tr#' + variantId).remove();--}}
                {{--} else {--}}
                  {{--new PNotify({--}}
                    {{--title: "Error",--}}
                    {{--icon: false,--}}
                    {{--hide: true,--}}
                    {{--delay: 2000,--}}
                    {{--text: response.error,--}}
                    {{--type: "error"--}}
                  {{--});--}}
                {{--}--}}
              {{--},--}}
            {{--});--}}
          {{--}--}}
        {{--});--}}
    </script>
@endpush

{{-- End of Extra CSS and JS --}}
{{-- ########################################## --}}
