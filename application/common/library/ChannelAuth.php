<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Channel;
use app\common\model\ChannelToken;
use app\common\model\ChannelWithdraw;
use fast\Random;
use think\Db;
use think\Exception;
use think\Hook;

/**
 * 渠道 H5/PC API 认证（支持多端同时登录）
 */
class ChannelAuth
{
    protected static $instance = null;

    protected $_error = '';

    protected $_logined = false;

    protected $_channel = null;

    protected $_token = '';

    protected $keeptime = 2592000;

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new static();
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

    public function init($token)
    {
        if (!$token) {
            return false;
        }
        $data = ChannelToken::get(['token' => $token]);
        if (!$data) {
            return false;
        }
        if ($data['expiretime'] > 0 && $data['expiretime'] <= time()) {
            return false;
        }
        $channel = Channel::get($data['channel_id']);
        if (!$channel || $channel['status'] != 'normal') {
            return false;
        }
        $this->_channel = $channel;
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

    public function getChannel()
    {
        return $this->_channel;
    }

    public function getChannelInfo()
    {
        if (!$this->_channel) {
            return [];
        }
        $info = ChannelService::getFullProfile($this->_channel);
        $info['token'] = $this->_token;
        if (!(int)$this->_channel->show_commission) {
            unset(
                $info['remain_commission'],
                $info['total_commission'],
                $info['withdrawn_commission'],
                $info['pending_withdraw']
            );
        }
        return $info;
    }

    /**
     * @param string $account  账号
     * @param string $password 密码
     * @param string $clientType h5|pc
     */
    public function login($account, $password, $clientType = 'h5')
    {
        $channel = Channel::get(['username' => $account]);
        if (!$channel) {
            $this->setError('Account is incorrect');
            return false;
        }
        if ($channel['status'] != 'normal') {
            $this->setError('Account is locked');
            return false;
        }
        if ($channel->password != $this->getEncryptPassword($password, $channel->salt)) {
            $this->setError('Password is incorrect');
            return false;
        }
        return $this->direct((int)$channel->id, $clientType);
    }

    /**
     * 登录（不清除其他端 Token，支持 PC+H5 同时在线）
     */
    public function direct($channelId, $clientType = 'h5')
    {
        $channel = Channel::get($channelId);
        if (!$channel || $channel['status'] != 'normal') {
            return false;
        }
        Db::startTrans();
        try {
            $time = time();
            $channel->save([
                'logintime' => $time,
                'loginip'   => request()->ip(),
            ]);
            $this->_channel = $channel;
            $this->_token = Random::uuid();
            ChannelToken::create([
                'token'       => $this->_token,
                'channel_id'  => $channel->id,
                'client_type' => in_array($clientType, ['h5', 'pc'], true) ? $clientType : 'h5',
                'expiretime'  => $time + $this->keeptime,
            ]);
            $this->_logined = true;
            Hook::listen('channel_login_successed', $channel);
            Db::commit();
        } catch (Exception $e) {
            Db::rollback();
            $this->setError($e->getMessage());
            return false;
        }
        return true;
    }

    public function logout()
    {
        if ($this->_token) {
            ChannelToken::where('token', $this->_token)->delete();
        }
        $this->_logined = false;
        $this->_channel = null;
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
        return in_array(strtolower($request->action()), $arr) || in_array('*', $arr);
    }
}
