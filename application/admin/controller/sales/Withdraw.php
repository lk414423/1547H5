<?php

declare(strict_types=1);

namespace app\admin\controller\sales;

use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\library\SalesSchemaService;
use app\common\library\SalesWithdrawAdminService;

/**
 * 销售提现记录
 *
 * @icon fa fa-credit-card
 */
class Withdraw extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,real_name,card_no,remark,admin_remark';

    protected $noNeedRight = [];

    public function _initialize()
    {
        parent::_initialize();
        SalesSchemaService::ensureSchema();
        $this->model = new \app\admin\model\SalesWithdraw;
        $this->view->assign('statusList', $this->model->getStatusList());
        $salesId = (int)$this->request->param('sales_id', 0);
        $this->view->assign('salesId', $salesId);
        $this->assignconfig('sales_id', $salesId);
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        $salesId = (int)$this->request->param('sales_id', 0);

        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->with(['sales'])->where($where);
            if ($salesId > 0) {
                $query->where('sales_id', $salesId);
            }
            $this->applyFranchiseeScope($query);

            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->sales_username = $item->sales ? $item->sales->username : '-';
                $item->sales_name = $item->sales ? $item->sales->name : '-';
                $item->bank_display = trim((string)$item->bank_name . (string)$item->branch_name);
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    /**
     * 详情
     */
    public function detail($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        $row->sales_username = $row->sales ? $row->sales->username : '-';
        $row->sales_name = $row->sales ? $row->sales->name : '-';
        $row->bank_display = trim((string)$row->bank_name . (string)$row->branch_name);
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 审核通过
     */
    public function approve($ids = null)
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        try {
            SalesWithdrawAdminService::approve((int)$ids);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 审核拒绝
     */
    public function reject($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($this->request->isPost()) {
            $this->token();
            $adminRemark = trim($this->request->post('admin_remark', ''));
            try {
                SalesWithdrawAdminService::reject((int)$row->id, $adminRemark);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }
        $row->sales_username = $row->sales ? $row->sales->username : '-';
        $row->sales_name = $row->sales ? $row->sales->name : '-';
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    protected function getOwnedRow($ids)
    {
        $row = $this->model->with(['sales'])->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if ($this->isFranchiseeLogin()) {
            $sales = $row->sales;
            if (!$sales || (int)$sales->franchisee_id !== $this->getFranchiseeId()) {
                $this->error(__('You have no permission'));
            }
        }
        return $row;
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
