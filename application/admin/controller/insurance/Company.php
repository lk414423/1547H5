<?php

declare(strict_types=1);

namespace app\admin\controller\insurance;

use app\common\controller\Backend;

/**
 * 保险公司管理
 *
 * @icon fa fa-shield
 */
class Company extends Backend
{
    protected $model = null;

    protected $searchFields = 'id,name';

    protected $modelValidate = true;

    protected $modelSceneValidate = true;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\InsuranceCompany;
    }

    public function add()
    {
        if ($this->request->isPost()) {
            $this->token();
        }
        return parent::add();
    }

    public function edit($ids = null)
    {
        if ($this->request->isPost()) {
            $this->token();
        }
        return parent::edit($ids);
    }
}
