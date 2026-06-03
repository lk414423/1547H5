<?php

declare(strict_types=1);

namespace app\admin\library\traits;

/**
 * 加盟商数据隔离
 */
trait FranchiseeScope
{
    /**
     * 是否加盟商登录
     */
    protected function isFranchiseeLogin()
    {
        return $this->auth->isFranchisee();
    }

    /**
     * 当前加盟商ID
     */
    protected function getFranchiseeId()
    {
        return $this->auth->getFranchiseeId();
    }

    /**
     * 禁止加盟商执行的操作
     */
    protected function denyFranchiseeAction()
    {
        if ($this->isFranchiseeLogin()) {
            $this->error(__('You have no permission'));
        }
    }

    /**
     * 校验加盟商是否有权访问该记录
     */
    protected function checkFranchiseeAccess($row)
    {
        if ($this->isFranchiseeLogin() && (int)$row['id'] !== $this->getFranchiseeId()) {
            $this->error(__('You have no permission'));
        }
    }

    /**
     * 校验余额明细归属
     */
    protected function checkFranchiseeBalanceAccess($franchiseeId)
    {
        if ($this->isFranchiseeLogin() && (int)$franchiseeId !== $this->getFranchiseeId()) {
            $this->error(__('You have no permission'));
        }
    }
}
