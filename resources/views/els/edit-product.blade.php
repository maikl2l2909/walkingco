@extends('backpack::layout')

@section('header')
    <section class="content-header">
        <h1>
            <span class="text-capitalize">{!! $crud->getHeading() ?? $crud->entity_name_plural !!}</span>
            <small>{!! $crud->getSubheading() ?? trans('backpack::crud.edit').' '.$crud->entity_name !!}.</small>
        </h1>
        <ol class="breadcrumb">
            <li>
                <a href="{{ url(config('backpack.base.route_prefix'),'dashboard') }}">{{ trans('backpack::crud.admin') }}</a>
            </li>
            <li><a href="{{ url($crud->route) }}" class="text-capitalize">{{ $crud->entity_name_plural }}</a></li>
            <li class="active">{{ trans('backpack::crud.edit') }}</li>
        </ol>
    </section>
@endsection

@section('content')
    @if ($crud->hasAccess('list'))
        <a href="{{ url($crud->route) }}" class="hidden-print"><i
                    class="fa fa-angle-double-left"></i> {{ trans('backpack::crud.back_to_all') }}
            <span>{{ $crud->entity_name_plural }}</span></a>
    @endif

    <div class="row m-t-20 edit-product">
        <div class="{{ $crud->getEditContentClass() }}">
            <!-- Default box -->

            @include('crud::inc.grouped_errors')

            <form method="post"
                  enctype="multipart/form-data"
                  id="{{$id}}"
            >
                {!! csrf_field() !!}
                {!! method_field('PUT') !!}
                <div class="edit-product-top-btns">
                    <div>@include('crud::inc.form_save_buttons')</div>
                    <div class="product-status-label">
                        @if ($entry['publish_changes'] === 0)
                            <span class="Polaris-Badge Polaris-Badge--statusWarning">Draft</span>
                        @endif
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        @if ($crud->model->translationEnabled())
                            <div class="row m-b-10">
                                <!-- Single button -->
                                <div class="btn-group pull-right">
                                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle"
                                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        {{trans('backpack::crud.language')}}
                                        : {{ $crud->model->getAvailableLocales()[$crud->request->input('locale')?$crud->request->input('locale'):App::getLocale()] }}
                                        &nbsp; <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        @foreach ($crud->model->getAvailableLocales() as $key => $locale)
                                            <li>
                                                <a href="{{ url($crud->route.'/'.$entry->getKey().'/edit') }}?locale={{ $key }}">{{ $locale }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            <!-- load the view from the application if it exists, otherwise load the one in the package -->
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product', ['fields' => array_filter($fields, function ($field) {
                                    return $field['name'] === 'product_name' || $field['name'] === 'product_description';
                                    }), 'action' => 'edit'])
                            @endif
                        </div>
                            <div class="row m-b-10">
                                <div class="box col-md-12 padding-10 p-t-20">
                                    @include('els.inc.images_upload', ['images' => [
                                        $entry['image_1'],
                                        $entry['image_2'],
                                        $entry['image_3'],
                                        $entry['image_4'],
                                        $entry['image_5'],
                                        $entry['image_6'],
                                        $entry['image_7'],
                                        $entry['image_8'],
                                        $entry['image_9'],
                                    ]])
                                </div>
                            </div>

                            @if($stats !== null)
                                <div class="row m-b-10">
                                    <div class="box col-md-12 padding-10 p-t-20">
                                        @include('els.inc.product-reviews-stats', [
                                            'stats' => $stats,
                                            'product_id' => $entry->id,
                                            ])
                                    </div>
                                </div>
                            @endif

                            <div class="row m-b-10">
                                <div class="box col-md-12 padding-10 p-t-20">
                                    @include('els.fields.table', ['field' => [
                                        'name' => 'variants',
                                        'label' => 'Variants',
                                        'type' => 'table',
                                        'entity_singular' => 'variant', // used on the "Add X" button
                                        'columns' => [
                                            'sku' => 'Sku',
                                            'color_name' => 'Color',
                                            'size' => 'Size',
                                            'quantity' => 'Quantity',
                                            'width' => 'Width',
                                            'original_price' => 'Original Price',
                                            'current_price' => 'Current Price',
                                            'last_value_cost' => 'Last Valued Costs',
                                        ],
                                    ]])
                                </div>
                            </div>
                    </div><!-- /.box -->
                    <div class="col-md-4">
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product',  ['fields' => array_filter($fields, function ($field) {
                                   return $field['name'] === 'shopify_stores';
                               }), 'action' => 'edit'])
                            @endif
                        </div>
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product',  ['fields' => array_filter($fields, function ($field) {
                                   return $field['name'] === 'visibility';
                               }), 'action' => 'edit'])
                            @endif
                        </div>
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product',  ['fields' => array_filter($fields, function ($field) {
                                   return $field['name'] === 'addon_management'
                                        || $field['name'] === 'addons_group_id'
                                        || $field['name'] === 'addon_required'
                                        || $field['name'] === 'size_matched'
                                        || $field['name'] === 'addon_discount';
                               }), 'action' => 'edit'])
                            @endif
                        </div>
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product',  ['fields' => array_filter($fields, function ($field) {
                                    return $field['name'] === 'product_type'
                                        || $field['name'] === 'vendor'
                                        || $field['name'] === 'gender'
                                        || $field['name'] === 'company_id';
                                }), 'action' => 'edit'])
                            @endif
                        </div>
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product', ['fields' => array_filter($fields, function ($field) {
                                    return $field['name'] === 'tags';
                                }), 'action' => 'edit'])
                            @endif
                        </div>
                        <div class="row m-l-10">
                            @if(view()->exists('els.form_content_product'))
                                @include('els.form_content_product',  ['fields' => array_filter($fields, function ($field) {
                                    return $field['name'] === 'automatic_tags';
                                }), 'action' => 'edit'])
                            @endif
                        </div>
                    </div>
                </div>
                <div class="">
                    @include('crud::inc.form_save_buttons')
                </div>
            </form>
        </div>
    </div>
@endsection
