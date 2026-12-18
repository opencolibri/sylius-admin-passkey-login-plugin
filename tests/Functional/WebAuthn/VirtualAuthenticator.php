<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Functional\WebAuthn;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;

/**
 * A software passkey (ES256, "none" attestation) that answers the WebAuthn options of the server the way a browser
 * and a platform authenticator would: it builds the JSON that PublicKeyCredential::toJSON() sends to the server.
 */
final class VirtualAuthenticator
{
    private const FLAG_USER_PRESENT = 0x01;

    private const FLAG_USER_VERIFIED = 0x04;

    private const FLAG_ATTESTED_CREDENTIAL_DATA = 0x40;

    private readonly \OpenSSLAsymmetricKey $privateKey;

    private readonly string $credentialId;

    private ?string $userHandle = null;

    private int $signCount = 0;

    public function __construct(
        private readonly string $origin = 'https://localhost',
    ) {
        $privateKey = openssl_pkey_new(['private_key_type' => \OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (false === $privateKey) {
            throw new \RuntimeException('Unable to generate the passkey key pair.');
        }

        $this->privateKey = $privateKey;
        $this->credentialId = random_bytes(32);
    }

    public function getCredentialId(): string
    {
        return $this->credentialId;
    }

    /**
     * @param array<string, mixed> $options The PublicKeyCredentialCreationOptions JSON sent by the server
     *
     * @return array<string, mixed> The PublicKeyCredential JSON sent back to the server
     */
    public function create(array $options): array
    {
        $this->userHandle = self::base64UrlDecode(self::stringAt($options, 'user', 'id'));

        $clientDataJson = $this->clientDataJson('webauthn.create', self::stringAt($options, 'challenge'));
        $authenticatorData = $this->authenticatorData(
            self::optionalStringAt($options, 'rp', 'id') ?? $this->rpId(),
            self::FLAG_USER_PRESENT | self::FLAG_USER_VERIFIED | self::FLAG_ATTESTED_CREDENTIAL_DATA,
        )
            . str_repeat("\0", 16) // AAGUID
            . pack('n', strlen($this->credentialId))
            . $this->credentialId
            . $this->cosePublicKey()
        ;

        $attestationObject = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authenticatorData))
        ;

        return [
            'id' => self::base64UrlEncode($this->credentialId),
            'rawId' => self::base64UrlEncode($this->credentialId),
            'type' => 'public-key',
            'authenticatorAttachment' => 'platform',
            'clientExtensionResults' => [],
            'response' => [
                'clientDataJSON' => self::base64UrlEncode($clientDataJson),
                'attestationObject' => self::base64UrlEncode((string) $attestationObject),
                'transports' => ['internal'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $options The PublicKeyCredentialRequestOptions JSON sent by the server
     *
     * @return array<string, mixed> The PublicKeyCredential JSON sent back to the server
     */
    public function get(array $options): array
    {
        if (null === $this->userHandle) {
            throw new \LogicException('The passkey must be created before it can sign in.');
        }

        $clientDataJson = $this->clientDataJson('webauthn.get', self::stringAt($options, 'challenge'));
        $authenticatorData = $this->authenticatorData(
            self::optionalStringAt($options, 'rpId') ?? $this->rpId(),
            self::FLAG_USER_PRESENT | self::FLAG_USER_VERIFIED,
        );

        openssl_sign($authenticatorData . hash('sha256', $clientDataJson, true), $signature, $this->privateKey, \OPENSSL_ALGO_SHA256);
        if (!is_string($signature)) {
            throw new \RuntimeException('Unable to sign the assertion.');
        }

        return [
            'id' => self::base64UrlEncode($this->credentialId),
            'rawId' => self::base64UrlEncode($this->credentialId),
            'type' => 'public-key',
            'authenticatorAttachment' => 'platform',
            'clientExtensionResults' => [],
            'response' => [
                'clientDataJSON' => self::base64UrlEncode($clientDataJson),
                'authenticatorData' => self::base64UrlEncode($authenticatorData),
                'signature' => self::base64UrlEncode($signature),
                'userHandle' => self::base64UrlEncode($this->userHandle),
            ],
        ];
    }

    private function clientDataJson(string $type, string $challenge): string
    {
        return json_encode([
            'type' => $type,
            'challenge' => $challenge,
            'origin' => $this->origin,
            'crossOrigin' => false,
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }

    private function authenticatorData(string $rpId, int $flags): string
    {
        return hash('sha256', $rpId, true) . chr($flags & 0xFF) . pack('N', ++$this->signCount);
    }

    private function cosePublicKey(): string
    {
        $details = openssl_pkey_get_details($this->privateKey);
        if (false === $details) {
            throw new \RuntimeException('Unable to read the passkey public key.');
        }

        $x = self::stringAt($details, 'ec', 'x');
        $y = self::stringAt($details, 'ec', 'y');

        return (string) MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2)) // kty: EC2
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7)) // alg: ES256
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1)) // crv: P-256
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create(str_pad($x, 32, "\0", \STR_PAD_LEFT)))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create(str_pad($y, 32, "\0", \STR_PAD_LEFT)))
        ;
    }

    /** @param array<mixed> $data */
    private static function stringAt(array $data, string ...$keys): string
    {
        return self::optionalStringAt($data, ...$keys) ?? throw new \InvalidArgumentException(sprintf('Missing "%s".', implode('.', $keys)));
    }

    /** @param array<mixed> $data */
    private static function optionalStringAt(array $data, string ...$keys): ?string
    {
        $value = $data;
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return is_string($value) ? $value : null;
    }

    private function rpId(): string
    {
        return (string) parse_url($this->origin, \PHP_URL_HOST);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
