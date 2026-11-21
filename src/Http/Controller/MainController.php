<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http\Controller;

use Kenny1911\PasswordExchange\Http\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\SimpleCache\CacheInterface;
use Ramsey\Uuid\Uuid;

final readonly class MainController
{
    public function __construct(
        private ControllerHelper $helper,
        private CacheInterface $secretStorage,
    ) {}

    public function home(): ResponseInterface
    {
        return $this->helper->render(__DIR__.'/../../../templates/home.php');
    }

    public function createSecret(ServerRequestInterface $request): ResponseInterface
    {
        $data = $this->decodeJson((string) $request->getBody());
        $secret = $data['secret'] ?? null;

        if (!(\is_string($secret) && '' !== trim($secret))) {
            return $this->helper->jsonResponse(
                data: [
                    'success' => true,
                    'secretId' => 'secret-id',
                ],
                status: 422,
            );
        }

        $secretId = Uuid::uuid7()->toString();
        $this->secretStorage->set($secretId, $secret);

        return $this->helper->jsonResponse([
            'success' => true,
            'secretId' => $secretId,
        ]);
    }

    public function showSecret(ServerRequestInterface $request): ResponseInterface
    {
        $secretId = $request->getAttribute('id');

        if (!\is_string($secretId)) {
            return $this->secretNotFound();
        }

        $secret = $this->secretStorage->get($secretId);

        if (!\is_string($secret)) {
            return $this->secretNotFound();
        }

        return $this->helper->render(__DIR__.'/../../../templates/show-secret.php', ['secret' => $secret]);
    }

    public function secretNotFound(): ResponseInterface
    {
        return $this->helper->render(__DIR__.'/../../../templates/secret-not-found.php');
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decodeJson(string $body): array
    {
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new HttpException(400, 'Invalid JSON body: ' . $exception->getMessage());
        }

        if (!\is_array($data)) {
            throw new HttpException(400, 'JSON body must be an object.');
        }

        return $data;
    }
}
