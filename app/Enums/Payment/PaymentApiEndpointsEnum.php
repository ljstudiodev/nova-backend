<?php

namespace App\Enums\Payment;

enum PaymentApiEndpointsEnum: string
{
    case ACCESS_TOKEN_ENDPOINT = '/authentication/oauth2/access_token';
    case PAYMENTS_CREATE_AUTHORIZE_ENDPOINT = '/dpm/payments-gwproxy/v2/payments';
    case PAYMENT_GET_TRANSACTION = '/dpm/hub-payment-info/v1/payments/info/';
    case PAYMENT_CANCEL = '/dpm/payments-gwproxy/v2/payments/cancel';
    case PAYMENT_CAPTURE = '/dpm/payments-gwproxy/v2/payments/capture';
    case PAYMENT_INVOICE = '/dpm/payments-gwproxy/v2/payments/boleto';
    case PAYMENT_PIX = '/dpm/payments-gwproxy/v2/payments/qrcode/pix';
    case PAYMENT_INIT_3DS = '/dpm/security-gwproxy/v2/enrolments-initial';
    case PAYMENTS_CONTINUE_3DS = '/dpm/security-gwproxy/v2/enrolments-continue';
    case PAYMENTS_VALIDATE_3DS = '/dpm/security-gwproxy/v2/validations';
    case CARD_TOKEN = '/dpm/cofre-gw-proxy/v1/tokens/card';
    case PAYMENTS_WEBHOOK_SUBSCRIPTIONS = '/dpm/webhooks/v1/subscriptions';
    case PAYMENTS_WEBHOOK_SUBSCRIPTION = '/dpm/webhooks/v1/subscriptions/{event_name}';
    case PAYMENTS_WEBHOOK_RESEND_NOTIFICATION = '/dpm/webhooks/v1/subscriptions/{event_name}/events/{event_id}';
    case PAYMENTS_WEBHOOK_ALL_SUBSCRIPTIONS = '/dpm/webhooks/v1/subscriptions/{event_name}/events';
    case PAYMENTS_WEBHOOK_SUBSCRIBED_EVENTS_LIST = '/dpm/webhooks/v1/subscriptions-events';
}
