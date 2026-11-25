<?php

namespace App\Controller;

use App\Repository\TutorialRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(TutorialRepository $repo): Response
    {
        return $this->render('home/index.html.twig', [
            'tutorials' => $repo->findBy([], ['createdAt' => 'DESC'], 6),
        ]);
    }
}
