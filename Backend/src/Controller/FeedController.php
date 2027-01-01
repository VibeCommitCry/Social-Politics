<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\FeedService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class FeedController extends AbstractController
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const MAX_PAGE = 1_000_000;

    public function __construct(
        private readonly FeedService $feedService,
    ) {}

    #[Route('/feed', name: 'Feed', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->json($this->feedService->getPage(
            $this->number($request, 'page', 1, self::MAX_PAGE),
            $this->number($request, 'perPage', self::DEFAULT_PER_PAGE, self::MAX_PER_PAGE),
        ));
    }

    /**
     * A query parameter kept between 1 and $max; anything that is not a whole number gives the default.
     */
    private function number(Request $request, string $name, int $default, int $max): int
    {
        $value = (string) $request->query->get($name, '');

        return ctype_digit($value) ? max(1, min((int) $value, $max)) : $default;
    }
}
