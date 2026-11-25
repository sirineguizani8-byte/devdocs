<?php
namespace App\DataFixtures;

use App\Entity\{Category, Comment, Tag, Tutorial, User};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $slugger = new AsciiSlugger();

        // 3 users (password for all: "password123")
        $users = [];
        foreach ([['admin@devdocs.test','Admin',['ROLE_ADMIN']],
                  ['sirine@devdocs.test','Sirine',[]],
                  ['ahmed@devdocs.test','Ahmed',[]]] as [$email,$pseudo,$roles]) {
            $u = (new User())->setEmail($email)->setPseudonyme($pseudo)->setRoles($roles);
            $u->setPassword($this->hasher->hashPassword($u, 'password123'));
            $manager->persist($u);
            $users[] = $u;
        }

        // 5 categories
        $catData = ['PHP'=>'Tutoriels sur PHP et Symfony','DevOps'=>'Docker, CI/CD, déploiement',
                    'Frontend'=>'HTML, CSS, JavaScript, Angular','Cybersécurité'=>'Sécurité web et bonnes pratiques',
                    'Bases de données'=>'SQL, Doctrine, modélisation'];
        $cats = [];
        foreach ($catData as $name => $desc) {
            $c = (new Category())->setName($name)->setDescription($desc);
            $manager->persist($c); $cats[] = $c;
        }

        // 10 tags
        $tags = [];
        foreach (['Débutant','Avancé','Performance','Sécurité','Docker','API','Git','Astuces','Bonnes pratiques','Projet'] as $t) {
            $tag = (new Tag())->setName($t);
            $manager->persist($tag); $tags[] = $tag;
        }

        // 15 tutorials
        $titles = ['Installer Symfony 7 sur Ubuntu','Comprendre Doctrine ORM','Créer un formulaire avec Symfony Form',
            'Sécuriser une application avec le SecurityBundle','Docker pour les débutants','Les bases de Git en 10 commandes',
            'Créer une API REST avec Symfony','Bootstrap 5 : la grille expliquée','Twig : héritage et blocs',
            'Écrire des Voters personnalisés','Envoyer des e-mails avec Mailer','Optimiser les requêtes SQL',
            'Introduction à la validation avec Assert','Se protéger contre XSS et CSRF','Déployer un projet Symfony'];
        $tutorials = [];
        foreach ($titles as $title) {
            $t = (new Tutorial())
                ->setTitle($title)
                ->setSlug($slugger->slug($title)->lower())
                ->setContent(implode("\n\n", $faker->paragraphs(4)))
                ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-3 months')))
                ->setAuthor($faker->randomElement($users))
                ->setCategory($faker->randomElement($cats));
            foreach ($faker->randomElements($tags, rand(2, 4)) as $tag) { $t->addTag($tag); }
            $manager->persist($t); $tutorials[] = $t;
        }

        // 30 comments
        $texts = ['Merci, tutoriel très clair !','Ça m\'a beaucoup aidé pour mon projet.','Petite question : ça marche aussi avec Symfony 6 ?',
            'Excellente explication, bravo.','J\'ai eu une erreur au début, mais j\'ai trouvé la solution.',
            'Pourriez-vous faire une suite sur ce sujet ?','Très utile pour les débutants.','Je recommande ce tuto à mes camarades.'];
        for ($i = 0; $i < 30; $i++) {
            $tuto = $faker->randomElement($tutorials);
            $manager->persist((new Comment())
                ->setContent($faker->randomElement($texts))
                ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-2 months')))
                ->setAuthor($faker->randomElement($users))
                ->setTutorial($tuto));
        }

        $manager->flush();
    }
}