<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Templater;

final readonly class PhpTemplater
{
    /**
     * @param non-empty-string $template
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        if (!is_file($template)) {
            throw TemplateNotExists::create($template);
        }

        extract($data, \EXTR_SKIP);

        ob_start();
        require $template;

        return ob_get_clean();
    }
}
