<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Configuration;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Form\Type\PasskeyRenameType;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class RenamePasskeyAction
{
    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $generator,
        private readonly Environment $twig,
        private readonly string $adminUserUpdateRoute = Configuration::DEFAULT_ADMIN_USER_UPDATE_ROUTE,
    ) {
    }

    public function __invoke(Request $request, int $id): Response
    {
        $adminUser = $this->security->getUser();
        $passkey = $this->adminPasskeyRepository->find($id);
        if (
            null === $passkey ||
            !$adminUser instanceof AdminUserInterface ||
            $passkey->getAdminUser()->getId() !== $adminUser->getId()
        ) {
            throw new NotFoundHttpException('Passkey not found.');
        }

        $form = $this->formFactory->create(PasskeyRenameType::class, ['name' => $passkey->getName()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $passkey->setName(AdminPasskey::normalizeName($form->get('name')->getData()));
            $this->entityManager->flush();

            $session = $request->hasSession() ? $request->getSession() : null;
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('success', 'opencolibri_sylius_admin_passkey_login.passkey_renamed');
            }

            return new RedirectResponse($this->generator->generate($this->adminUserUpdateRoute, ['id' => $adminUser->getId()]));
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
