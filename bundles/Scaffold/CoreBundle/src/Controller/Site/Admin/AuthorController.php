<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller\Site\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Entity\AbstractAuthor;
use Scaffold\CoreBundle\Factory\AuthorFactory;
use Scaffold\CoreBundle\Form\Author\AuthorType;
use Scaffold\CoreBundle\Repository\AuthorRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/site-admin/author')]
class AuthorController extends AbstractController
{
    #[Route('/', 'app_site_admin_author_index', methods: ['GET'])]
    public function index(AuthorRepository $authorRepository): Response
    {
        return $this->render('@ScaffoldCore/site/admin/author/index.html.twig', [
            'authors' => $authorRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', 'app_site_admin_author_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, AuthorFactory $authorFactory): Response
    {
        $author = $authorFactory->create();
        $form = $this->createForm(AuthorType::class, $author);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($author);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Author “%s” was created.', $author->getName()));

            return $this->redirectToRoute('app_site_admin_author_index', [], Response::HTTP_FOUND);
        }

        return $this->render('@ScaffoldCore/site/admin/author/new.html.twig', [
            'author' => $author,
            'form' => $form,
        ]);
    }

    #[Route('/{author}/edit', 'app_site_admin_author_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, AbstractAuthor $author, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AuthorType::class, $author);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', sprintf('Author “%s” was saved.', $author->getName()));

            return $this->redirectToRoute('app_site_admin_author_index', [], Response::HTTP_FOUND);
        }

        return $this->render('@ScaffoldCore/site/admin/author/edit.html.twig', [
            'author' => $author,
            'form' => $form,
        ]);
    }

    #[Route('/{author}', 'app_site_admin_author_delete', methods: ['POST'])]
    public function delete(Request $request, AbstractAuthor $author, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$author->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($author);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Author “%s” was deleted.', $author->getName()));
        }

        return $this->redirectToRoute('app_site_admin_author_index', [], Response::HTTP_FOUND);
    }
}
