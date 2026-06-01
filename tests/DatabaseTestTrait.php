<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates schema + Alice (alice@example.com / dev) once per PHPUnit run.
 */
trait DatabaseTestTrait
{
    private static bool $databaseInitialized = false;

    protected static function ensureTestDatabase(): void
    {
        if (self::$databaseInitialized) {
            return;
        }

        if (!static::$booted) {
            static::bootKernel();
        }

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $passwordHasher = $container->get(UserPasswordHasherInterface::class);
        $alice = new User();
        $alice->setEmail('alice@example.com');
        $alice->setName('Alice');
        $alice->setPassword($passwordHasher->hashPassword($alice, 'dev'));
        $entityManager->persist($alice);
        $entityManager->flush();

        self::$databaseInitialized = true;
    }
}
