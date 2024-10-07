<?php

declare(strict_types=1);

namespace Common\Infrastructure\Controller\V1;

use Health\Application\Normalizer\CheckResultListNormalizer;
use Health\Application\Service\HealthCheckService;
use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HealthController extends AbstractController
{
    #[Route('/v1/common/health', methods: ['GET'])]
    public function actionHealthCheck(
        HealthCheckService $healthCheckService,
        CheckResultListNormalizer $normalizer,
        HttpResponseFactory $responseFactory,
    ): Response {
        $result = $healthCheckService->check();

        return $responseFactory->successfulResponse($normalizer->normalize($result));
    }
}
