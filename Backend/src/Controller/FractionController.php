<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\FractionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FractionController extends AbstractController
{
    public function __construct(
        private readonly FractionService $fractionService
    ) {}

    #[Route('/fraction', name: 'Fraction with seats')]
    public function index(): JsonResponse
    {
        return $this->json($this->fractionService->getFractionsWithSeats());
    }

    #[Route('/fraction/earlier', name: 'Earlier fractions', methods: ['GET'], priority: 1)]
    public function earlier(): JsonResponse
    {
        return $this->json($this->fractionService->getEarlierFractions());
    }

    #[Route('/fraction/{id}', name: 'Fraction', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $fraction = $this->fractionService->getFraction($id);

        if ($fraction === null) {
            return $this->json(['error' => 'Party not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($fraction);
    }
}
