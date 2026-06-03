<?php

declare(strict_types=1);

namespace app\admin\controller\sales;

use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\library\OrderCommissionFeeService;
use app\common\library\SalesSchemaService;

/**
 * 佣金与费用管理
 *
 * @icon fa fa-money
 */
class Commissionfee extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,order_sn,owner_name,phone,plate_no';

    public function _initialize()
    {
        parent::_initialize();
        SalesSchemaService::ensureSchema();
        $this->model = new \app\admin\model\Order;
        $this->view->assign('statusList', $this->model->getStatusList());
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model
                ->with(['sales', 'channel', 'product.insuranceCompany'])
                ->where($where);
            $this->applyFranchiseeScope($query);

            $list = $query->order($sort, $order)->paginate($limit);
            OrderCommissionFeeService::enrichList($list);
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    protected function applyFranchiseeScope($query)
    {
        if (!$this->isFranchiseeLogin()) {
            return;
        }
        $salesIds = \app\admin\model\Sales::where('franchisee_id', $this->getFranchiseeId())->column('id');
        $query->where('sales_id', 'in', $salesIds ?: [0]);
    }
}
