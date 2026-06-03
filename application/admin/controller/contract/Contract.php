<?php

declare(strict_types=1);

namespace app\admin\controller\contract;

use app\admin\model\Product as ProductModel;
use app\common\controller\Backend;

/**
 * 合同管理
 *
 * @icon fa fa-file-text-o
 */
class Contract extends Backend
{
    protected $model = null;

    protected $searchFields = 'id,name';

    protected $modelValidate = true;

    protected $modelSceneValidate = true;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Contract;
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

    /**
     * 删除
     */
    public function del($ids = null)
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $ids = $ids ?: $this->request->post('ids');
        if (empty($ids)) {
            $this->error(__('Parameter %s can not be empty', 'ids'));
        }
        if (ProductModel::where('contract_id', 'in', $ids)->count() > 0) {
            $this->error(__('Cannot delete contract with associated products'));
        }
        return parent::del($ids);
    }
}
