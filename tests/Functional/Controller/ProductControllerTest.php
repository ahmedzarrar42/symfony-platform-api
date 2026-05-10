<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class ProductControllerTest extends WebTestCase
{
    /**
     * GET /api/v1/products — public endpoint, returns paginated list.
     */
    public function test_list_products_returns_200(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/products');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertResponseFormatSame('json');

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('pagination', $data);
    }

    public function test_list_products_supports_pagination(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/products?page=1&limit=5');

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(1, $data['pagination']['page']);
        $this->assertSame(5, $data['pagination']['limit']);
    }

    public function test_show_nonexistent_product_returns_404(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/products/00000000-0000-0000-0000-000000000000');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function test_create_product_requires_authentication(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['name' => 'Test', 'price' => '9.99']));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function test_create_product_as_admin(): void
    {
        $client = static::createClient();

        // Authenticate as admin (JWT token)
        $token = $this->getAdminJwtToken($client);

        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE'  => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'name'  => 'Integration Test Product',
            'price' => '49.99',
            'stock' => 20,
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Integration Test Product', $data['data']['name']);
        $this->assertSame('49.99', $data['data']['price']);
    }

    public function test_create_product_validates_required_fields(): void
    {
        $client = static::createClient();
        $token  = $this->getAdminJwtToken($client);

        $client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE'       => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('errors', $data);
    }

    public function test_delete_product_requires_admin_role(): void
    {
        $client = static::createClient();
        $token  = $this->getUserJwtToken($client);

        $client->request('DELETE', '/api/v1/products/some-id', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function getAdminJwtToken(object $client): string
    {
        $client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'    => 'admin@example.com',
            'password' => 'AdminPass123!',
        ]));

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['token'] ?? '';
    }

    private function getUserJwtToken(object $client): string
    {
        $client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email'    => 'user@example.com',
            'password' => 'UserPass123!',
        ]));

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['token'] ?? '';
    }
}
