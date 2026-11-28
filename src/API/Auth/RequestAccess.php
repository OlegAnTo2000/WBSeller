<?php

declare(strict_types=1);

namespace Dakword\WBSeller\API\Auth;

use Dakword\WBSeller\API\Endpoint\Finances;

final class RequestAccess
{
    /** Операции изменения рекламы, которые WB обслуживает через GET. */
    private const WRITE_GET_PATHS = [
        '/adv/v0/delete',
        '/adv/v0/pause',
        '/adv/v0/start',
        '/adv/v0/stop',
        '/adv/v1/auto/updatenm',
    ];

    /** Методы чтения WB, принимающие параметры в теле POST. */
    private const READ_POST_PATHS = [
        'adv' => [
            '/adv/v0/normquery/get-bids',
            '/adv/v0/normquery/get-minus',
            '/adv/v0/normquery/list',
            '/adv/v0/normquery/stats',
            '/adv/v1/normquery/stats',
            '/adv/v1/adverts',
            '/adv/v1/promotion/adverts',
            '/adv/v1/stats',
            '/adv/v2/fullstats',
            '/adv/v2/supplier/nms',
            '/api/advert/v1/bids/min',
            '/api/advert/v2/budget',
        ],
        'analytics' => [
            '/api/analytics/v1/item-rating',
            '/api/analytics/v1/stocks-report/wb-warehouses',
            '/api/analytics/v2/item-rating',
            '/api/analytics/v3/sales-funnel/grouped/history',
            '/api/analytics/v3/sales-funnel/products',
            '/api/analytics/v3/sales-funnel/products/history',
            '/api/v1/analytics/excise-report',
            '/api/v2/nm-report/detail',
            '/api/v2/nm-report/detail/history',
            '/api/v2/nm-report/downloads',
            '/api/v2/nm-report/downloads/retry',
            '/api/v2/nm-report/grouped',
            '/api/v2/nm-report/grouped/history',
            '/api/v2/search-report/product/orders',
            '/api/v2/search-report/product/search-texts',
            '/api/v2/search-report/report',
            '/api/v2/search-report/table/details',
            '/api/v2/search-report/table/groups',
            '/api/v2/stocks-report/offices',
            '/api/v2/stocks-report/products/groups',
            '/api/v2/stocks-report/products/products',
            '/api/v2/stocks-report/products/sizes',
        ],
        'content' => ['/content/v2/get/cards/list', '/content/v2/get/cards/trash'],
        'finances' => [Finances::SALES_REPORT_DETAILS_PATH],
        'marketplace' => [
            '/api/v3/dbs/orders/client',
            '/api/v3/dbs/orders/status',
            '/api/v3/files/orders/external-stickers',
            '/api/v3/orders/status',
            '/api/v3/orders/status/history',
            '/api/v3/orders/stickers',
        ],
        'recommends' => ['/api/v1/list'],
        'supplies' => ['/api/v1/acceptance/options'],
    ];

    public static function requiresWrite(string $apiName, string $method, string $path): bool
    {
        $path = rtrim($path, '/');

        return match (strtoupper($method)) {
            'GET' => $apiName === 'adv' && in_array($path, self::WRITE_GET_PATHS, true),
            'POST' => !in_array($path, self::READ_POST_PATHS[$apiName] ?? [], true)
                && ($apiName !== 'marketplace' || preg_match('~^/api/v3/(?:stocks/\d+|supplies/[^/]+/trbx/stickers)$~D', $path) !== 1),
            default => true,
        };
    }
}
