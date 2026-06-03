<?php

declare(strict_types=1);

namespace app\admin\controller\channel;

use app\admin\library\ChannelAdminService;
use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\library\ChannelService;
use app\common\model\ChannelToken;
use think\Db;
use think\Validate;

/**
 * 渠道管理
 *
 * @icon fa fa-share-alt
 */
class Channel extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,username,name,job_no,address';

    protected $excludeFields = [
        'order_count',
        'sales_amount',
        'remain_commission',
        'total_commission',
        'withdrawn_commission',
    ];

    public function _initialize()
    {
        parent::_initialize();
        ChannelAdminService::ensureSchema();
        $this->model = new \app\admin\model\Channel;
        $this->view->assign('statusList', $this->model->getStatusList());
        $this->view->assign('showCommissionList', $this->model->getShowCommissionList());
        $this->view->assign('isFranchisee', $this->isFranchiseeLogin());
        $this->assignSalesList();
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
            $query = $this->model->with(['franchisee', 'sales'])->where($where);
            $this->applyFranchiseeScope($query);
            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->owner_name = $item->owner_type === 'platform'
                    ? __('Platform')
                    : ($item->franchisee ? $item->franchisee->name : '-');
                $item->sales_username = $item->sales ? $item->sales->username : '-';
                $item->sales_name = $item->sales ? $item->sales->name : '-';
                $item->hidden(['password', 'salt']);
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    /**
     * 添加
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                Db::startTrans();
                try {
                    $params = $this->prepareSaveParams($params);
                    if (!Validate::is($params['password'] ?? '', '\S{6,30}')) {
                        throw new \Exception(__('Please input correct password'));
                    }
                    if (!ChannelAdminService::checkUsernameAvailable($params['username'])) {
                        throw new \Exception(__('Username already exists'));
                    }
                    $validate = \think\Loader::validate('Channel');
                    $validate->scene('add')->check($params);
                    $result = $this->model->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were inserted'));
                    }
                    Db::commit();
                } catch (\Exception $e) {
                    Db::rollback();
                    $this->error($e->getMessage());
                }
                $this->success();
            }
            $this->error(__('Parameter %s can not be empty', ''));
        }
        return $this->view->fetch();
    }

    /**
     * 编辑
     */
    public function edit($ids = null)
    {
        $row = $this->model->with(['franchisee', 'sales'])->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkChannelAccess($row);
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                $params = $this->preExcludeFields($params);
                unset($params['owner_type'], $params['franchisee_id'], $params['sales_id']);
                if (!empty($params['password'])) {
                    if (!Validate::is($params['password'], '\S{6,30}')) {
                        $this->error(__('Please input correct password'));
                    }
                } else {
                    unset($params['password']);
                }
                Db::startTrans();
                try {
                    if (!ChannelAdminService::checkUsernameAvailable($params['username'], 0, (int)$row->id)) {
                        throw new \Exception(__('Username already exists'));
                    }
                    $validate = \think\Loader::validate('Channel');
                    $validate->scene('edit')->check($params);
                    $result = $row->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were updated'));
                    }
                    if (!empty($params['password'])) {
                        ChannelToken::where('channel_id', $row->id)->delete();
                    }
                    Db::commit();
                } catch (\Exception $e) {
                    Db::rollback();
                    $this->error($e->getMessage());
                }
                $this->success();
            }
            $this->error(__('Parameter %s can not be empty', ''));
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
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
                $this->checkChannelAccess($item);
                if (!ChannelService::canDeleteChannel((int)$item->id)) {
                    throw new \Exception(__('Cannot delete channel with associated orders'));
                }
                ChannelToken::where('channel_id', $item->id)->delete();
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
     * 重置密码
     */
    public function resetpwd($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkChannelAccess($row);
        if ($this->request->isPost()) {
            $this->token();
            $password = $this->request->post('password', '', null);
            if (!Validate::is($password, '\S{6,30}')) {
                $this->error(__('Please input correct password'));
            }
            $row->password = $password;
            $row->save();
            ChannelToken::where('channel_id', $row->id)->delete();
            $this->success();
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 批量更新（启用/禁用）
     */
    public function multi($ids = null)
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $ids = $ids ?: $this->request->post('ids');
        if (empty($ids)) {
            $this->error(__('Parameter %s can not be empty', 'ids'));
        }
        if ($this->request->has('params')) {
            parse_str($this->request->post('params'), $values);
            $values = array_intersect_key($values, array_flip(['status']));
            if (!$values) {
                $this->error(__('You have no permission'));
            }
            $count = 0;
            Db::startTrans();
            try {
                $list = $this->model->where($this->model->getPk(), 'in', $ids)->select();
                foreach ($list as $item) {
                    $this->checkChannelAccess($item);
                    $count += $item->allowField(true)->save($values);
                }
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            if ($count) {
                $this->success();
            }
            $this->error(__('No rows were updated'));
        }
        $this->error(__('Parameter %s can not be empty', 'params'));
    }

    /**
     * 预处理保存参数
     */
    protected function prepareSaveParams($params)
    {
        $params = $this->preExcludeFields($params);
        $salesId = (int)($params['sales_id'] ?? 0);
        if ($salesId <= 0) {
            throw new \Exception(__('Please select sales'));
        }
        $sales = \app\admin\model\Sales::get($salesId);
        if (!$sales) {
            throw new \Exception(__('Sales not found'));
        }
        if ($this->isFranchiseeLogin() && (int)$sales->franchisee_id !== $this->getFranchiseeId()) {
            throw new \Exception(__('You have no permission'));
        }
        $params['owner_type'] = $sales->owner_type;
        $params['franchisee_id'] = (int)$sales->franchisee_id;
        $params['show_commission'] = isset($params['show_commission']) ? (int)$params['show_commission'] : 1;
        return $params;
    }

    /**
     * 加盟商数据范围
     */
    protected function applyFranchiseeScope($query)
    {
        if ($this->isFranchiseeLogin()) {
            $query->where('franchisee_id', $this->getFranchiseeId());
        }
    }

    /**
     * 校验渠道访问权限
     */
    protected function checkChannelAccess($row)
    {
        if ($this->isFranchiseeLogin() && (int)$row['franchisee_id'] !== $this->getFranchiseeId()) {
            $this->error(__('You have no permission'));
        }
    }

    /**
     * 关联销售下拉
     */
    protected function assignSalesList()
    {
        $query = \app\admin\model\Sales::where('status', 'normal');
        if ($this->isFranchiseeLogin()) {
            $query->where('franchisee_id', $this->getFranchiseeId());
        }
        $salesList = [];
        foreach ($query->select() as $sales) {
            $salesList[$sales->id] = $sales->username . ' / ' . $sales->name;
        }
        $this->view->assign('salesList', $salesList);
    }
}
