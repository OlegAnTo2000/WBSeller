<?php

declare(strict_types=1);

namespace Dakword\WBSeller\Tests\Unit;

use Dakword\WBSeller\API;
use Dakword\WBSeller\Exception\LocalTokenValidationException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class RequestTokenAccessTest extends TestCase
{
    public function testReadonlyPromotionTokenCanReadViaPostButCannotChangeCampaign(): void
    {
        $requests = new MockHandler([new Response(200, [], '{}')]);
        $errors = [];
        $api = new API([
            'masterkey' => self::token((1 << 6) | (1 << 30)),
            'middlewares' => [static fn () => $requests],
            'listeners' => ['token_error' => [static function (array $event) use (&$errors): void {
                $errors[] = [$event['method'], $event['url']];
            }]],
        ]);

        foreach ([
            ['GET', '/adv/v0/start', fn () => $api->Adv()->start(123)],
            ['POST', '/adv/v1/budget/deposit?id=123', fn () => $api->Adv()->postRequest('/adv/v1/budget/deposit?id=123')],
        ] as [$method, $path, $send]) {
            try {
                $send();
                self::fail('Ожидался локальный отказ из-за отсутствующего права записи');
            } catch (LocalTokenValidationException $exception) {
                self::assertSame(403, $exception->statusCode());
                self::assertStringContainsString('права на запись', $exception->getMessage());
            }

            self::assertSame([$method, 'https://advert-api.wildberries.ru' . $path], end($errors));
            self::assertCount(1, $requests);
        }

        self::assertSame(200, $api->Adv()->postRequest('/adv/v1/normquery/stats')->statusCode);
        self::assertCount(0, $requests);
    }

    public function testFinancesRequiresItsOwnCategory(): void
    {
        $this->expectException(LocalTokenValidationException::class);
        $this->expectExceptionMessage('finances');

        (new API(['masterkey' => self::token(1 << 5)]))->Finances();
    }

    public function testWritablePromotionTokenCanChangeCampaign(): void
    {
        $requests = new MockHandler([new Response(200, [], '{}')]);
        $api = new API([
            'masterkey' => self::token(1 << 6),
            'middlewares' => [static fn () => $requests],
        ]);

        self::assertSame(200, $api->Adv()->start(123)->statusCode);
        self::assertCount(0, $requests);
    }

    private static function token(int $mask): string
    {
        $payload = json_encode(['exp' => time() + 3600, 's' => $mask, 'sid' => 'seller-id', 'acc' => 3, 't' => false], JSON_THROW_ON_ERROR);

        return 'header.' . rtrim(strtr(base64_encode($payload), '+/', '-_'), '=') . '.signature';
    }
}
