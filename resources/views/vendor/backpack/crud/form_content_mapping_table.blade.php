<input type="hidden" name="http_referrer" value={{ old('http_referrer') ?? \URL::previous() ?? url($crud->route) }}>

@if ($crud->model->translationEnabled())
<input type="hidden" name="locale" value={{ $crud->request->input('locale')?$crud->request->input('locale'):App::getLocale() }}>
@endif

{{-- See if we're using tabs --}}
@if ($crud->tabsEnabled() && count($crud->getTabs()))
    @include('crud::inc.show_tabbed_fields')
    <input type="hidden" name="current_tab" value="{{ str_slug($crud->getTabs()[0], "") }}" />
@else
    <div class="box col-md-12 padding-10 p-t-20">
    @include('crud::inc.show_fields', ['fields' => $fields])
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
    jQuery('document').ready(function($){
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

      var updateFields = function (formData, url) {
        $.ajax({
          type: "PUT",
          url: url,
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

      var getProductsPageLink = function (data) {
        var link;
        var defaulPart = '&page=1&sortBy=DESC&limit=50';
        switch (data.table) {
          case 'colors':
            link = '{{backpack_url()}}'  + '/products?clsvenstyclr=' + data.clsvenstyclr + '&companyId=' + data.company_id + defaulPart;
            break;
          case 'color_families':
            link = '{{backpack_url()}}'  + '/products?colorFamilyId=' + data.id + '&companyId=' + data.company_id + defaulPart + '&colorName=' + data.color_name;
            break;
          case 'departments':
            link = '{{backpack_url()}}'  + '/products?departmentId=' + data.department_id + '&companyId=' + data.company_id + '&divisionId=' + data.division_id + defaulPart;
            break;
          case 'divisions':
            link = '{{backpack_url()}}'  + '/products?companyId=' + data.company_id + '&divisionId=' + data.division_id + defaulPart;
            break;
          case 'classes':
            link = '{{backpack_url()}}'  + '/products?departmentId=' + data.department_id
              + '&companyId=' + data.company_id
              + '&divisionId=' + data.division_id
              + '&classId=' + data.class_id
              + defaulPart;
            break;
          case 'sizes':
            link = '{{backpack_url()}}'  + '/products?sizeId=' + data.size_id
              + '&companyId=' + data.company_id
              + '&divisionId=' + data.div_id
              + '&vendorId=' + data.vendor_id
              + defaulPart;
            break;
          case 'size_families':
            link = '{{backpack_url()}}'  + '/products?sizeFamilyId=' + data.id + '&companyId=' + data.company_id + defaulPart;
            break;
          case 'tags':
            link = '{{backpack_url()}}'  + '/products?tagId=' + data.id + defaulPart;
            break;
          case 'tag-groups':
            link = '{{backpack_url()}}'  + '/products?tagGroupId=' + data.id + defaulPart;
            break;


        }

        return link;
      };

      // Save button has multiple actions: save and exit, save and edit, save and new
      var crudForm = $('#saveActions').parents('form');

      // Ctrl+S and Cmd+S trigger Save button click
      $(document).keydown(function(e) {
          if ((e.which == '115' || e.which == '83' ) && (e.ctrlKey || e.metaKey))
          {
              e.preventDefault();
              // alert("Ctrl-s pressed");
              $("button[type=submit]").trigger('click');
              return false;
          }
          return true;
      });

      // prevent duplicate entries on double-clicking the submit form
      crudForm.submit(function (event) {

        event.preventDefault();
        var $submitBtn = $("button[type=submit]");
        var formData = getFormData($(this));
        var idParts = $submitBtn.closest('form').attr('id').split("-");
        var page = idParts[1];
        var data = { company_id: formData.company_id};
        var url = '{{backpack_url()}}';

        switch (page) {
          case "colors":
            data.clsvenstyclr = formData.clsvenstyclr;
            data.color_name = formData.color_name;
            url = url + '/color/' + idParts[0];
            break;
          case "color_families":
            data.color_name = formData.color_name;
            data.color_family_name = formData.color_family_name;
            url = url + '/colorfamily/' + idParts[0];
            break;
          case "departments":
            data.department_id = formData.department_id;
            data.division_id = formData.division_id;
            data.department_name = formData.department_name;
            data.ava_tax_code = formData.ava_tax_code;
            url = url + '/department/' + idParts[0];
            break;
          case "divisions":
            data.division_id = formData.division_id;
            data.division_name = formData.division_name;
            url = url + '/division/' + idParts[0];
            break;
          case "classes":
            data.division_id = formData.division_id;
            data.department_id = formData.department_id;
            data.class_id = formData.class_id;
            data.class_name = formData.class_name;
            data.gender = formData.gender;
            data.category_name = formData.category_name;
            url = url + '/productclass/' + idParts[0];
            break;
          case "sizes":
            data.div_id = formData.div_id;
            data.vendor_id = formData.vendor_id;
            data.size_id = formData.size_id;
            data.size_family_id = formData.size_family_id;
            data.size_friendly_name = formData.size_friendly_name;
            data.size_width = formData.size_width;
            url = url + '/size/' + idParts[0];
            break;
          case "size_families":
            data.name = formData.name;
            url = url + '/sizefamily/' + idParts[0];
            break;
          case "tags":
            data.tag_group_id = formData.tag_group_id;
            data.name = formData.name;
            data.url = formData.url;
            url = url + '/tag/' + idParts[0];
            break;
          case "tag_groups":
            data.name = formData.name;
            url = url + '/taggroup/' + idParts[0];
            break;
        }

        $.ajax({
          type: "POST",
          url: url + '/products',
          data: data,
          success: function (data) {
            $submitBtn.prop('disabled', false);
            if (data.count > 0) {
              var productLink = getProductsPageLink(data);
              var text = 'There are '+ '<a target="_blank" href="'+ productLink +'">' + data.count + ' product(s)' + '</a>' + ' are going to be updated.';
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
                updateFields(formData, url);
              }).on('pnotify.cancel', function () {
              });
            } else {
              updateFields(formData, url);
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

        if( fieldOffset > scrollTolerance ){
            $('html, body').animate({scrollTop: (fieldOffset - 30)});
        }
      @endif

      // Add inline errors to the DOM
      @if ($crud->inlineErrorsEnabled() && $errors->any())

        window.errors = {!! json_encode($errors->messages()) !!};
        // console.error(window.errors);

        $.each(errors, function(property, messages){

            var normalizedProperty = property.split('.').map(function(item, index){
                    return index === 0 ? item : '['+item+']';
                }).join('');

            var field = $('[name="' + normalizedProperty + '[]"]').length ?
                        $('[name="' + normalizedProperty + '[]"]') :
                        $('[name="' + normalizedProperty + '"]'),
                        container = field.parents('.form-group');

            container.addClass('has-error');

            $.each(messages, function(key, msg){
                // highlight the input that errored
                var row = $('<div class="help-block">' + msg + '</div>');
                row.appendTo(container);

                // highlight its parent tab
                @if ($crud->tabsEnabled())
                var tab_id = $(container).parent().attr('id');
                $("#form_tabs [aria-controls="+tab_id+"]").addClass('text-red');
                @endif
            });
        });

      @endif

      $("a[data-toggle='tab']").click(function(){
          currentTabName = $(this).attr('tab_name');
          $("input[name='current_tab']").val(currentTabName);
      });

      });
    </script>
@endsection
