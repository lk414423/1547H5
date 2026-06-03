<?php

declare(strict_types=1);

namespace app\admin\controller\product;

use app\admin\model\ProductCommission;
use app\common\controller\Backend;
use think\Db;

/**
 * 产品管理
 *
 * @icon fa fa-cube
 */
class Product extends Backend
{
    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,name';

    protected $modelValidate = true;

    protected $modelSceneValidate = true;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Product;
        $this->view->assign('statusList', $this->model->getStatusList());
        $this->assignSelectOptions();
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $list = $this->model
                ->join('__CONTRACT__ contract', 'product.contract_id=contract.id', 'LEFT')
                ->join('__INSURANCE_COMPANY__ insurance_company', 'product.insurance_company_id=insurance_company.id', 'LEFT')
                ->with(['contract', 'insuranceCompany'])
                ->where($where)
                ->order($sort, $order)
                ->field('product.*')
                ->paginate($limit);
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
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
        $pk = $this->model->getPk();
        $list = $this->model->where($pk, 'in', $ids)->select();
        $count = 0;
        Db::startTrans();
        try {
            foreach ($list as $item) {
                ProductCommission::where('product_id', $item->id)->delete();
                $count += $item->delete();
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if ($count) {
            $this->success();
        }
        $this->error(__('No rows were deleted'));
    }

    /**
     * 产品佣金设置
     */
    public function commission($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }

        if ($this->request->isPost()) {
            $this->token();
            $salesRates = $this->request->post('sales/a', []);
            $channelRates = $this->request->post('channel/a', []);

            Db::startTrans();
            try {
                ProductCommission::where('product_id', $row->id)->delete();
                $this->saveCommissionRows((int)$row->id, 'sales', $salesRates);
                $this->saveCommissionRows((int)$row->id, 'channel', $channelRates);
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success();
        }

        $salesList = \app\admin\model\Sales::field('id,username,name,commission_rate')->order('id desc')->select();
        $channelList = \app\admin\model\Channel::field('id,username,name,commission_rate')->order('id desc')->select();
        $commissionMap = [];
        foreach (ProductCommission::where('product_id', $row->id)->select() as $item) {
            $commissionMap[$item->target_type . '_' . $item->target_id] = $item->commission_rate;
        }

        $salesCommissions = [];
        foreach ($salesList as $sales) {
            $key = 'sales_' . $sales->id;
            $salesCommissions[] = [
                'id'              => $sales->id,
                'username'        => $sales->username,
                'name'            => $sales->name,
                'default_rate'    => $sales->commission_rate,
                'commission_rate' => $commissionMap[$key] ?? '',
            ];
        }

        $channelCommissions = [];
        foreach ($channelList as $channel) {
            $key = 'channel_' . $channel->id;
            $channelCommissions[] = [
                'id'              => $channel->id,
                'username'        => $channel->username,
                'name'            => $channel->name,
                'default_rate'    => $channel->commission_rate,
                'commission_rate' => $commissionMap[$key] ?? '',
            ];
        }

        $this->view->assign('row', $row);
        $this->view->assign('salesCommissions', $salesCommissions);
        $this->view->assign('channelCommissions', $channelCommissions);
        return $this->view->fetch();
    }

    /**
     * 保存佣金配置（空值跳过，使用默认佣金）
     */
    protected function saveCommissionRows($productId, $targetType, array $rates)
    {
        foreach ($rates as $targetId => $rate) {
            $targetId = (int)$targetId;
            if ($targetId <= 0) {
                continue;
            }
            $rate = trim((string)$rate);
            if ($rate === '') {
                continue;
            }
            $rateValue = round((float)$rate, 2);
            if ($rateValue < 0 || $rateValue > 100) {
                throw new \Exception(__('Commission rate must be between 0 and 100'));
            }
            ProductCommission::create([
                'product_id'      => $productId,
                'target_type'     => $targetType,
                'target_id'       => $targetId,
                'commission_rate' => $rateValue,
            ]);
        }
    }

    protected function assignSelectOptions()
    {
        $contractList = [];
        foreach (\app\admin\model\Contract::order('id desc')->select() as $contract) {
            $contractList[$contract->id] = [
                'name' => $contract->name,
                'fee'  => $contract->service_fee,
            ];
        }
        $insuranceList = \app\admin\model\InsuranceCompany::order('id desc')->column('name', 'id');
        $this->view->assign('contractList', $contractList);
        $this->view->assign('insuranceList', $insuranceList);
    }
}
