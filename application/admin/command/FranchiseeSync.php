<?php

declare(strict_types=1);

namespace app\admin\command;

use app\admin\library\FranchiseeService;
use app\admin\model\Franchisee;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * 同步加盟商后台登录账号
 */
class FranchiseeSync extends Command
{
    protected function configure()
    {
        $this->setName('franchisee:sync')
            ->setDescription('Sync franchisee admin accounts for backend login');
    }

    protected function execute(Input $input, Output $output)
    {
        FranchiseeService::getGroupId();
        $list = Franchisee::select();
        $success = 0;
        foreach ($list as $row) {
            try {
                FranchiseeService::syncAdmin($row);
                $success++;
                $output->writeln("<info>Synced: {$row->username} (ID: {$row->id})</info>");
            } catch (\Exception $e) {
                $output->writeln("<error>Failed: {$row->username} - {$e->getMessage()}</error>");
            }
        }
        $output->writeln("<info>Done. Synced {$success}/" . count($list) . " franchisees.</info>");
    }
}
