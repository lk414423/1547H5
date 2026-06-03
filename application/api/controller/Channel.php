<?php

declare(strict_types=1);

namespace app\api\controller;

use app\common\controller\ChannelApi;
use app\common\library\ChannelService;
use think\Validate;

/**
 * 渠道 H5 - 账号与首页
 */
class Channel extends ChannelApi
{
    protected $noNeedLogin = ['login'];

    /**
     * 登录
     *
     * @ApiTitle (渠道登录)
     * @ApiSummary  (账号密码登录，返回渠道资料与Token)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel/login)
     * @ApiWeigh (10)
     * @ApiParams (name="account", type="string", required=true, description="渠道账号")
     * @ApiParams (name="password", type="string", required=true, description="登录密码")
     * @ApiReturnParams (name="data.channelinfo", type="object", description="渠道资料")
     * @ApiReturnParams (name="data.channelinfo.token", type="string", description="登录Token")
     * @ApiReturnParams (name="data.channelinfo.show_commission", type="integer", description="佣金模块:0隐藏,1展示")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "登录成功",
     *   "data": {"channelinfo": {"id": 1, "username": "channel001", "name": "渠道A", "token": "uuid"}}
     * })
     */
    public function login()
    {
        $account = $this->request->post('account');
        $password = $this->request->post('password');
        if (!$account || !$password) {
            $this->error(__('Invalid parameters'));
        }
        if ($this->channelAuth->login($account, $password, 'h5')) {
            $this->success(__('Logged in successful'), ['channelinfo' => $this->channelAuth->getChannelInfo()]);
        }
        $this->error($this->channelAuth->getError());
    }

    /**
     * 退出登录
     *
     * @ApiTitle (渠道退出登录)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel/logout)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiReturn ({"code": 1, "msg": "退出成功", "data": null})
     */
    public function logout()
    {
        if ($this->channelAuth->logout()) {
            $this->success(__('Logout successful'));
        }
        $this->error(__('Logout failed'));
    }

    /**
     * 个人资料
     *
     * @ApiTitle (渠道个人资料)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel/profile)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiReturnParams (name="data.channelinfo", type="object", description="渠道资料，show_commission=0时不含佣金字段")
     * @ApiReturn ({"code": 1, "data": {"channelinfo": {"id": 1, "name": "渠道A"}}})
     */
    public function profile()
    {
        $this->success('', ['channelinfo' => $this->channelAuth->getChannelInfo()]);
    }

    /**
     * 工作台
     *
     * @ApiTitle (渠道工作台)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel/dashboard)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiReturnParams (name="data.today_orders", type="integer", description="今日订单数")
     * @ApiReturnParams (name="data.today_amount", type="string", description="今日销售额")
     * @ApiReturn ({"code": 1, "data": {"profile": {}, "today_orders": 1, "today_amount": "500.00"}})
     */
    public function dashboard()
    {
        $data = ChannelService::getDashboard($this->channelAuth->getChannel());
        if (!(int)$this->channelAuth->getChannel()->show_commission) {
            unset($data['profile']['remain_commission'], $data['profile']['total_commission'], $data['profile']['withdrawn_commission'], $data['profile']['pending_withdraw']);
        }
        $this->success('', $data);
    }

    /**
     * 修改密码
     *
     * @ApiTitle (渠道修改密码)
     * @ApiMethod (POST)
     * @ApiRoute (/api/channel/changepwd)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     * @ApiParams (name="oldpassword", type="string", required=true, description="原密码")
     * @ApiParams (name="newpassword", type="string", required=true, description="新密码，6-30位")
     * @ApiReturn ({"code": 1, "msg": "密码修改成功，请重新登录"})
     */
    public function changepwd()
    {
        $oldpassword = $this->request->post('oldpassword', '', null);
        $newpassword = $this->request->post('newpassword', '', null);
        if (!$oldpassword || !$newpassword) {
            $this->error(__('Invalid parameters'));
        }
        if (!Validate::is($newpassword, '\S{6,30}')) {
            $this->error(__('Please input correct password'));
        }

        $channel = $this->channelAuth->getChannel();
        if ($channel->password !== $this->channelAuth->getEncryptPassword($oldpassword, $channel->salt)) {
            $this->error(__('Password is incorrect'));
        }

        $salt = \fast\Random::alnum();
        $channel->save([
            'salt'     => $salt,
            'password' => $this->channelAuth->getEncryptPassword($newpassword, $salt),
        ]);
        $this->channelAuth->logout();
        $this->success(__('Change password successful, please login again'));
    }

    /**
     * 个人资料（兼容）
     *
     * @ApiTitle (渠道资料-兼容)
     * @ApiMethod (GET)
     * @ApiRoute (/api/channel/index)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="渠道登录Token")
     */
    public function index()
    {
        $this->profile();
    }
}
