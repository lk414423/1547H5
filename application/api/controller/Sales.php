<?php

declare(strict_types=1);

namespace app\api\controller;

use app\common\controller\SalesApi;
use app\common\library\SalesService;
use think\Validate;

/**
 * 销售 H5 - 账号与首页
 */
class Sales extends SalesApi
{
    protected $noNeedLogin = ['login'];

    /**
     * 登录
     *
     * @ApiTitle (销售登录)
     * @ApiSummary  (账号密码登录，返回销售资料与Token)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales/login)
     * @ApiWeigh (10)
     * @ApiParams (name="account", type="string", required=true, description="销售账号")
     * @ApiParams (name="password", type="string", required=true, description="登录密码")
     * @ApiReturnParams (name="data.salesinfo", type="object", description="销售资料")
     * @ApiReturnParams (name="data.salesinfo.token", type="string", description="登录Token，后续请求Header携带")
     * @ApiReturnParams (name="data.salesinfo.id", type="integer", description="销售ID")
     * @ApiReturnParams (name="data.salesinfo.username", type="string", description="账号")
     * @ApiReturnParams (name="data.salesinfo.name", type="string", description="姓名")
     * @ApiReturnParams (name="data.salesinfo.commission_rate", type="string", description="佣金比例")
     * @ApiReturnParams (name="data.salesinfo.remain_commission", type="string", description="剩余佣金")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "登录成功",
     *   "data": {"salesinfo": {"id": 1, "username": "sales001", "name": "张三", "token": "uuid-token"}}
     * })
     */
    public function login()
    {
        $account = $this->request->post('account');
        $password = $this->request->post('password');
        if (!$account || !$password) {
            $this->error(__('Invalid parameters'));
        }
        if ($this->salesAuth->login($account, $password)) {
            $this->success(__('Logged in successful'), ['salesinfo' => $this->salesAuth->getSalesinfo()]);
        }
        $this->error($this->salesAuth->getError());
    }

    /**
     * 退出登录
     *
     * @ApiTitle (销售退出登录)
     * @ApiSummary  (清除当前Token)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales/logout)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "退出成功",
     *   "data": null
     * })
     */
    public function logout()
    {
        if ($this->salesAuth->logout()) {
            $this->success(__('Logout successful'));
        }
        $this->error(__('Logout failed'));
    }

    /**
     * 个人资料
     *
     * @ApiTitle (销售个人资料)
     * @ApiSummary  (获取当前登录销售完整资料及统计)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales/profile)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiReturnParams (name="data.salesinfo", type="object", description="销售资料，结构同登录返回")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "",
     *   "data": {"salesinfo": {"id": 1, "username": "sales001", "channel_count": 3, "remain_commission": "1200.00"}}
     * })
     */
    public function profile()
    {
        $this->success('', ['salesinfo' => $this->salesAuth->getSalesinfo()]);
    }

    /**
     * 工作台
     *
     * @ApiTitle (销售工作台)
     * @ApiSummary  (首页统计数据)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales/dashboard)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiReturnParams (name="data.profile", type="object", description="销售资料")
     * @ApiReturnParams (name="data.today_orders", type="integer", description="今日订单数")
     * @ApiReturnParams (name="data.today_amount", type="string", description="今日销售额")
     * @ApiReturnParams (name="data.pending_orders", type="integer", description="待处理订单数")
     * @ApiReturn ({
     *   "code": 1,
     *   "data": {"profile": {}, "today_orders": 2, "today_amount": "1500.00", "pending_orders": 1}
     * })
     */
    public function dashboard()
    {
        $data = SalesService::getDashboard($this->salesAuth->getSales());
        $this->success('', $data);
    }

    /**
     * 修改密码
     *
     * @ApiTitle (销售修改密码)
     * @ApiSummary  (GET 获取账号；POST 提交修改，成功后 Token 失效需重新登录)
     * @ApiMethod (GET)
     * @ApiMethod (POST)
     * @ApiRoute (/api/sales/changepwd)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
     * @ApiParams (name="oldpassword", type="string", required=false, description="原密码，POST 必填")
     * @ApiParams (name="newpassword", type="string", required=false, description="新密码，6-30位，POST 必填")
     * @ApiParams (name="renewpassword", type="string", required=false, description="确认新密码，POST 必填")
     * @ApiReturnParams (name="data.account", type="string", description="销售账号，GET 返回")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "密码修改成功，请重新登录",
     *   "data": null
     * })
     */
    public function changepwd()
    {
        if ($this->request->isGet()) {
            $sales = $this->salesAuth->getSales();
            $this->success('', [
                'account' => $sales->username,
            ]);
            return;
        }

        $oldpassword = $this->request->post('oldpassword', '', null);
        $newpassword = $this->request->post('newpassword', '', null);
        $renewpassword = $this->request->post('renewpassword', '', null);
        if (!$oldpassword || !$newpassword || !$renewpassword) {
            $this->error(__('Invalid parameters'));
        }
        if (!Validate::is($newpassword, '\S{6,30}') || !Validate::is($renewpassword, '\S{6,30}')) {
            $this->error(__('Please input correct password'));
        }
        if ($newpassword !== $renewpassword) {
            $this->error(__('Password and confirm password don\'t match'));
        }

        try {
            SalesService::changePassword($this->salesAuth->getSales(), $this->salesAuth, $oldpassword, $newpassword);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $this->salesAuth->logout();
        $this->success(__('Change password successful, please login again'));
    }


}
