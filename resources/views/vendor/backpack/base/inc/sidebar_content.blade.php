<!-- This file is used to store sidebar items, starting with Backpack\Base 0.9.0 -->
<li><a href="{{ backpack_url('dashboard') }}"><i class="fa fa-dashboard"></i>
        <span>{{ trans('backpack::base.dashboard') }}</span></a></li>
<li class="treeview">
    <a href="#"><i class="fa fa-home"></i> <span>Inventory</span>
        <i class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href='{{ backpack_url('dropshipinventory') }}'>
                <i class='fa fa-tag'></i> <span>Dropship Inventory</span></a>
        </li>
        <li><a href='{{ backpack_url('inventorylocationaction') }}'><i class='fa fa-tag'></i> <span>Inventory Location Actions</span></a></li>
        <li><a href='{{ backpack_url('inventoryquantity') }}'><i class='fa fa-tag'></i>
                <span>Inventory Quantities</span></a></li>
        <li><a href='{{ backpack_url('shipheroitem') }}'><i class="fa fa-tag"></i>
                <span>Shiphero Items</span></a></li>
        <li><a href='{{ backpack_url('shipherosyncbatch') }}'><i class="fa fa-tag"></i>
                <span>Shiphero Sync Batches</span></a></li>
        <li><a href="{{ backpack_url('inventory-sync') }}"><i class="fa fa-tag"></i>
                <span>Inventory Sync</span></a></li>
    </ul>
</li>

@if (backpack_user()->hasRole('Admin') || backpack_user()->hasPermissionTo('Staff Accounts', 'web'))
<li class="treeview">
    <a href="#"><i class="fa fa-shopping-bag"></i> <span>Products</span> <i class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href='{{ backpack_url('addons') }}'><i class='fa fa-tag'></i> <span>Add Ons</span></a></li>
        <li><a href='{{ backpack_url('collection') }}'><i class='fa fa-tag'></i> <span>Collections</span></a></li>
        <li><a href='{{ backpack_url('products') }}'><i class='fa fa-tag'></i> <span>Products list</span></a></li>
        <li class="treeview">
            <a href="#"><i class="fa fa-connectdevelop"></i> <span>Mapping tables</span> <i class="fa fa-angle-left pull-right"></i></a>
            <ul class="treeview-menu">
                <li><a href='{{ backpack_url('color') }}'><i class='fa fa-tag'></i> <span>Colors</span></a></li>
                <li><a href='{{ backpack_url('colorfamily') }}'><i class='fa fa-tag'></i> <span>Color Families</span></a></li>
                <li><a href='{{ backpack_url('department') }}'><i class='fa fa-tag'></i> <span>Departments</span></a></li>
                <li><a href='{{ backpack_url('division') }}'><i class='fa fa-tag'></i> <span>Divisions</span></a></li>
                <li><a href='{{ backpack_url('productclass') }}'><i class='fa fa-tag'></i> <span>Classes</span></a></li>
                <li><a href='{{ backpack_url('size') }}'><i class='fa fa-tag'></i> <span>Sizes</span></a></li>
                <li><a href='{{ backpack_url('sizefamily') }}'><i class='fa fa-tag'></i> <span>Size Families</span></a></li>
                <li><a href='{{ backpack_url('tag') }}'><i class='fa fa-tag'></i> <span>Tags</span></a></li>
                <li><a href='{{ backpack_url('taggroup') }}'><i class='fa fa-tag'></i> <span>Tag Groups</span></a></li>
                <li><a href='{{ backpack_url('vendor') }}'><i class='fa fa-tag'></i> <span>Vendors</span></a></li>
            </ul>
        </li>
        <li><a href='{{ backpack_url('reviews') }}'><i class='fa fa-tag'></i> <span>Reviews</span></a></li>
        {{--<li><a href="{{ backpack_url('reviews') }}"><i class="fa fa-tag"></i> <span>Reviews</span></a></li>--}}
        <li><a href='{{ backpack_url('vendors/status') }}'><i class='fa fa-tag'></i> <span>Vendor Status</span></a></li>
        <li><a href='{{ backpack_url('bulk-tag') }}'><i class='fa fa-tags'></i> <span>Bulk Tags</span></a></li>
    </ul>
</li>
@endif

@if(backpack_user()->hasRole('Admin') || backpack_user()->hasPermissionInArray(['Reward Program', 'Staff Accounts']))
<li class="treeview">
    <a href="#"><i class="fa fa-user-circle"></i> <span>Customers</span> <i class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href='{{ backpack_url('giftcards') }}'><i class='fa fa-tag'></i> <span>Gift Cards</span></a></li>
        <li class="treeview">
            <a href="#"><i class="fa fa-group"></i> <span>Rewards Program</span> <i class="fa fa-angle-left pull-right"></i></a>
            <ul class="treeview-menu">
                <li><a href="{{ backpack_url('customers') }}"><i class="fa fa-group"></i> <span>Customer List</span></a></li>
                <li><a href="{{ backpack_url('templates') }}"><i class="fa fa-group"></i> <span>Email Templates</span></a></li>
{{--                <li><a href="{{ backpack_url('customers/merge') }}"><i class="fa fa-group"></i> <span>Customers Merge</span></a></li>--}}
            </ul>
        </li>
        <li class="treeview">
            <a href="#"><i class="fa fa-tag"></i> <span>Subscriptions Program</span> <i class="fa fa-angle-left pull-right"></i></a>
            <ul class="treeview-menu">
                <li><a href="{{ backpack_url('subscriptions') }}"><i class="fa fa-tag"></i> <span>Subscription List</span></a></li>
                <li><a href="{{ backpack_url('contract-customers') }}"><i class="fa fa-tag"></i> <span>Contract Customers</span></a></li>
            </ul>
        </li>
        <li><a href='{{ backpack_url('subscribers') }}'><i class='fa fa-tag'></i> <span>Subscribers</span></a></li>
    </ul>
</li>
@endif

{{--<li><a href="{{ backpack_url('elfinder') }}"><i class="fa fa-files-o"></i> <span>{{ trans('backpack::crud.file_manager') }}</span></a></li>--}}
@if (backpack_user()->hasRole('Admin') || backpack_user()->hasPermissionTo('Staff Accounts', 'web'))
<li class="treeview">
    <a href="#"><i class="fa fa-first-order"></i> <span>Orders</span>
        <i class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href='{{ backpack_url('orders/dropship') }}'>
                <i class='fa fa-tag'></i> <span>Dropship</span></a>
        </li>
    </ul>
</li>
<li class="treeview">
    <a href="#"><i class="fa fa-cogs"></i> <span>Settings</span>
        <i class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href='{{ backpack_url('changeslog') }}'><i class='fa fa-tag'></i> <span>Changes Log</span></a></li>
        <li><a href='{{ backpack_url('setting') }}'><i class='fa fa-tag'></i> <span>Icons</span></a></li>
        <li><a href='{{ backpack_url('upload-redirects') }}'><i class='fa fa-tag'></i> <span>Redirects upload</span></a></li>
        <li><a href='{{ backpack_url('shopifystore') }}'><i class='fa fa-tag'></i> <span>Shopify Stores</span></a></li>
    </ul>
</li>
@endif
@if (backpack_user()->hasRole('Admin'))
<li class="treeview">
    <a href="#"><i class="fa fa-group"></i> <span>Users, Roles, Permissions</span> <i
                class="fa fa-angle-left pull-right"></i></a>
    <ul class="treeview-menu">
        <li><a href="{{ backpack_url('user') }}"><i class="fa fa-user"></i> <span>Users</span></a></li>
        <li><a href="{{ backpack_url('role') }}"><i class="fa fa-group"></i> <span>Roles</span></a></li>
        <li><a href="{{ backpack_url('permission') }}"><i class="fa fa-key"></i> <span>Permissions</span></a></li>
    </ul>
</li>
@endif
@if (backpack_user()->hasRole('Admin') || backpack_user()->hasPermissionInArray(['Event Calendar']))
    <li><a href="{{ backpack_url('calendar') }}"><i class="fa fa-calendar"></i> <span>Calendar Events</span></a></li>
@endif

