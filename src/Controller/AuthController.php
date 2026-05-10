<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\RegisterUserDTO;
use App\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1/auth', name: 'api_auth_')]
class AuthController extends AbstractController
{
    public function __construct(
        private readonly AuthService         $authService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface  $validator,
    ) {}

    /**
     * POST /api/v1/auth/register
     * Register a new user account.
     */
    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        /** @var RegisterUserDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            RegisterUserDTO::class,
            'json'
        );

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $user = $this->authService->register($dto);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_CONFLICT);
        }

        return $this->json([
            'message' => 'Registration successful',
            'user'    => [
                'id'         => $user->getId(),
                'email'      => $user->getEmail(),
                'first_name' => $user->getFirstName(),
                'last_name'  => $user->getLastName(),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * POST /api/v1/auth/login
     * Handled by LexikJWTAuthenticationBundle — see security.yaml firewall.
     * This endpoint is documented here for API spec completeness.
     */
    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        // Intercepted by security firewall (lexik_jwt)
        return $this->json(['message' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * GET /api/v1/auth/me
     * Return the authenticated user's profile.
     */
    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['message' => 'Unauthenticated'], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json([
            'data' => [
                'id'           => $user->getId(),
                'email'        => $user->getEmail(),
                'first_name'   => $user->getFirstName(),
                'last_name'    => $user->getLastName(),
                'roles'        => $user->getRoles(),
                'last_login'   => $user->getLastLoginAt()?->format(\DateTimeInterface::ATOM),
                'created_at'   => $user->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
        ]);
    }
}
