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
        function getFormData($form) {
          var unindexed_array = $form.serializeArray();
          var indexed_array = {};

          $.map(unindexed_array, function (n, i) {
            indexed_array[n['name']] = n['value'];
          });

          return indexed_array;
        }

        var $submitBtn = $("button[type=submit]");
        var productId = $submitBtn.closest('form').attr('id');
        // Save button has multiple actions: save and exit, save and edit, save and new
        var saveActions = $('#saveActions'),
          crudForm = saveActions.parents('form'),
          saveActionField = $('[name="save_action"]');

        saveActions.on('click', '.btn-group>button:first-child', function () {
          var saveAction = $(this).find('span:last-child').data('value');
          saveActionField.val(saveAction);
          crudForm.submit();
        });

        saveActions.on('click', '.dropdown-menu a', function () {
          var saveAction = $(this).data('value');
          saveActionField.val(saveAction);
          crudForm.submit();
        });

        $('#autocomplete').autocomplete({
          serviceUrl: '/api/tags/autocomplete',
          params: {
            'company_id': $('#company_id').val()
          },
          minChars: 2,
          onSelect: function (tag) {
            $('.tags-wrapper').prepend("<span class=\"Polaris-Tag product-tag-with-remove\">\n" +
              "<span style=\"margin-right:4px;\" title=\"" + tag.value + "\" class=\"Polaris-Tag__TagText\">" + tag.value + "</span>\n" +
              "<button type=\"button\" data-tag-id=\"" + tag.data + "\" aria-label=\"Remove " + tag.value + "\" class=\"Polaris-Tag__Button remove-tag\">\n" +
              "<span class=\"Polaris-Icon\">\n" +
              "<svg viewBox=\"0 0 20 20\" class=\"Polaris-Icon__Svg\" focusable=\"false\" aria-hidden=\"true\">\n" +
              "<path d=\"M11.414 10l4.293-4.293a.999.999 0 1 0-1.414-1.414L10 8.586 5.707 4.293a.999.999 0 1 0-1.414 1.414L8.586 10l-4.293 4.293a.999.999 0 1 0 1.414 1.414L10 11.414l4.293 4.293a.997.997 0 0 0 1.414 0 .999.999 0 0 0 0-1.414L11.414 10z\"\n" +
              "fill-rule=\"evenodd\"></path>\n" +
              "</svg>\n" +
              "</span>\n" +
              "</button>\n" +
              "</span>");
            $('#autocomplete').val('');
            var tagsStorageEl = $('#tags-storage');
            var newTags = tagsStorageEl.data('new-tags');
            var removedTags = tagsStorageEl.data('removed-tags');
            if (newTags.indexOf(tag.data) === -1) {
              newTags.push(tag.data);
              if (removedTags.indexOf(tag.data) !== -1) {
                removedTags = removedTags.filter(function(id) {
                  return id !== tag.data;
                });
                tagsStorageEl.data('removed-tags', removedTags);
              }
            }
          },
        });

        $('div.tags-wrapper').on('click', '.remove-tag', function (e) {
          var tagsStorageEl =  $('#tags-storage');
          var currentTag = $(this).data('tag-id');
          var removedTags = tagsStorageEl.data('removed-tags');
          var newTags = tagsStorageEl.data('new-tags');
          if (tagsStorageEl.data('removed-tags').indexOf(currentTag) === -1) {
            removedTags.push(currentTag);
            if (newTags.indexOf(currentTag) !== -1) {
              newTags = newTags.filter(function(id) {
                return id !== currentTag;
              });
              tagsStorageEl.data('new-tags', newTags);
            }
          }

          $(this).closest('.product-tag-with-remove').remove();
        });

        // prevent duplicate entries on double-clicking the submit form
        crudForm.submit(function (event) {
          event.preventDefault();
          var data = getFormData($(this));
          var tagsStorageEl = $('#tags-storage');
          data.removedTags = tagsStorageEl.data('removed-tags');
          data.newTags = tagsStorageEl.data('new-tags');

          $.ajax({
            type: "PUT",
            url: '{{backpack_url()}}' + '/products/' + productId,
            data: data,
            success: function (response) {
              $submitBtn.prop('disabled', false);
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
                $submitBtn.prop('disabled', true);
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
            error: function (err) {
              $submitBtn.prop('disabled', false);
              var errors = JSON.parse(err.responseText).errors;
              var text = '';
              for (var error in errors) {
                text += errors[error];
              }
              new PNotify({
                title: "Error",
                icon: false,
                hide: true,
                delay: 2000,
                text: text,
                type: "error"
              });
            },
            dataType: 'json',
          });

          $submitBtn.prop('disabled', true);
        });
      });
    </script>
@endsection
