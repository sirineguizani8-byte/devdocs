<?php
namespace App\Security\Voter;

use App\Entity\Tutorial;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class TutorialVoter extends Voter
{
    public const EDIT = 'TUTORIAL_EDIT';
    public const DELETE = 'TUTORIAL_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE], true)
            && $subject instanceof Tutorial;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // anonymous visitors are always refused
        if (!$user instanceof User) {
            return false;
        }

        /** @var Tutorial $subject */
        // only the author may edit or delete
        return $subject->getAuthor() === $user;
    }
}
