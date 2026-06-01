<input type="hidden" name="http_referrer" value={{ old('http_referrer') ?? \URL::previous() ?? url($crud->route) }}>

@if ($crud->model->translationEnabled())
    <input type="hidden" name="locale"
           value={{ $crud->request->input('locale')?$crud->request->input('locale'):App::getLocale() }}>
@endif

{{-- See if we're using tabs --}}
@if ($crud->tabsEnabled() && count($crud->getTabs()))
    @include('crud::inc.show_tabbed_fields')
    <input type="hidden" name="current_tab" value="{{ str_slug($crud->getTabs()[0], "") }}"/>
@else
    <div class="box col-md-12 padding-10 p-t-20">
        @include('crud::inc.show_fields', ['fields' => $fields])

        <div class="form-group col-xs-12 vendor-stores">
            <div class="checkbox">
                @foreach($stores as $store)
                    <label>
                        <input type="checkbox" value={{ $store['id'] }}
                               name="store"
                               @if ($store['checked'])
                                       checked="checked"
                               @endif
                        >{{ $store['name'] }}
                    </label>
                @endforeach
            </div>
        </div>

    </div>
@endif

{{-- Define blade stacks so css and js can be pushed from the fields to these sections. --}}

@section('after_styles')
    <link rel="stylesheet" href="{{ asset('vendor/backpack/crud/css/crud.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/backpack/crud/css/form.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/backpack/crud/css/'.$action.'.css') }}">
    <!-- CRUD FORM CONTENT - crud_fields_styles stack -->
    @stack('crud_fields_styles')
@endsection

@section('after_scripts')
    <script src="{{ asset('vendor/backpack/crud/js/crud.js') }}"></script>
    <script src="{{ asset('vendor/backpack/crud/js/form.js') }}"></script>
    <script src="{{ asset('vendor/backpack/crud/js/'.$action.'.js') }}"></script>

    <!-- CRUD FORM CONTENT - crud_fields_scripts stack -->
    @stack('crud_fields_scripts')

    <script>
      jQuery('document').ready(function ($) {
        function getFormData($form){
          var unindexed_array = $form.serializeArray();
          var indexed_array = {};

          $.map(unindexed_array, function(n, i){
            if (!indexed_array.hasOwnProperty('stores')) {
              indexed_array['stores'] = [];
            }
            if (n[['name']] === 'store') {
              indexed_array['stores'].push(n['value']);
            }
            indexed_array[n['name']] = n['value'];
          });

          return indexed_array;
        }
        // Save button has multiple actions: save and exit, save and edit, save and new
        var crudForm = $('#saveActions').parents('form');

        // Ctrl+S and Cmd+S trigger Save button click
        $(document).keydown(function (e) {
          if ((e.which == '115' || e.which == '83') && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            // alert("Ctrl-s pressed");
            $("button[type=submit]").trigger('click');
            return false;
          }
          return true;
        });

        var getProductsPageLink = function (data) {
          var defaulPart = '&page=1&sortBy=DESC&limit=50';
          return '{{backpack_url()}}'  + '/products?vendorName=' + data.vendorName + '&vendorId=' + data.vendorId  + '&companyId=' + data.companyId + defaulPart;
        };

        var updateVendor = function (formData) {
          var vendorId = $("button[type=submit]").closest('form').attr('id');
          $.ajax({
            type: "PUT",
            url: '{{backpack_url()}}' + '/vendor/'  + vendorId,
            data: formData,
            success: function (response) {
              if (!response.hasOwnProperty('error')) {
                new PNotify({
                  title: "Info",
                  icon: false,
                  hide: true,
                  delay: 2000,
                  text: response.message,
                  type: "info"
                });
              } else {
                new PNotify({
                  title: "Error",
                  icon: false,
                  hide: true,
                  delay: 2000,
                  text: response.error,
                  type: "error"
                });
              }
            },
            dataType: 'json',
          });
        };

        // prevent duplicate entries on double-clicking the submit form
        crudForm.submit(function (event) {
          event.preventDefault();
          var $submitBtn = $("button[type=submit]");
          var vendorId = $submitBtn.closest('form').attr('id');
          var formData = getFormData($(this));
          $.ajax({
            type: "POST",
            url: '{{backpack_url()}}' + '/vendor/'  + vendorId + '/products',
            data: {
              'stores': formData.stores,
              'id': formData.id,
              'brand_name': formData.brand_name,
              '_token': formData._token,
            },
            success: function (response) {
              $submitBtn.prop('disabled', false);
              if (response.productsAmount > 0) {
                var text = '';
                var productLink = getProductsPageLink(response);
                if (response.publishedStoreNames.length > 0 || response.unpublishedStoreNames.length > 0) {
                  text = response.publishedStoreNames.length > 0
                    ? 'There are ' + response.productsAmount + ' products are going to be published on '
                    + response.publishedStoreNames.join('; ') + ' store(s). \n': '';
                  text += response.unpublishedStoreNames.length > 0
                    ? 'There are ' + response.productsAmount + ' products are going to be unpublished on '
                    + response.unpublishedStoreNames.join('; ') + ' store(s). \n': '';
                }

                if(response.vendorName) {
                  text += 'There are '+ '<a target="_blank" href="'+ productLink +'">' + response.productsAmount + ' product(s)' + '</a>' + ' are going to be updated.';
                }

                (new PNotify({
                  title: 'Confirm action',
                  text: text,
                  delay: 120000,
                  addclass: 'confirm_action',
                  stack: {"dir1": "down", "dir2": "right", 'modal': true},
                  confirm: {
                    confirm: true,
                  },
                  buttons: {
                    closer: false,
                    sticker: false
                  },
                })).get().on('pnotify.confirm', function () {
                  updateVendor(formData);
                }).on('pnotify.cancel', function () {
                });
              } else {
                updateVendor(formData);
              }
            },
            dataType: 'json',
          });

          $submitBtn.prop('disabled', true);
        });

        // Place the focus on the first element in the form
          @if( $crud->autoFocusOnFirstField )
                  @php
                      $focusField = array_first($fields, function($field) {
                          return isset($field['auto_focus']) && $field['auto_focus'] == true;
                      });
                  @endphp

                  @if ($focusField)
                  @php
                      $focusFieldName = !is_iterable($focusField['value']) ? $focusField['name'] : ($focusField['name'] . '[]');
                  @endphp
            window.focusField = $('[name="{{ $focusFieldName }}"]').eq(0),
                  @else
        var focusField = $('form').find('input, textarea, select').not('[type="hidden"]').eq(0),
                  @endif

                  fieldOffset = focusField.offset().top,
          scrollTolerance = $(window).height() / 2;

        focusField.trigger('focus');

        if (fieldOffset > scrollTolerance) {
          $('html, body').animate({scrollTop: (fieldOffset - 30)});
        }
          @endif

        // Add inline errors to the DOM
          @if ($crud->inlineErrorsEnabled() && $errors->any())

            window.errors = {!! json_encode($errors->messages()) !!};
        // console.error(window.errors);

        $.each(errors, function (property, messages) {

          var normalizedProperty = property.split('.').map(function (item, index) {
            return index === 0 ? item : '[' + item + ']';
          }).join('');

          var field = $('[name="' + normalizedProperty + '[]"]').length ?
            $('[name="' + normalizedProperty + '[]"]') :
            $('[name="' + normalizedProperty + '"]'),
            container = field.parents('.form-group');

          container.addClass('has-error');

          $.each(messages, function (key, msg) {
            // highlight the input that errored
            var row = $('<div class="help-block">' + msg + '</div>');
            row.appendTo(container);

            // highlight its parent tab
                      @if ($crud->tabsEnabled())
            var tab_id = $(container).parent().attr('id');
            $("#form_tabs [aria-controls=" + tab_id + "]").addClass('text-red');
              @endif
          });
        });

          @endif

          $("a[data-toggle='tab']").click(function () {
            currentTabName = $(this).attr('tab_name');
            $("input[name='current_tab']").val(currentTabName);
          });

      });
    </script>
@endsection
