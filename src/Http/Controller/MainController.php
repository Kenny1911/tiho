<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http\Controller;

use Kenny1911\PasswordExchange\Http\HttpException;
use Kenny1911\PasswordExchange\Secret\Secret;
use Kenny1911\PasswordExchange\Secret\SecretStorage;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Ramsey\Uuid\Uuid;

final readonly class MainController
{
    public function __construct(
        private ControllerHelper $helper,
        private SecretStorage $secretStorage,
    ) {}

    public function home(): ResponseInterface
    {
        return $this->helper->render(__DIR__.'/../../../templates/home.php');
    }

    public function createSecret(ServerRequestInterface $request): ResponseInterface
    {
        $data = $this->decodeJson((string) $request->getBody());
        $algo = isset($data['algo']) && is_string($data['algo']) ? $data['algo'] : throw HttpException::unprocessableEntity('Expects string property "algo".');
        $iv = isset($data['iv']) && is_string($data['iv']) ? $data['iv'] : throw HttpException::unprocessableEntity('Expects string property "iv".');
        $cipherText = isset($data['cipherText']) && is_string($data['cipherText']) ? $data['cipherText'] : throw HttpException::unprocessableEntity('Expects string property "cipherText".');
        $expirationTime = isset($data['expirationTime']) && is_int($data['expirationTime']) ? $data['expirationTime'] : throw HttpException::unprocessableEntity('Expects int property "expirationTime".');
        $oneTime = isset($data['oneTime']) && is_bool($data['oneTime']) ? $data['oneTime'] : throw HttpException::unprocessableEntity('Expects bool property "oneTime".');
        $now = new \DateTimeImmutable();
        $secretId = Uuid::uuid7();

        $secret = new Secret(
            id: $secretId,
            algo: $algo,
            iv: $iv,
            cipherText: $cipherText,
            createdAt: $now,
            expiredAt: $now->modify("+{$expirationTime} minutes"),
            oneTime: $oneTime,
        );
        $this->secretStorage->save($secret);

        return $this->helper->jsonResponse([
            'success' => true,
            'secretId' => (string) $secretId,
        ]);
    }

    public function getSecret(ServerRequestInterface $request): ResponseInterface
    {
        $secretId = $request->getAttribute('id');

        if (!(\is_string($secretId) && Uuid::isValid($secretId))) {
            return $this->secretNotFound();
        }

        $secret = $this->secretStorage->find(Uuid::fromString($secretId));

        if (!$secret) {
            return $this->secretNotFound();
        }

        if ($secret->oneTime) {
            $this->secretStorage->delete(Uuid::fromString($secretId));
        }

        return $this->helper->jsonResponse(
            data: [
                'cipherText' => $secret->cipherText,
                'algo' => $secret->algo,
                'iv' => $secret->iv,
                'oneTime' => $secret->oneTime,
            ],
        );
    }

    public function deleteSecret(ServerRequestInterface $request): ResponseInterface
    {
        $secretId = $request->getAttribute('id');

        if (!(\is_string($secretId) && Uuid::isValid($secretId))) {
            return $this->secretNotFound();
        }

        $this->secretStorage->delete(Uuid::fromString($secretId));

        return new Response(204);
    }

    public function showSecret(ServerRequestInterface $request): ResponseInterface
    {
        $secretId = $request->getAttribute('id');

        if (!(\is_string($secretId) && Uuid::isValid($secretId))) {
            return $this->secretNotFound();
        }

        $secret = $this->secretStorage->find(Uuid::fromString($secretId));

        if (null === $secret) {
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
