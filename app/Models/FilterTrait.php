<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 3.9.19
 * Time: 13.22
 */

namespace App\Models;


trait FilterTrait
{
    public function addCompanyFilter()
    {
        $this->crud->addFilter([
            'name'  => 'company',
            'type'  => 'select2',
            'label' => 'Company',
        ], function () {
            return [
                '01' => '01',
                '02' => '02',
            ];
        }, function ($value) {
            $this->crud->addClause('where', 'company_id', '=', "$value");
        });
    }

    public function addDateFilter($name, $filterBy)
    {
        $this->crud->addFilter([ // daterange filter
            'type'  => 'date_range',
            'name'  => 'from_to',
            'label' => 'Date range',
        ],
            false,
            function ($value) use ($name, $filterBy) { // if the filter is active, apply these constraints
                $dates = json_decode($value);
                $this->crud->addClause('where', $name.'.'.$filterBy, '>=', $dates->from);
                $this->crud->addClause('where', $name.'.'.$filterBy, '<=', $dates->to.' 23:59:59');
            });
    }

    public function addFilter(string $name, string $label, bool $notLike = false)
    {
        $this->crud->addFilter([
            'name'  => $name,
            'type'  => 'text',
            'label' => $label ?? ucfirst($name),
        ], false, function ($value) use ($name, $notLike) {
            if ($notLike) {
                $this->crud->addClause('where', $name, '=', "$value");
            } else {
                $this->crud->addClause('where', $name, 'LIKE', "%$value%");
            }
        });
    }

    public function addUsersFilter($name)
    {
        $this->crud->addFilter([ // select2 filter
            'name'  => 'name',
            'type'  => 'select2',
            'label' => 'User',
        ], function () {
            $users         = \App\Models\BackpackUser::all()->pluck('name', 'id')->toArray();
            $users['null'] = 'cron';

            return $users;
        }, function ($value) use ($name) {
            if ($value === 'null') {
                $this->crud->addClause('where', $name.'.user_id', '=', null);
            } else {
                $this->crud->addClause('where', $name.'.user_id', '=', $value);
            }
        });
    }

    public function addDivisionFilter()
    {
        $this->crud->addFilter([ // select2 filter
            'name'  => 'division',
            'type'  => 'select2',
            'label' => 'Division',
        ], function () {
            $divisions = \App\Models\Division::all();
            $res       = [];
            foreach ($divisions as $division) {
                if ( ! isset($res[$division->company_id.'-'.$division->division_id])) {
                    $res[$division->company_id.'-'.$division->division_id] = $division->division_name;
                }
            }

            return $res;
        }, function ($value) {
            $companyIdDivisionId = explode('-', $value);
            if (count($companyIdDivisionId) > 1) {
                $this->crud->addClause('where', 'company_id', '=', $companyIdDivisionId[0]);
                $this->crud->addClause('where', 'division_id', '=', $companyIdDivisionId[1]);
            }
        });
    }

    public function addDepartmentFilter()
    {
        $this->crud->addFilter([ // select2 filter
            'name'  => 'department',
            'type'  => 'select2',
            'label' => 'Department',
        ], function () {
            $departments = \App\Models\Department::all();
            $res         = [];
            foreach ($departments as $department) {
                if ( ! isset($res[$department->company_id.'-'.$department->department_id])) {
                    $res[$department->company_id.'-'.$department->department_id] = $department->department_name;
                }
            }

            return $res;
        }, function ($value) { // if the filter is active
            $companyIdDepartmentId = explode('-', $value);
            if (count($companyIdDepartmentId) > 1) {
                $this->crud->addClause('where', 'company_id', '=', $companyIdDepartmentId[0]);
                $this->crud->addClause('where', 'department_id', '=', $companyIdDepartmentId[1]);
            }
        });
    }

    public function addComplexFilter($name, $label, $searchColumn, $firstTable, $secondTable, $notLike = false)
    {

        $this->crud->addFilter([
            'name'  => $name,
            'type'  => 'text',
            'label' => $label,
        ], false, function ($value) use ($name, $firstTable, $secondTable, $searchColumn, $notLike) {
            $this->crud->addClause('join', $firstTable, $secondTable.'.'.$name, $firstTable.'.'.$name);
            if ($notLike) {
                $this->crud->addClause('where', $firstTable.'.'.$searchColumn, '=', "$value");
            } else {
                $this->crud->addClause('where', $firstTable.'.'.$searchColumn, 'LIKE', "%$value%");
            }

        });
    }

    public function addGenderFilter()
    {
        $this->crud->addFilter([
            'name'  => 'gender',
            'type'  => 'select2',
            'label' => 'Gender',
        ], function () {
            return [
                ''       => '',
                'Mens'   => 'Mens',
                'Womens' => 'Womens',
            ];
        }, function ($value) {
            $this->crud->addClause('where', 'gender', '=', "$value");
        });
    }
}