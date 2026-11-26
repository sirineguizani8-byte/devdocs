<?php
namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Tutorial;
use App\Form\CommentType;
use App\Form\TutorialType;
use App\Repository\TutorialRepository;
use App\Security\Voter\TutorialVoter;
use App\Service\NotificationMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class TutorialController extends AbstractController
{
    // IMPORTANT: "new" must stay ABOVE "show", otherwise "new" is read as a slug
    #[Route('/tutorial/new', name: 'app_tutorial_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        TutorialRepository $repository,
        NotificationMailer $notifier
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $tutorial = new Tutorial();
        $form = $this->createForm(TutorialType::class, $tutorial);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $tutorial->setAuthor($this->getUser());
            $tutorial->setCreatedAt(new \DateTimeImmutable());

            $base = (string) $slugger->slug($tutorial->getTitle())->lower();
            $slug = $base;
            $i = 2;
            while ($repository->findOneBy(['slug' => $slug])) {
                $slug = $base . '-' . $i++;
            }
            $tutorial->setSlug($slug);

            $em->persist($tutorial);
            $em->flush();

            $notifier->sendNewTutorialNotification($tutorial);

            $this->addFlash('success', 'Votre tutoriel a été publié.');
            return $this->redirectToRoute('app_tutorial_show', ['slug' => $tutorial->getSlug()]);
        }

        return $this->render('tutorial/form.html.twig', [
            'form' => $form,
            'page_title' => 'Rédiger un tutoriel',
            'button_label' => 'Publier',
        ]);
    }

    #[Route('/tutorial/{id}/edit', name: 'app_tutorial_edit', requirements: ['id' => '\d+'])]
    public function edit(Tutorial $tutorial, Request $request, EntityManagerInterface $em): Response
    {
        // Voter: only the author gets through (otherwise 403)
        $this->denyAccessUnlessGranted(TutorialVoter::EDIT, $tutorial);

        $form = $this->createForm(TutorialType::class, $tutorial);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Tutoriel modifié.');
            return $this->redirectToRoute('app_tutorial_show', ['slug' => $tutorial->getSlug()]);
        }

        return $this->render('tutorial/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier le tutoriel',
            'button_label' => 'Enregistrer',
        ]);
    }

    #[Route('/tutorial/{id}/delete', name: 'app_tutorial_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Tutorial $tutorial, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(TutorialVoter::DELETE, $tutorial);

        if ($this->isCsrfTokenValid('delete' . $tutorial->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($tutorial);
            $em->flush();
            $this->addFlash('success', 'Tutoriel supprimé.');
        }

        return $this->redirectToRoute('app_home');
    }

    #[Route('/tutorial/{slug}', name: 'app_tutorial_show')]
    public function show(Tutorial $tutorial, Request $request, EntityManagerInterface $em): Response
    {
        $commentForm = null;

        if ($this->getUser()) {
            $comment = new Comment();
            $form = $this->createForm(CommentType::class, $comment);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $comment->setAuthor($this->getUser());
                $comment->setTutorial($tutorial);
                $comment->setCreatedAt(new \DateTimeImmutable());
                $em->persist($comment);
                $em->flush();

                $this->addFlash('success', 'Commentaire ajouté.');
                return $this->redirectToRoute('app_tutorial_show', ['slug' => $tutorial->getSlug()]);
            }
            $commentForm = $form;
        }

        return $this->render('tutorial/show.html.twig', [
            'tutorial' => $tutorial,
            'commentForm' => $commentForm,
        ]);
    }
}
