<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testLoginPageRendersSuccessfully(): void
    {
        $this->client->request('GET', '/login');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('form[action="/login"]');
        $this->assertSelectorExists('input[name="_username"]');
        $this->assertSelectorExists('input[name="_password"]');
    }

    public function testLoginWithValidCredentialsRedirectsToHome(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Iniciar sesión', [
            '_username' => 'ana.martinez@referio.demo',
            '_password' => 'password123',
        ]);

        $this->assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
    }

    public function testLoginWithInvalidCredentialsStaysOnLoginPage(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Iniciar sesión', [
            '_username' => 'ana.martinez@referio.demo',
            '_password' => 'wrongpassword',
        ]);

        // The failure handler redirects back to the login page with an error
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('.alert-danger');
    }

public function testLogoutRedirectsToLoginPage(): void
    {
        // First login
        $this->client->request('GET', '/login');
        $this->client->submitForm('Iniciar sesión', [
            '_username' => 'ana.martinez@referio.demo',
            '_password' => 'password123',
        ]);
        $this->client->followRedirect();

        // Then logout
        $this->client->request('GET', '/logout');

        // The logout should redirect to login page
        $this->assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('form[action="/login"]');
    }

    public function testUnauthenticatedAccessToHomeRedirectsToLogin(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('form[action="/login"]');
    }

    public function testUnauthenticatedAccessToDashboardRedirectsToLogin(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
    }

    public function testUnauthenticatedAccessToCouponsRedirectsToLogin(): void
    {
        $this->client->request('GET', '/coupons/new/1');

        $this->assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
    }
}