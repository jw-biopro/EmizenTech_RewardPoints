<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints;

use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;

class EmizenTech_RewardPoints extends Plugin
{
	public function install(InstallContext $installContext): void
     {
        parent::install($installContext);
     }

     public function uninstall(UninstallContext $context): void
     {
        parent::uninstall($context);
        if ($context->keepUserData()) {
            return;
        }
     }
}