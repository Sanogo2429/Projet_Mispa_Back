<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserPasswordHasher implements ProcessorInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * @param User $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // Vérifie si l'objet a un mot de passe en clair à hacher
        if (method_exists($data, 'getPlainPassword') && $data->getPlainPassword()) {
            $hashedPassword = $this->passwordHasher->hashPassword(
                $data,
                $data->getPlainPassword()
            );
            
            $data->setPassword($hashedPassword);
            
            // Efface le mot de passe en clair par sécurité
            $data->eraseCredentials();
        }

        // Sauvegarde l'utilisateur en base de données
        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}