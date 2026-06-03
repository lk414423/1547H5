<?php

declare(strict_types=1);

namespace app\common\controller;

use app\common\library\SalesAuth;
use app\common\library\SalesSchemaService;
use think\Config;
use think\Hook;
use think\Lang;
use think\Loader;

/**
 * 销售 H5 API 基类
 */
class SalesApi extends Api
{
    /**
     * @var SalesAuth
     */
    protected $salesAuth = null;

    protected function _initialize()
    {
        check_cors_request();
        check_ip_allowed();
        SalesSchemaService::ensureSchema();
        $this->request->filter('trim,strip_tags,htmlspecialchars');

        $this->salesAuth = SalesAuth::instance();

        $controllername = Loader::parseName($this->request->controller());
        $token = $this->request->server('HTTP_TOKEN', $this->request->request('token'));

        if (!$this->salesAuth->match($this->noNeedLogin)) {
            $this->salesAuth->init($token);
            if (!$this->salesAuth->isLogin()) {
                $this->error(__('Please login first'), null, 401);
            }
        } elseif ($token) {
            $this->salesAuth->init($token);
        }

        $upload = \app\common\model\Config::upload();
        Hook::listen('upload_config_init', $upload);
        Config::set('upload', array_merge(Config::get('upload'), $upload));

        $langName = str_replace('.', '/', $controllername);
        $this->loadlang($langName);
    }

    /**
     * 当前登录销售ID
     */
    protected function getSalesId()
    {
        return (int)$this->salesAuth->getSales()->id;
    }

    /**
     * 加载语言包
     */
    protected function loadlang($name)
    {
        $name = preg_match("/^([a-zA-Z0-9_\.\/]+)\$/i", $name) ? $name : 'sales';
        $lang = $this->request->langset();
        $lang = preg_match("/^([a-zA-Z\-_]{2,10})\$/i", $lang) ? $lang : 'zh-cn';
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $lang . '/' . str_replace('.', '/', $name) . '.php');
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $lang . '/sales.php');
    }
}
