<?php

declare(strict_types=1);

namespace app\admin\validate;

use think\Validate;

class Sales extends Validate
{
    protected $rule = [
        'owner_type'      => 'require|in:platform,franchisee',
        'franchisee_id'   => 'number',
        'username'        => 'require|regex:\w{3,30}|unique:sales',
        'password'        => 'require|regex:\S{6,30}',
        'name'            => 'require|max:50',
        'job_no'          => 'require|max:50|unique:sales',
        'commission_rate' => 'require|float|between:0,100',
    ];

    protected $scene = [
        'add'  => ['owner_type', 'franchisee_id', 'username', 'password', 'name', 'job_no', 'commission_rate'],
        'edit' => ['username', 'name', 'job_no', 'commission_rate'],
    ];

    protected function sceneEdit()
    {
        $id = (int)request()->param('ids');
        return $this->remove('username', 'unique')
            ->remove('job_no', 'unique')
            ->append('username', 'require|regex:\w{3,30}|unique:sales,username,' . $id)
            ->append('job_no', 'require|max:50|unique:sales,job_no,' . $id);
    }

    public function __construct(array $rules = [], $message = [], $field = [])
    {
        $this->field = [
            'owner_type'      => __('Owner_type'),
            'franchisee_id'   => __('Franchisee_id'),
            'username'        => __('Username'),
            'password'        => __('Password'),
            'name'            => __('Name'),
            'job_no'          => __('Job_no'),
            'commission_rate' => __('Commission_rate'),
        ];
        parent::__construct($rules, $message, $field);
    }
}
