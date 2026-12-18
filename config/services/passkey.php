<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyChecker;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Compiler\UserEntityRepositoryDecoratorPass;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyCheckerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\DeletePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\RenamePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Form\Type\PasskeyRenameType;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Grid\AdminUserGridMutator;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContext;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContextInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyAuthenticationSuccessHandler;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyCreationSuccessHandler;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyLoginListener;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyUserLoaderListener;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGenerator;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter\AdminPasskeyVoter;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Twig\AdminPasskeyExtension;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;

/*
 * Every service is registered under "opencolibri_sylius_admin_passkey_login.<type>.<name>", with an alias for
 * its class and, when it has one, for its interface (autowiring). The resource services (repository, factory and
 * manager of the admin passkey) are registered by Sylius.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('opencolibri_sylius_admin_passkey_login.security.user_handle_generator', UserHandleGenerator::class)
        ->args([
            param('opencolibri_sylius_admin_passkey_login.user_handle_secret'),
        ])
    ;
    $services->alias(UserHandleGenerator::class, 'opencolibri_sylius_admin_passkey_login.security.user_handle_generator');
    $services->alias(UserHandleGeneratorInterface::class, 'opencolibri_sylius_admin_passkey_login.security.user_handle_generator');

    $services->alias(AdminPasskeyRepositoryInterface::class, 'opencolibri_sylius_admin_passkey_login.repository.admin_passkey');
    $services->alias(AdminPasskeyFactoryInterface::class, 'opencolibri_sylius_admin_passkey_login.factory.admin_passkey');

    $services->set('opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record', AdminPasskeyCredentialRecordRepository::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.factory.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.manager.admin_passkey'),
            service('security.helper'),
            service('opencolibri_sylius_admin_passkey_login.security.user_handle_generator'),
            service('clock'),
        ])
    ;
    $services->alias(AdminPasskeyCredentialRecordRepository::class, 'opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record');

    $services->set('opencolibri_sylius_admin_passkey_login.repository.admin_passkey_user_entity', AdminPasskeyUserEntityRepository::class)
        ->args([
            service('sylius.repository.admin_user'),
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.security.user_handle_generator'),
            service('sylius.canonicalizer'),
        ])
    ;
    $services->alias(AdminPasskeyUserEntityRepository::class, 'opencolibri_sylius_admin_passkey_login.repository.admin_passkey_user_entity');

    $services->set('opencolibri_sylius_admin_passkey_login.security.admin_firewall_context', AdminFirewallContext::class)
        ->args([
            service('security.helper'),
            service('request_stack'),
            param('opencolibri_sylius_admin_passkey_login.firewall'),
        ])
    ;
    $services->alias(AdminFirewallContext::class, 'opencolibri_sylius_admin_passkey_login.security.admin_firewall_context');
    $services->alias(AdminFirewallContextInterface::class, 'opencolibri_sylius_admin_passkey_login.security.admin_firewall_context');

    // The repositories configured in the WebAuthn bundle (webauthn.credential_repository, webauthn.user_repository) are
    // decorated: the plugin's repositories answer the requests of its firewall, the decorated ones every other request.
    $services->set('opencolibri_sylius_admin_passkey_login.repository.firewall_aware_credential_record', FirewallAwareCredentialRecordRepository::class)
        ->decorate(CredentialRecordRepositoryInterface::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record'),
            service('.inner'),
            service('opencolibri_sylius_admin_passkey_login.security.admin_firewall_context'),
        ])
    ;
    $services->alias(FirewallAwareCredentialRecordRepository::class, 'opencolibri_sylius_admin_passkey_login.repository.firewall_aware_credential_record');

    // The class becomes RegisteringFirewallAwareUserEntityRepository when the decorated repository can register users
    // (UserEntityRepositoryDecoratorPass).
    $services->set(UserEntityRepositoryDecoratorPass::DECORATOR_ID, FirewallAwareUserEntityRepository::class)
        ->decorate(PublicKeyCredentialUserEntityRepositoryInterface::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey_user_entity'),
            service('.inner'),
            service('opencolibri_sylius_admin_passkey_login.security.admin_firewall_context'),
        ])
    ;
    $services->alias(FirewallAwareUserEntityRepository::class, UserEntityRepositoryDecoratorPass::DECORATOR_ID);

    $services->set('opencolibri_sylius_admin_passkey_login.security.passkey_creation_success_handler', PasskeyCreationSuccessHandler::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.manager.admin_passkey'),
            service('security.authorization_checker'),
            service('event_dispatcher'),
        ])
    ;
    $services->alias(PasskeyCreationSuccessHandler::class, 'opencolibri_sylius_admin_passkey_login.security.passkey_creation_success_handler');

    $services->set('opencolibri_sylius_admin_passkey_login.security.passkey_authentication_success_handler', PasskeyAuthenticationSuccessHandler::class)
        ->args([
            service('security.helper'),
            service('router'),
            param('opencolibri_sylius_admin_passkey_login.routes.default_target'),
        ])
    ;
    $services->alias(PasskeyAuthenticationSuccessHandler::class, 'opencolibri_sylius_admin_passkey_login.security.passkey_authentication_success_handler');

    $services->set('opencolibri_sylius_admin_passkey_login.security.passkey_user_loader_listener', PasskeyUserLoaderListener::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            param('opencolibri_sylius_admin_passkey_login.firewall'),
        ])
        ->tag('kernel.event_subscriber')
    ;
    $services->alias(PasskeyUserLoaderListener::class, 'opencolibri_sylius_admin_passkey_login.security.passkey_user_loader_listener');

    $services->set('opencolibri_sylius_admin_passkey_login.security.passkey_login_listener', PasskeyLoginListener::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('event_dispatcher'),
            param('opencolibri_sylius_admin_passkey_login.firewall'),
        ])
        ->tag('kernel.event_subscriber')
    ;
    $services->alias(PasskeyLoginListener::class, 'opencolibri_sylius_admin_passkey_login.security.passkey_login_listener');

    $services->set('opencolibri_sylius_admin_passkey_login.controller.delete_passkey', DeletePasskeyAction::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.manager.admin_passkey'),
            service('security.authorization_checker'),
            service('security.csrf.token_manager'),
            service('event_dispatcher'),
        ])
        ->tag('controller.service_arguments')
    ;
    $services->alias(DeletePasskeyAction::class, 'opencolibri_sylius_admin_passkey_login.controller.delete_passkey');

    $services->set('opencolibri_sylius_admin_passkey_login.controller.rename_passkey', RenamePasskeyAction::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.manager.admin_passkey'),
            service('security.authorization_checker'),
            service('form.factory'),
            service('router'),
            service('twig'),
            service('event_dispatcher'),
            param('opencolibri_sylius_admin_passkey_login.routes.admin_user_update'),
        ])
        ->tag('controller.service_arguments')
    ;
    $services->alias(RenamePasskeyAction::class, 'opencolibri_sylius_admin_passkey_login.controller.rename_passkey');

    $services->set('opencolibri_sylius_admin_passkey_login.form.type.passkey_rename', PasskeyRenameType::class)
        ->tag('form.type')
    ;
    $services->alias(PasskeyRenameType::class, 'opencolibri_sylius_admin_passkey_login.form.type.passkey_rename');

    $services->set('opencolibri_sylius_admin_passkey_login.checker.admin_passkey', AdminPasskeyChecker::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
        ])
        ->tag('kernel.reset', ['method' => 'reset'])
    ;
    $services->alias(AdminPasskeyChecker::class, 'opencolibri_sylius_admin_passkey_login.checker.admin_passkey');
    $services->alias(AdminPasskeyCheckerInterface::class, 'opencolibri_sylius_admin_passkey_login.checker.admin_passkey');

    $services->set('opencolibri_sylius_admin_passkey_login.security.voter.admin_passkey', AdminPasskeyVoter::class)
        ->tag('security.voter')
    ;
    $services->alias(AdminPasskeyVoter::class, 'opencolibri_sylius_admin_passkey_login.security.voter.admin_passkey');

    $services->set('opencolibri_sylius_admin_passkey_login.grid.mutator.admin_user', AdminUserGridMutator::class)
        ->tag('sylius.grid_mutator', ['grid' => AdminUserGridMutator::GRID])
    ;
    $services->alias(AdminUserGridMutator::class, 'opencolibri_sylius_admin_passkey_login.grid.mutator.admin_user');

    $services->set('opencolibri_sylius_admin_passkey_login.twig.extension.admin_passkey', AdminPasskeyExtension::class)
        ->args([
            service('opencolibri_sylius_admin_passkey_login.repository.admin_passkey'),
            service('opencolibri_sylius_admin_passkey_login.checker.admin_passkey'),
            service('router'),
            param('opencolibri_sylius_admin_passkey_login.firewall'),
            param('opencolibri_sylius_admin_passkey_login.profile'),
            param('opencolibri_sylius_admin_passkey_login.routes.admin_user_update'),
        ])
        ->tag('twig.extension')
    ;
    $services->alias(AdminPasskeyExtension::class, 'opencolibri_sylius_admin_passkey_login.twig.extension.admin_passkey');
};
