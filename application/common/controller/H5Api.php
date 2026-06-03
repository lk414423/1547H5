<?php

declare(strict_types=1);

namespace app\common\controller;

use app\common\library\ChannelAuth;
use app\common\library\SalesAuth;
use app\common\library\SalesSchemaService;
use think\Config;
use think\Hook;
use think\Lang;
use think\Loader;

/**
 * 销售/渠道 H5 统一 API 基类（Token 自动识别身份）
 */
class H5Api extends Api
{
    /**
     * @var SalesAuth
     */
    protected $salesAuth = null;

    /**
     * @var ChannelAuth
     */
    protected $channelAuth = null;

    /**
     * 当前操作身份: sales | channel
     *
     * @var string
     */
    protected $operatorType = '';

    protected function _initialize()
    {
        check_cors_request();
        check_ip_allowed();
        SalesSchemaService::ensureSchema();
        $this->request->filter('trim,strip_tags,htmlspecialchars');

        $this->salesAuth = SalesAuth::instance();
        $this->channelAuth = ChannelAuth::instance();

        $token = $this->request->server('HTTP_TOKEN', $this->request->request('token'));
        $needLogin = !$this->matchNoNeedLogin();

        if ($needLogin) {
            $this->resolveOperator($token, true);
        } elseif ($token) {
            $this->resolveOperator($token, false);
        }

        $upload = \app\common\model\Config::upload();
        Hook::listen('upload_config_init', $upload);
        Config::set('upload', array_merge(Config::get('upload'), $upload));

        $controllername = Loader::parseName($this->request->controller());
        $langName = str_replace('.', '/', $controllername);
        $this->loadlang($langName);
    }

    /**
     * 解析 Token 对应身份（优先销售）
     */
    protected function resolveOperator($token, $required = true)
    {
        if ($token && $this->salesAuth->init($token) && $this->salesAuth->isLogin()) {
            $this->operatorType = 'sales';
            return;
        }
        if ($token && $this->channelAuth->init($token) && $this->channelAuth->isLogin()) {
            $this->operatorType = 'channel';
            return;
        }
        if ($required) {
            $this->error(__('Please login first'), null, 401);
        }
    }

    protected function matchNoNeedLogin()
    {
        $actions = is_array($this->noNeedLogin) ? $this->noNeedLogin : explode(',', (string)$this->noNeedLogin);
        $actions = array_map('strtolower', array_filter($actions));
        if (in_array('*', $actions, true)) {
            return true;
        }
        return in_array(strtolower($this->request->action()), $actions, true);
    }

    protected function getOperatorType()
    {
        return $this->operatorType;
    }

    protected function getSalesId()
    {
        return (int)$this->salesAuth->getSales()->id;
    }

    protected function getChannelId()
    {
        return (int)$this->channelAuth->getChannel()->id;
    }

    protected function getChannel()
    {
        return $this->channelAuth->getChannel();
    }

    /**
     * 仅销售端可用
     */
    protected function requireSales()
    {
        if ($this->operatorType !== 'sales') {
            $this->error('当前身份无权操作', null, 403);
        }
    }

    protected function loadlang($name)
    {
        $name = preg_match("/^([a-zA-Z0-9_\.\/]+)\$/i", $name) ? $name : 'order';
        $lang = $this->request->langset();
        $lang = preg_match("/^([a-zA-Z\-_]{2,10})\$/i", $lang) ? $lang : 'zh-cn';
        $base = APP_PATH . $this->request->module() . '/lang/' . $lang . '/';
        Lang::load($base . str_replace('.', '/', $name) . '.php');
        Lang::load($base . 'sales.php');
        Lang::load($base . 'channel.php');
    }
}
