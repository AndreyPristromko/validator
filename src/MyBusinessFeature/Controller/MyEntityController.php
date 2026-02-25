<?php

declare(strict_types=1);

namespace App\MyBusinessFeature\Controller;

use App\MyBusinessFeature\Application\Service\MyEntityService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class MyEntityController extends AbstractController
{
    public function __construct(private MyEntityService $service) {}
    
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!isset($data['name'])) {
            return new JsonResponse(['error' => 'Name is required'], 400);
        }

        $entity = $this->service->createEntity($data['name']);

        return new JsonResponse(['id' => $entity->getId(), 'name' => $entity->getName()], 201);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $entity = $this->service->getEntity($id);
        if (!$entity) {
            return new JsonResponse(['error' => 'Not found'], 404);
        }

        return new JsonResponse(['id' => $entity->getId(), 'name' => $entity->getName()]);
    }
}
