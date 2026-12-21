<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Grid;

use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Component\Grid\Builder\GridBuilderInterface;
use Sylius\Component\Grid\Mutator\GridMutatorInterface;

final class AdminUserGridMutator implements GridMutatorInterface
{
    public const GRID = 'sylius_admin_admin_user';

    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder->addField(
            TwigField::create('has_passkey', '@OpenColibriSyliusAdminPasskeyLoginPlugin/admin/grid/field/has_passkey.html.twig')
                ->setPath('.')
                ->setLabel('opencolibri_sylius_admin_passkey_login.ui.passkey')
                ->withOptions([
                    'vars' => [
                        'th_class' => 'w-1 text-center',
                        'td_class' => 'text-center',
                    ],
                ]),
        );
    }
}
