<?php

namespace App;

use Backpack\CRUD\CrudTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Routing\Route;
use Spatie\Permission\Traits\HasRoles;

/**
 * Class User
 * @package App
 * @property $name
 * @property $email
 * @property $allowed_ips
 * @property Collection $permissions
 */
class User extends Authenticatable
{
    use Notifiable;
    use CrudTrait;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'allowed_ips', 'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * @var array
     */
    private const PERMISSIONS = [
        'Reward Program' => [
            'enabledUris' => [
                'customers',
                'customers/create',
                'customers/{id}',
                'edit-account-info',
                'offline-stores',
                'giftcards',
            ],
        ],

        'Edit customer' => [
            'enabledUris' => [
                'offline-stores',
            ]
        ],

        'Edit customer point' => [
            'enabledUris' => [
                'customers/{id}/reward_points_adjust',
                'edit-account-info',
            ]
        ],

        'Edit email templates' => [
            'enabledUris' => [
                'templates',
                'templates/{id}',
            ],
        ],

        'Edit certificates' => [
            'enabledUris' => [
                'reward_certificates/{id}/cancel',
                'reward_certificates/{id}/status',
                'reward_certificates',
            ],
        ],

        'Staff Accounts' => [
            'disabledUris' => [
                'permission',
                'role',
                'user',
            ],
            'enabledUris' => [
                'customers/subscribers',
            ],
        ],

        'Event Calendar' => [
            'enabledUris' => [
                'calendar',
                'calendar-events-list',
                'calendar-sales',
                'calendar-brand-list',
                'calendar-store-list',
                'calendar-events/update-event',
                'calendar-events/create-event',
                'calendar-events/delete-event/{id}'
            ],
        ],
    ];

    /**
     * @param Route $route
     * @return bool
     */
    public function checkIfUserHasRoute(Route $route): bool
    {
        $routeUri = $route->uri;
        $prefix = $route->getPrefix()[0] === '/' ? substr($route->getPrefix(), 1) : $route->getPrefix();
        if ($routeUri === $prefix.'/dashboard') {
            return true;
        }
        $result = false;
        $userPermissions = [];
        $userRoles = $this->roles;
        $permissionsAssignedDirect = $this->permissions;

        if ($permissionsAssignedDirect) {
            $userPermissions = array_merge($userPermissions, $permissionsAssignedDirect->pluck('name')->toArray());
        }

        foreach ($userRoles as $role) {
            $permissions = $role->permissions->pluck('name')->toArray();
            $userPermissions = array_merge($userPermissions, $permissions);
        }

        if ($userPermissions) {
            foreach (self::PERMISSIONS as $key => $permission) {
                if (in_array($key, $userPermissions)) {
                    if (isset($permission['enabledUris'])) {
                        $result = false;
                        $uris = $permission['enabledUris'];
                        foreach ($uris as $uri) {
                            if ($routeUri !== $prefix) {
                                $uri = sprintf('%s/%s', $prefix, $uri);
                            }
                            if ($uri === $routeUri) {
                                return true;
                            }
                        }
                    }
                    if (isset($permission['disabledUris'])) {
                        $result = true;
                        $uris = $permission['disabledUris'];
                        foreach ($uris as $uri) {
                            if ($routeUri !== $prefix) {
                                $uri = sprintf('%s/%s', $prefix, $uri);
                            }
                            if ($uri === $routeUri) {
                                return false;
                            }
                        }
                    }
                }
            }
        }
        return $result;
    }

    /**
     * @param array $permissions
     * @return bool
     */
    public function hasPermissionInArray(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermissionTo($permission, 'web')) {
                return true;
            }
        }
        return false;
    }

    public function getAllowedIps() : array
    {
        return empty($this->allowed_ips) ? [] : explode(',', $this->allowed_ips);
    }
}
