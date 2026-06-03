<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Sales;
use app\common\model\SalesToken;
use app\common\library\SalesService;
use fast\Random;
use think\Config;
use think\Db;
use think\Exception;
use think\Hook;

/**
 * 销售 H5 端认证
 */
class SalesAuth
{
    protected static $instance = null;

    protected $_error = '';

    protected $_logined = false;

    protected $_sales = null;

    protected $_token = '';

    protected $keeptime = 2592000;

    protected $options = [];

    protected $allowFields = ['id', 'username', 'name', 'job_no', 'commission_rate', 'owner_type', 'franchisee_id', 'status'];

    public function __construct($options = [])
    {
        $this->options = array_merge([
            'token_type' => 'sales',
        ], $options);
    }

    public static function instance($options = [])
    {
        if (is_null(self::$instance)) {
            self::$instance = new static($options);
        }
        return self::$instance;
    }

    public function getError()
    {
        return $this->_error ? __($this->_error) : '';
    }

    public function setError($error)
    {
        $this->_error = $error;
        return $this;
    }

    public function getEncryptPassword($password, $salt = '')
    {
        return md5(md5($password) . $salt);
    }

    /**
     * 初始化 Token
     */
    public function init($token)
    {
        if (!$token) {
            return false;
        }
        $data = SalesToken::get(['token' => $token]);
        if (!$data) {
            return false;
        }
        if ($data['expiretime'] > 0 && $data['expiretime'] <= time()) {
            return false;
        }
        $sales = Sales::get($data['sales_id']);
        if (!$sales || $sales['status'] != 'normal') {
            return false;
        }
        $this->_sales = $sales;
        $this->_token = $token;
        $this->_logined = true;
        return true;
    }

    public function isLogin()
    {
        return $this->_logined;
    }

    public function getToken()
    {
        return $this->_token;
    }

    public function getSales()
    {
        return $this->_sales;
    }

    public function getSalesinfo()
    {
        if (!$this->_sales) {
            return [];
        }
        $info = SalesService::getFullProfile($this->_sales);
        $info['token'] = $this->_token;
        return $info;
    }

    /**
     * 销售登录
     */
    public function login($account, $password)
    {
        $sales = Sales::get(['username' => $account]);
        if (!$sales) {
            $this->setError('Account is incorrect');
            return false;
        }
        if ($sales['status'] != 'normal') {
            $this->setError('Account is locked');
            return false;
        }
        if ($sales->password != $this->getEncryptPassword($password, $sales->salt)) {
            $this->setError('Password is incorrect');
            return false;
        }
        return $this->direct($sales->id);
    }

    /**
     * 直接登录
     */
    public function direct($salesId)
    {
        $sales = Sales::get($salesId);
        if (!$sales || $sales['status'] != 'normal') {
            return false;
        }
        Db::startTrans();
        try {
            $time = time();
            $this->_token = Random::uuid();
            $sales->save([
                'logintime' => $time,
                'loginip'   => request()->ip(),
            ]);
            $this->_sales = $sales;
            $expiretime = $time + $this->keeptime;
            SalesToken::create([
                'token'      => $this->_token,
                'sales_id'   => $sales->id,
                'expiretime' => $expiretime,
            ]);
            $this->_logined = true;
            Hook::listen('sales_login_successed', $sales);
            Db::commit();
        } catch (Exception $e) {
            Db::rollback();
            $this->setError($e->getMessage());
            return false;
        }
        return true;
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        if ($this->_token) {
            SalesToken::where('token', $this->_token)->delete();
        }
        $this->_logined = false;
        $this->_sales = null;
        $this->_token = '';
        return true;
    }

    public function match($arr = [])
    {
        $request = request();
        $arr = is_array($arr) ? $arr : explode(',', $arr);
        if (!$arr) {
            return false;
        }
        $arr = array_map('strtolower', $arr);
        if (in_array(strtolower($request->action()), $arr) || in_array('*', $arr)) {
            return true;
        }
        return false;
    }
}
