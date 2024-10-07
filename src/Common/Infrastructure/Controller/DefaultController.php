<?php

declare(strict_types=1);

namespace Common\Infrastructure\Controller;

use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DefaultController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET', 'POST'])]
    public function home(HttpResponseFactory $responseFactory): Response
    {
        return $responseFactory->successfulResponse([]);
    }
}
