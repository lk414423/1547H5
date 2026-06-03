<?php

namespace app\common\controller;

use app\common\library\Auth;
use RongCloud\RongCloud;
use think\Controller;

/**
 * 服务基类
 */
class Logic extends Controller
{

    protected $user = null;

    //融云SDK
    protected $RongSDK = null;
    //腾讯appid
    protected $tencentAppid = null;
    //腾讯密钥
    protected $tencentKey = null;
    //腾讯签名
    protected $tencentSign = null;
    //腾讯Url
    protected $tencentUrl = 'https://console.tim.qq.com/v4/';
    /**
     * 构造方法
     * @access public
     * @param Request $request Request 对象
     */
    public function __construct()
    {
        // $api = new \Tencent\TLSSigAPIv2($this->tencentAppid, $this->tencentKey);
        // $this->tencentSign = $api->genSig('kk');
        $this->RongSDK = new RongCloud(config('rong.appKey'), config('rong.appSecret'));
        // 控制器初始化
        $this->initialize();
    }

    /**
     * 初始化
     * @access protected
     * @return void
     */
    protected function initialize()
    {
        $this->user = Auth::instance();
    }
}
