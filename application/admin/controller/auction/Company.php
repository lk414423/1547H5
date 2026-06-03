<?php

declare(strict_types=1);

namespace app\admin\controller\auction;

use app\common\controller\Backend;

/**
 * 拍卖公司管理
 *
 * @icon fa fa-gavel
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
        $this->model = new \app\admin\model\AuctionCompany;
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
