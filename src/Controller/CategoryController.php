<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\Tag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CategoryController extends AbstractController
{
    #[Route('/category/{id}', name: 'app_category_show', requirements: ['id' => '\d+'])]
    public function showCategory(Category $category): Response
    {
        return $this->render('tutorial/list.html.twig', [
            'title' => 'Catégorie : ' . $category->getName(),
            'description' => $category->getDescription(),
            'tutorials' => $category->getTutorials(),
        ]);
    }

    #[Route('/tag/{id}', name: 'app_tag_show', requirements: ['id' => '\d+'])]
    public function showTag(Tag $tag): Response
    {
        return $this->render('tutorial/list.html.twig', [
            'title' => 'Mot-clé : ' . $tag->getName(),
            'description' => null,
            'tutorials' => $tag->getTutorials(),
        ]);
    }
}
