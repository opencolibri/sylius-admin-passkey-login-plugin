<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\CustomModel\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;

/**
 * The model of an application that adds a column to the passkeys, as documented in the README.
 *
 * Only mapped in the "test_custom_model" environment: it uses the same table as the default model.
 */
#[ORM\Entity]
#[ORM\Table(name: 'opencolibri_admin_passkey')]
class CustomAdminPasskey extends AdminPasskey
{
    public const DEFAULT_DEVICE_TYPE = 'unknown';

    #[ORM\Column(name: 'device_type', type: Types::STRING, length: 50, nullable: true)]
    private ?string $deviceType = self::DEFAULT_DEVICE_TYPE;

    public function getDeviceType(): ?string
    {
        return $this->deviceType;
    }

    public function setDeviceType(?string $deviceType): void
    {
        $this->deviceType = $deviceType;
    }
}
