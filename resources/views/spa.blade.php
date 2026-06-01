@extends('vendor.backpack.base.layout')


@section('content')
    <div id="app">
        Loading...
    </div>
@endsection

@push('before_scripts')
    <script type="text/javascript"
            src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDgDUU3L9EWuvSActfpcqlaSnLjMG7ftHs&libraries=places"></script>
    @if(backpack_user())
        <script>
          window.user = <?php
                  // todo refactor this code
          $userPermissions = [];
          $userRoles = backpack_user()->roles;
          $permissionsAssignedDirect = backpack_user()->permissions;

          if ($permissionsAssignedDirect) {
            $userPermissions = array_merge($userPermissions, $permissionsAssignedDirect->pluck('name')->toArray());
          }

          foreach ($userRoles as $role) {
            $permissions = $role->permissions->pluck('name')->toArray();
            $userPermissions = array_merge($userPermissions, $permissions);
          }
          $userInfo = array_merge(backpack_user()->load(['roles'])->toArray(), ['permissions' => $userPermissions]);
          echo json_encode($userInfo);
          ?>;
          window.user.hasPermission = function (permissions) {
            if (window.user && window.user.hasOwnProperty('permissions')) {
              for (var i = 0; i < window.user.permissions.length; i++) {
                var userPermission = window.user.permissions[i];
                if (typeof permissions === 'string') {
                  if (userPermission === permissions) {
                    return true;
                  }
                } else {
                  for (var j = 0; j < permissions.length; j++) {
                    if (userPermission === permissions[j]) {
                      return true;
                    }
                  }
                }
              }
            }
            return false;
          };
          window.user.hasRole = function (roles) {
            if (window.user && window.user.hasOwnProperty('roles')) {
              for (var i = 0; i < window.user.roles.length; i++) {
                var userRole = window.user.roles[i].name;
                if (typeof roles === 'string') {
                  if (userRole === roles) {
                    return true;
                  }
                } else {
                  for (var j = 0; j < roles.length; j++) {
                    if (userRole === roles[j]) {
                      return true;
                    }
                  }
                }
              }
            }
            return false;
          };
        </script>
    @endif
@endpush