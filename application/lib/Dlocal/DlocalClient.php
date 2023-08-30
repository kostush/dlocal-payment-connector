<?php

namespace Lib\Dlocal;

use DateTime;
use Lib\{ConstantBag, ErrorCodes};
use GuzzleHttp\{Client, Exception\RequestException, RequestOptions};
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Class DlocalClient
 * @package Dlocal
 */
class DlocalClient
{
    private const PM_MAP = [
        'dlocal_cards_local_visa_argentina' => 'CARD',
        'dlocal_cards_local_visa_debit_argentina' => 'CARD',
        'dlocal_cards_local_mastercard_argentina' => 'CARD',
        'dlocal_cards_local_mastercard_debit_argentina' => 'CARD',
        'dlocal_cards_local_diners_club_argentina' => 'CARD',
        'dlocal_cards_local_nativa_argentina' => 'CARD',
        'dlocal_cards_local_cabal_argentina' => 'CARD',
        'dlocal_cards_local_naranja_argentina' => 'CARD',
        'dlocal_cards_local_maestro_argentina' => 'CARD',
        'dlocal_cash_pago_facil_argentina' => 'PF',
        'dlocal_cash_rapi_pago_argentina' => 'RP',
        'dlocal_internet_banking_santander_rio_argentina' => 'SI',
        'dlocal_bank_transfer_cencosud_argentina' => 'CS',
        'dlocal_bank_transfer_itau_brazil' => 'I',
        'dlocal_internet_banking_banco_do_brasil_brazil' => 'BB',
        'dlocal_cards_local_visa_brazil' => 'CARD',
        'dlocal_cards_local_mastercard_brazil' => 'CARD',
        'dlocal_cards_local_american_express_brazil' => 'CARD',
        'dlocal_cards_local_elo_brazil' => 'CARD',
        'dlocal_cards_local_hipercard_brazil' => 'CARD',
        'dlocal_cards_local_discover_brazil' => 'CARD',
        'dlocal_internet_banking_bradesco_brazil' => 'B',
        'dlocal_bank_transfer_caixa_brazil' => 'CA',
        'dlocal_internet_banking_santander_brazil' => 'SB',
        'dlocal_cash_boleto_brazil' => 'BL',
        'dlocal_bank_transfer_jcb_brazil' => 'JC',
        'dlocal_cards_local_visa_chile' => 'CARD',
        'dlocal_cards_local_mastercard_chile' => 'CARD',
        'dlocal_cards_local_american_express_chile' => 'CARD',
        'dlocal_cards_local_diners_club_chile' => 'CARD',
        'dlocal_cards_local_magna_chile' => 'CARD',
        'dlocal_bank_transfer_webpay_chile' => 'WP',
        'dlocal_cash_servipag_chile' => 'SP',
        'dlocal_bank_transfer_epaylinks_china' => 'EE',
        'dlocal_cards_local_visa_colombia' => 'CARD',
        'dlocal_cards_local_visa_debit_colombia' => 'CARD',
        'dlocal_cards_local_mastercard_colombia' => 'CARD',
        'dlocal_cards_local_mastercard_debit_colombia' => 'CARD',
        'dlocal_cards_local_american_express_colombia' => 'CARD',
        'dlocal_cards_local_diners_club_colombia' => 'CARD',
        'dlocal_prepayment_efecty_colombia' => 'EY',
        'dlocal_bank_transfer_davivienda_colombia' => 'DA',
        'dlocal_bank_transfer_bancolombia_colombia' => 'BN',
        'dlocal_bank_transfer_pse_colombia' => 'PC',
        'dlocal_cash_baloto_colombia' => 'BU',
        'dlocal_cards_local_india' => 'CARD',
        'dlocal_bank_transfer_upi_india' => 'UI',
        'dlocal_bank_transfer_net_banking_india_india' => 'NB',
        'dlocal_bank_transfer_rupay_india' => 'RU',
        'dlocal_cards_local_rupay_india' => 'CARD',
        'dlocal_cards_local_mastercard_indonesia' => 'CARD',
        'dlocal_cards_local_american_express_indonesia' => 'CARD',
        'dlocal_bank_transfer_jcb_indonesia' => 'JC',
        'dlocal_bank_transfer_virtual_accounts_indonesia' => 'VS',
        'dlocal_bank_transfer_xendit_wallet_indonesia' => 'XW',
        'dlocal_bank_transfer_retail_outlets_indonesia' => 'RO',
        'dlocal_cash_oxxo_mexico' => 'OX',
        'dlocal_cards_local_carnet_credito_mexico' => 'CARD',
        'dlocal_cards_local_carnet_debito_mexico' => 'CARD',
        'dlocal_prepayment_bancomer_mexico' => 'BV',
        'dlocal_bank_transfer_santander_mexico' => 'SM',
        'dlocal_cash_spei_mexico' => 'SE',
        'dlocal_cards_local_morocco' => 'CARD',
        'dlocal_bank_transfer_amanpay_morocco' => 'AM',
        'dlocal_cards_local_peru' => 'CARD',
        'dlocal_bank_transfer_interbank_peru' => 'IB',
        'dlocal_bank_transfer_bbva_peru' => 'BP',
        'dlocal_cash_pagoefectivo_peru' => 'EF',
        'dlocal_cards_local_turkey' => 'CARD',
        'dlocal_cards_local_oca_uruguay' => 'CARD',
        'dlocal_cards_local_lider_uruguay' => 'CARD',
        'dlocal_cash_red_pagos_uruguay' => 'RE',
        'dlocal_cash_abitab_uruguay' => 'AI',
        'dlocal_bank_transfer_bbva_argentina' => 'BP',
        'dlocal_bank_transfer_scotiabank_chile' => 'WP',
        'dlocal_bank_transfer_wechat_china' => 'WC',
        'dlocal_bank_transfer_alipay_china' => 'AP',
        'dlocal_cash_davivienda_colombia' => 'DA',
        'dlocal_cash_almacenes_exito_colombia' => 'EX',
        'dlocal_bank_transfer_banco_de_occidente_colombia' => 'OC',
        'dlocal_bank_transfer_carulla_colombia' => 'CR',
        'dlocal_bank_transfer_empresa_de_energia_de_quindio_colombia' => 'EQ',
        'dlocal_cash_surtimax_colombia' => 'SX',
        'dlocal_cash_spei_colombia' => 'SE',
        'dlocal_cash_pagoefectivo_ecuador' => 'EF',
        'dlocal_bank_transfer_paytm_wallet_india' => 'PW',
        'dlocal_bank_transfer_banorte_mexico' => 'BQ',
        'dlocal_bank_transfer_bancolombia_morocco' => 'BN',
        'dlocal_bank_transfer_banco_do_brasil_peru' => 'BB',
        'dlocal_cash_spei_peru' => 'SE',
        'dlocal_bank_transfer_scotiabank_peru' => 'ST',
        'dlocal_ewallet_fawry_egypt' => 'FW',
        'dlocal_cards_local_visa_turkey' => 'CARD',
        'dlocal_cards_local_visa_debit_turkey' => 'CARD',
        'dlocal_cards_local_mastercard_turkey' => 'CARD',
        'dlocal_cards_local_mastercard_debit_turkey' => 'CARD',
        'dlocal_cards_local_american_express_turkey' => 'CARD',
        'dlocal_cards_local_troy_turkey' => 'CARD',
        'dlocal_cards_local_american_express_argentina' => 'CARD',
        'dlocal_cards_local_cencosud_argentina' => 'CARD',
        'dlocal_cards_local_argencard_argentina' => 'CARD',
        'dlocal_cards_local_cmr_argentina' => 'CARD',
        'dlocal_cards_local_cordial_argentina' => 'CARD',
        'dlocal_cards_local_cordobesa_argentina' => 'CARD',
        'dlocal_cards_local_aura_brazil' => 'CARD',
        'dlocal_cards_local_visa_debit_chile' => 'WP',
        'dlocal_cards_local_presto_chile' => 'CARD',
        'dlocal_cards_local_cmr_chile' => 'CARD',
        'dlocal_cards_local_american_express_india' => 'CARD',
        'dlocal_cards_local_diners_club_india' => 'CARD',
        'dlocal_cards_local_visa_mexico' => 'CARD',
        'dlocal_cards_local_visa_debit_mexico' => 'CARD',
        'dlocal_cards_local_mastercard_mexico' => 'CARD',
        'dlocal_cards_local_mastercard_debit_mexico' => 'CARD',
        'dlocal_cards_local_american_express_mexico' => 'CARD',
        'dlocal_cards_local_visa_nigeria' => 'CARD',
        'dlocal_cards_local_visa_debit_nigeria' => 'CARD',
        'dlocal_cards_local_mastercard_nigeria' => 'CARD',
        'dlocal_cards_local_mastercard_debit_nigeria' => 'CARD',
        'dlocal_bank_transfer_bank_transfer_nigeria' => 'IO',
        'dlocal_cash_pago_express_paraguay' => 'PE',
        'dlocal_cards_local_visa_peru' => 'CARD',
        'dlocal_cards_local_visa_debit_peru' => 'CARD',
        'dlocal_cards_local_mastercard_peru' => 'CARD',
        'dlocal_cards_local_mastercard_debit_peru' => 'CARD',
        'dlocal_cards_local_american_express_peru' => 'CARD',
        'dlocal_cards_local_diners_club_peru' => 'CARD',
        'dlocal_bank_transfer_bcp_peru' => 'BC',
        'dlocal_cards_local_visa_south_africa' => 'CARD',
        'dlocal_cards_local_visa_debit_south_africa' => 'CARD',
        'dlocal_cards_local_mastercard_south_africa' => 'CARD',
        'dlocal_cards_local_mastercard_debit_south_africa' => 'CARD',
        'dlocal_bank_transfer_bank_transfer_south_africa' => 'IO',
        'dlocal_cards_local_visa_uruguay' => 'CARD',
        'dlocal_cards_local_mastercard_uruguay' => 'CARD',
        'dlocal_cards_local_american_express_uruguay' => 'CARD',
        'dlocal_cards_local_diners_club_uruguay' => 'CARD',
        'dlocal_cards_local_american_express_south_africa' => 'CARD',
        'dlocal_cards_local_tarjeta_shopping_argentina' => 'TS',
        'dlocal_cards_local_cabal_debito_argentina' => 'LD',
        'dlocal_cash_pix_via_qr_code_brazil' => 'PQ',
        'dlocal_bank_transfer_pix_brazil' => 'PQ',
        'dlocal_cards_local_visa_cameroon' => 'VI',
        'dlocal_cards_local_visa_debit_cameroon' => 'VD',
        'dlocal_cards_local_mastercard_cameroon' => 'MC',
        'dlocal_cards_local_mastercard_debit_cameroon' => 'MD',
        'dlocal_cards_local_visa_ghana' => 'VI',
        'dlocal_cards_local_visa_debit_ghana' => 'VD',
        'dlocal_cards_local_mastercard_ghana' => 'MC',
        'dlocal_cards_local_mastercard_debit_ghana' => 'MD',
        'dlocal_cards_local_visa_india' => 'VI',
        'dlocal_cards_local_visa_debit_india' => 'VD',
        'dlocal_cards_local_mastercard_india' => 'MC',
        'dlocal_cards_local_mastercard_debit_india' => 'MD',
        'dlocal_cards_local_visa_kenya' => 'VI',
        'dlocal_cards_local_visa_debit_kenya' => 'VD',
        'dlocal_cards_local_mastercard_kenya' => 'MC',
        'dlocal_cards_local_mastercard_debit_kenya' => 'MD',
        'dlocal_bank_transfer_mobile_money_kenya' => 'MW',
        'dlocal_cards_local_visa_senegal' => 'VI',
        'dlocal_cards_local_visa_debit_senegal' => 'VD',
        'dlocal_cards_local_mastercard_senegal' => 'MC',
        'dlocal_cards_local_mastercard_debit_senegal' => 'MD',
        'dlocal_cards_local_visa_debit_uruguay' => 'VD',
        'dlocal_cards_local_mastercard_debit_uruguay' => 'MD',
        'dlocal_bank_transfer_mobile_money_cameroon' => 'MW',
        'dlocal_bank_transfer_mobile_money_ghana' => 'MW',
        'dlocal_bank_transfer_mobile_money_senegal' => 'MW',
        'dlocal_bank_transfer_banco_nacional_de_bolivia_bolivia' => 'IO',
        'dlocal_cards_local_visa_indonesia' => 'VI',
    ];

    /**
     * @var \GuzzleHttp\ClientInterface
     */
    private $client;

    /**
     * @var string
     */
    private $apiLogin;

    /**
     * @var string
     */
    private $apiTransKey;

    /**
     * @var string
     */
    private $apiSecretKey;

    /**
     * @var array
     */
    private $lastRequest;

    /**
     * @param string $uri
     * @param string $apiLogin
     * @param string $apiTransKey
     * @param string $apiSecretKey
     */
    public function __construct(
        string $uri,
        string $apiLogin,
        string $apiTransKey,
        string $apiSecretKey
    ) {
        $this->client = new Client(['base_uri' => $uri]);
        $this->apiLogin = $apiLogin;
        $this->apiTransKey = $apiTransKey;
        $this->apiSecretKey = $apiSecretKey;
    }

    /**
     * @return array
     */
    public function getLastRequest(): array
    {
        return $this->lastRequest ?? [];
    }

    /**
     * @param array $lastRequest
     */
    public function setLastRequest(array $lastRequest): void
    {
        $this->lastRequest = $lastRequest;
    }

    /**
     * @param string $txid
     * @param array $order
     * @param array $customer
     * @param array $card
     * @param array $paymentMethod
     * @param string $resultUrl
     *
     * @return array
     *
     * @throws DlocalClientException
     */
    public function createInvoice(
        string $txid,
        array $order,
        array $customer,
        array $card,
        array $paymentMethod,
        string $resultUrl
    ): array {
        $paymentMethodName = str_replace(['_top_up', '_paydo_wallet', '_new_log_checkout', ' '], ['', '', ''],
            $paymentMethod['name']);
        $requestData = [
            'amount' => $order['amount'],
            'currency' => $order['currency'],
            'country' => $paymentMethod['countries'][0],
            'order_id' => $txid,
            'notification_url' => getenv('NOTIFICATION_URL'),
            'callback_url' => $resultUrl,
            'payer' => [
                'name' => $customer['name'] ?? '',
                'email' => $customer['email'] ?? '',
                'document' => $customer['document'] ?? '',
                'phone' => $customer['phone'] ?? '',
            ],
            'description' => 'Order #' . $order['id'],
            'payment_method_flow' => $card ? 'DIRECT' : 'REDIRECT',
            'payment_method_id' => $paymentMethod['config']['payment_method_id'] ?? static::PM_MAP[$paymentMethodName] ?? '',
        ];

        if (
            !empty($customer['address_city'])
            && !empty($customer['address_street'])
            && !empty($customer['address_number'])
        ) {
            $requestData['payer']['address'] = [
                'city' => $customer['address_city'],
                'street' => $customer['address_street'],
                'number' => $customer['address_number'],
            ];
        }

        if ($card) {
            $expirationDate = explode('/', $card['expirationDate']);
            $requestData['card'] = [
                'holder_name' => $card['holderName'],
                'number' => $card['pan'],
                'cvv' => $card['cvv'],
                'expiration_month' => (int) $expirationDate[0],
                'expiration_year' => 2000 + (int) $expirationDate[1],
            ];
        }

        writeLog('createInvoice request', $requestData);
        $response = $this->sendRequest($card ? 'secure_payments' : 'payments', $requestData);
        writeLog('createInvoice response', $response);

        return $response;
    }

    /**
     * @param string $invoiceId
     *
     * @return array
     *
     * @throws DlocalClientException
     */
    public function getInvoiceStatus(string $invoiceId): array
    {
        $response = $this->sendRequest('payments/' . $invoiceId);
        writeLog('getInvoiceStatus response', $response);

        return $response;
    }

    /**
     * @param string $dateTime
     * @param $data
     *
     * @return string
     */
    public function getSignature(string $dateTime, $data): string
    {
        if (empty($data)) {
            $data = '';
        } elseif (is_array($data)) {
            $data = json_encode($data);
        }

        return hash_hmac(
            'sha256',
            $this->apiLogin . $dateTime . $data,
            $this->apiSecretKey
        );
    }

    /**
     * @param string $path
     * @param array $data
     *
     * @return array
     *
     * @throws DlocalClientException
     */
    public function sendRequest(string $path, array $data = []): array
    {
        $logContext = ['payment_request' => $data];

        $this->lastRequest = $data;

        $dateTime = new DateTime();
        $dateTime = $dateTime->format('c');
        $signature = $this->getSignature($dateTime, $data);

        $headers = [
            'X-Date' => $dateTime,
            'X-Login' => $this->apiLogin,
            'X-Trans-Key' => $this->apiTransKey,
            'X-Version' => '2.1',
            'User-Agent' => 'PayOp',
            'Authorization' => 'V2-HMAC-SHA256, Signature: ' . $signature,
        ];
        try {
            $response = $data
                ? $this->client->post($path, [
                    RequestOptions::HEADERS => $headers,
                    RequestOptions::JSON => $data,
                ])
                : $this->client->get($path, [
                    RequestOptions::HEADERS => $headers,
                ]);
        } catch (RequestException $e) {
            throw $this->handleRequestException($e, $logContext);
        } catch (Throwable $e) {
            $logContext['trace'] = $e->getTrace();
            throw new DlocalClientException(
                'Internal error. Please contact support.',
                ErrorCodes::CONNECTOR_INTERNAL_ERROR,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $logContext,
                $e
            );
        }

        $contents = $response->getBody()->getContents();
        $response = [];
        if ($contents) {
            $response = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        }

        return $response ?? [];
    }

    /**
     * @param string $invoiceId
     * @param float $amount
     * @param string $currency
     * @param string $refundId
     * @param string|null $type
     *
     * @return array
     *
     * @throws DlocalClientException
     */
    public function createRefund(
        string $invoiceId,
        float $amount,
        string $currency,
        string $refundId,
        ?string $type
    ): array {
        $logContext = ['invoiceId' => $invoiceId, 'amount' => $amount, 'currency' => $currency];
        $invoice = $this->getInvoiceStatus($invoiceId);
        $logContext['invoice'] = $invoice;

        $requestData = [
            'payment_id' => $invoiceId,
            'description' => 'Refund #' . $refundId,
            'notification_url' => getenv('NOTIFICATION_REFUND_URL'),
        ];

        if (empty($type) || $type !== 'full') {
            $this->validateRefundInvoice($invoice, $amount, $currency, $logContext);
            $requestData['amount'] = $amount;
            $requestData['currency'] = $currency;
        }

        writeLog('createRefund request', $requestData);
        $response = $this->sendRequest('refunds', $requestData);
        writeLog('createRefund response', $response);

        return $response;
    }

    /**
     * @param array $invoice
     * @param int $amount
     * @param string $currency
     * @param array $logContext
     *
     * @return void
     *
     * @throws DlocalClientException
     */
    private function validateRefundInvoice(array $invoice, int $amount, string $currency, array $logContext): void
    {
        if ($invoice['status'] !== ConstantBag::DLOCAL_STATUS_PAID) {
            throw new DlocalClientException(
                'Unable create refund for unpaid invoice',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext
            );
        }

        if ($invoice['amount'] < $amount) {
            throw new DlocalClientException(
                'Unable create refund for amount bigger than invoice amount',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext
            );
        }

        if ($invoice['currency'] !== $currency) {
            throw new DlocalClientException(
                'Unable create refund for currency different from invoice currency',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext
            );
        }
    }

    /**
     * @param \GuzzleHttp\Exception\RequestException $requestException
     * @param array $logContext
     *
     * @return DlocalClientException
     */
    private function handleRequestException(
        RequestException $requestException,
        array $logContext
    ): DlocalClientException {
        $response = $requestException->getResponse();
        $message = 'Unable to create or process payment';
        $code = ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST;
        if ($response) {
            $contents = $response->getBody()->getContents();
            $logContext['response'] = $contents;
            $contents = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            if (!empty($contents['code'])) {
                $code = $contents['code'];
            }
            if (!empty($contents['message'])) {
                $message = $contents['message'];
            }
        }

        return new DlocalClientException(
            $message,
            $code,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            $logContext,
            $requestException
        );
    }
}
