<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Exercises the real login form: firewall form_login + CSRF + session.
 */
class LoginTest extends WebTestCase
{
    use DatabaseTestTrait;

    public function testLoginWithValidCredentialsRedirectsToMyTasks(): void
    {
        $client = static::createClient();
        self::ensureTestDatabase();

        // Hit a protected page first — firewall stores /tasks as the post-login target.
        $client->request('GET', '/tasks');
        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();

        $client->submitForm('Sign in', [
            '_username' => 'alice@example.com',
            '_password' => 'dev',
        ]);

        $this->assertResponseRedirects('/tasks');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'My Tasks');
    }
}
