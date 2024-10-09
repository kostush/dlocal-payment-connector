<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Controller;

use Checkout\Application\DtoFactory\{
    Checkout\CheckoutCommandFactory,
    Polling\PollingCommandFactory,};
use Checkout\Application\Exception\CheckoutTransactionAlreadyExistException;
use Checkout\Application\Services\{
    Checkout\CheckoutService,
    Polling\PollingService,};
use Checkout\Infrastructure\DtoFactory\Checkout\CreateCheckoutRequestFactory;
use ConnectorCore\Application\Normalizer\Checkout\{
    CheckoutResponseStructureNormalizer,
    PollingResponseStructureNormalizer,};
use ConnectorCore\Infrastructure\DtoFactory\Checkout\PollingRequestFactory;
use ConnectorCore\Infrastructure\Services\Attributes\Logger\ProcessAwareLogger;
use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use PaymentOp\Core\Infrastructure\Services\Validator\ValidatorService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{
    Request,
    Response};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Annotation\Route;

class CheckoutController extends AbstractController
{
    #[ProcessAwareLogger(identifierPath: 'txid', processDefinition: 'CHECKOUT')]
    #[Route('/checkout', name: 'checkout_create', methods: ['POST'])]
    public function createCheckout(
        Request $request,
        CreateCheckoutRequestFactory $requestDtoFactory,
        ValidatorService $validatorService,
        CheckoutCommandFactory $commandFactory,
        CheckoutService $checkoutService,
        CheckoutResponseStructureNormalizer $checkoutNormalizer,
        HttpResponseFactory $responseFactory,
        LoggerInterface $logger,
    ): Response {
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('CHECKOUT. GENERAL', $requestContext);

        $requestDto = $requestDtoFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);

        try {
            $response = $checkoutService->create(
                $commandFactory->create(
                    [
                        'txid' => $requestDto->getTxid(),
                        'order' => $requestDto->getOrder(),
                        'customer' => $requestDto->getCustomer(),
                        'resultUrl' => $requestDto->getResultUrl(),
                        'failUrl' => $requestDto->getFailUrl(),
                        'checkStatusUrl' => $requestDto->getCheckStatusUrl(),
                        'card' => $requestDto->getCard(),
                        'paymentMethod' => $requestDto->getPaymentMethod(),
                        'shopConfig' => $requestDto->getShopConfig(),
                        'successRedirectUrl' => $requestDto->getSuccessRedirectUrl(),
                        'failRedirectUrl' => $requestDto->getFailRedirectUrl(),
                    ],
                ),
            );

            $normalizedResponse = $checkoutNormalizer->normalize($response);

            $logger->info('CHECKOUT. RESPONSE', ['content' => $normalizedResponse]);

            return $responseFactory->successfulResponse($normalizedResponse);
        } catch (CheckoutTransactionAlreadyExistException $e) {
            $logger->error($e->getMessage(), ['content' => $requestContext]);

            throw new HttpException(Response::HTTP_UNPROCESSABLE_ENTITY, $e->getMessage());
        }
    }

    #[ProcessAwareLogger(identifierPath: 'txid', processDefinition: 'POLLING')]
    #[Route('/polling', name: 'polling', methods: ['POST'])]
    public function polling(
        Request $request,
        PollingRequestFactory $requestDtoFactory,
        ValidatorService $validatorService,
        PollingService $pollingService,
        PollingCommandFactory $commandFactory,
        PollingResponseStructureNormalizer $pollingNormalizer,
        HttpResponseFactory $responseFactory,
        LoggerInterface $logger,
    ): Response {
        $requestDto = $requestDtoFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('POLLING. GENERAL', $requestContext);

        $response = $pollingService->poll(
            $commandFactory->create(
                [
                    'txid' => $requestDto->getTxid(),
                    'pid' => $requestDto->getPid(),
                    'shopConfig' => $requestDto->getShopConfig(),
                    'additionalAccessData' => $requestDto->getAdditionalAccessData(),
                    'resultUrl' => $requestDto->getResultUrl(),
                    'failUrl' => $requestDto->getFailUrl(),
                ],
            ),
        );
        $normalizedResponse = $pollingNormalizer->normalize($response);

        $logger->info('POLLING. RESPONSE', ['content' => $normalizedResponse]);

        return $responseFactory->successfulResponse($normalizedResponse);
    }
}
