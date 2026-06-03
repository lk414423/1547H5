<?php

declare(strict_types=1);

namespace app\common\controller;

use app\common\library\ChannelAuth;
use app\admin\library\ChannelAdminService;
use app\common\library\SalesSchemaService;
use think\Config;
use think\Hook;
use think\Lang;
use think\Loader;

/**
 * 渠道 H5 API 基类
 */
class ChannelApi extends Api
{
    /**
     * @var ChannelAuth
     */
    protected $channelAuth = null;

    protected function _initialize()
    {
        check_cors_request();
        check_ip_allowed();
        ChannelAdminService::ensureSchema();
        SalesSchemaService::ensureSchema();
        $this->request->filter('trim,strip_tags,htmlspecialchars');

        $this->channelAuth = ChannelAuth::instance();

        $controllername = Loader::parseName($this->request->controller());
        $token = $this->request->server('HTTP_TOKEN', $this->request->request('token'));

        if (!$this->channelAuth->match($this->noNeedLogin)) {
            $this->channelAuth->init($token);
            if (!$this->channelAuth->isLogin()) {
                $this->error(__('Please login first'), null, 401);
            }
        } elseif ($token) {
            $this->channelAuth->init($token);
        }

        $upload = \app\common\model\Config::upload();
        Hook::listen('upload_config_init', $upload);
        Config::set('upload', array_merge(Config::get('upload'), $upload));

        $langName = str_replace('.', '/', $controllername);
        $this->loadlang($langName);
    }

    /**
     * 当前登录渠道ID
     */
    protected function getChannelId()
    {
        return (int)$this->channelAuth->getChannel()->id;
    }

    /**
     * 加载语言包
     */
    protected function loadlang($name)
    {
        $name = preg_match("/^([a-zA-Z0-9_\.\/]+)\$/i", $name) ? $name : 'channel';
        $lang = $this->request->langset();
        $lang = preg_match("/^([a-zA-Z\-_]{2,10})\$/i", $lang) ? $lang : 'zh-cn';
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $lang . '/' . str_replace('.', '/', $name) . '.php');
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $lang . '/channel.php');
    }
}
