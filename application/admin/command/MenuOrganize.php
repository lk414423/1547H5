<?php

declare(strict_types=1);

namespace app\admin\command;

use app\admin\library\MenuOrganizeService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * 整理后台菜单并中文化
 */
class MenuOrganize extends Command
{
    protected function configure()
    {
        $this->setName('menu:organize')
            ->setDescription('Organize admin menus and translate titles to Chinese');
    }

    protected function execute(Input $input, Output $output)
    {
        try {
            MenuOrganizeService::run();
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }
        $output->writeln('<info>菜单整理完成，请重新登录后台查看。</info>');
        return 0;
    }
}
