<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class AuthControllerTest extends WebTestCase
{
    public function test_register_creates_new_user(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'      => 'newuser_' . uniqid() . '@example.com',
            'password'   => 'SecurePass123!',
            'firstName'  => 'John',
            'lastName'   => 'Doe',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Registration successful', $data['message']);
        $this->assertArrayHasKey('user', $data);
        $this->assertArrayHasKey('id', $data['user']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $client = static::createClient();
        $email  = 'duplicate_' . uniqid() . '@example.com';

        // First registration
        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'     => $email,
            'password'  => 'Pass123!',
            'firstName' => 'Jane',
            'lastName'  => 'Doe',
        ]));
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        // Second registration with same email
        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'     => $email,
            'password'  => 'AnotherPass123!',
            'firstName' => 'Jane',
            'lastName'  => 'Smith',
        ]));
        $this->assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    public function test_register_validates_email_format(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'     => 'not-an-email',
            'password'  => 'Pass123!',
            'firstName' => 'Test',
            'lastName'  => 'User',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('email', $data['errors']);
    }

    public function test_register_validates_password_length(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'     => 'test@example.com',
            'password'  => '123',    // Too short
            'firstName' => 'Test',
            'lastName'  => 'User',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('password', $data['errors']);
    }

    public function test_login_returns_jwt_token(): void
    {
        $client = static::createClient();

        // Register first
        $email    = 'login_test_' . uniqid() . '@example.com';
        $password = 'LoginPass123!';

        $client->request('POST', '/api/v1/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'     => $email,
            'password'  => $password,
            'firstName' => 'Login',
            'lastName'  => 'Test',
        ]));

        // Now login
        $client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['email' => $email, 'password' => $password]));

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $data);
        $this->assertNotEmpty($data['token']);
    }

    public function test_me_requires_authentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/auth/me');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }
}
