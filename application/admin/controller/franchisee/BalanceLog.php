<?php

declare(strict_types=1);

namespace app\admin\controller\franchisee;

use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;

/**
 * 加盟商余额明细
 *
 * @icon fa fa-list-alt
 */
class BalanceLog extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,reason,admin_name';

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\FranchiseeBalanceLog;
        $this->view->assign('typeList', $this->model->getTypeList());
    }

    /**
     * 查看
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        $franchiseeId = $this->request->param('franchisee_id/d', 0);
        if ($this->isFranchiseeLogin()) {
            $franchiseeId = $this->getFranchiseeId();
        }
        $this->view->assign('franchiseeId', $franchiseeId);
        $this->assignconfig('franchisee_id', $franchiseeId);

        if ($this->request->isAjax()) {
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->with(['franchisee']);
            if ($franchiseeId > 0) {
                $query->where('franchisee_id', $franchiseeId);
            } elseif ($this->isFranchiseeLogin()) {
                $query->where('franchisee_id', $this->getFranchiseeId());
            }
            $list = $query
                ->where($where)
                ->order($sort, $order)
                ->paginate($limit);
            $result = ['total' => $list->total(), 'rows' => $list->items()];
            return json($result);
        }
        return $this->view->fetch();
    }
}
