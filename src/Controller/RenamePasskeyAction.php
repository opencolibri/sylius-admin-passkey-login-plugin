<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Configuration;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyRenamedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Form\Type\PasskeyRenameType;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter\AdminPasskeyVoter;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Twig\Environment;

final class RenamePasskeyAction
{
    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $generator,
        private readonly Environment $twig,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly string $adminUserUpdateRoute = Configuration::DEFAULT_ADMIN_USER_UPDATE_ROUTE,
    ) {
    }

    public function __invoke(Request $request, int $id): Response
    {
        $passkey = $this->adminPasskeyRepository->find($id);
        if (null === $passkey || !$this->authorizationChecker->isGranted(AdminPasskeyVoter::MANAGE, $passkey)) {
            throw new NotFoundHttpException('Passkey not found.');
        }

        $form = $this->formFactory->create(PasskeyRenameType::class, ['name' => $passkey->getName()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $previousName = $passkey->getName();
            $passkey->setName(AdminPasskey::normalizeName($form->get('name')->getData()));
            $this->entityManager->flush();

            if ($previousName !== $passkey->getName()) {
                $this->eventDispatcher->dispatch(new PasskeyRenamedEvent($passkey, $request, $previousName));
            }

            $session = $request->hasSession() ? $request->getSession() : null;
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('success', 'opencolibri_sylius_admin_passkey_login.passkey_renamed');
            }

            return new RedirectResponse($this->generator->generate($this->adminUserUpdateRoute, ['id' => $passkey->getAdminUser()->getId()]));
        }

        return new Response(
            $this->twig->render('@OpenColibriSyliusAdminPasskeyLoginPlugin/admin/passkey/rename.html.twig', [
                'passkey' => $passkey,
                'form' => $form->createView(),
            ]),
            $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK,
        );
    }
}
