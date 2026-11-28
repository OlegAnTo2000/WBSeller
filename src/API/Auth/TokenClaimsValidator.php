<?php

declare(strict_types=1);

namespace Dakword\WBSeller\API\Auth;

use Dakword\WBSeller\APIToken;
use Dakword\WBSeller\Enum\ApiName;
use Dakword\WBSeller\Exception\LocalTokenValidationException;
use Dakword\WBSeller\Exception\WBSellerException;

final class TokenClaimsValidator
{
    /**
     * Проверяет только доступные локально claims: формат, exp и маску доступа.
     * Подпись, отзыв токена и фактическую авторизацию проверяет только сервер WB.
     */
    public function validate(string $key, string $apiName = '', bool $requiresWrite = false, bool $requireToken = false): void
    {
        if (!$requireToken && substr_count($key, '.') !== 2) {
            return;
        }

        if ($key === '') {
            throw new LocalTokenValidationException('API-токен WB не указан', 401);
        }

        try {
            $token = new APIToken($key);
        } catch (WBSellerException $exception) {
            throw new LocalTokenValidationException('Неверный формат API-токена', 401, $exception);
        }

        if ($token->isExpired()) {
            throw new LocalTokenValidationException(
                sprintf('API токен истёк %s', $token->expireDate()->format('d.m.Y H:i')),
                401,
            );
        }

        $name = $apiName !== '' ? ApiName::tryFrom($apiName) : null;
        if ($apiName !== '' && ($name === null || !$token->accessTo($name))) {
            throw new LocalTokenValidationException(
                sprintf('Токен не имеет доступа к API "%s"', $apiName),
                403,
            );
        }

        if ($requiresWrite && $token->isReadOnly()) {
            throw new LocalTokenValidationException('Токен WB доступен только для чтения, для операции нужны права на запись', 403);
        }
    }

    public function validateRequest(string $key, string $apiName, string $method, string $url, bool $requireToken = false): void
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $this->validate($key, $apiName, RequestAccess::requiresWrite($apiName, $method, $path), $requireToken);
    }
}
