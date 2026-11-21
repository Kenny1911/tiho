<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Templater;

final readonly class PhpTemplater
{
    /**
     * @param non-empty-string $templateDir
     */
    public function __construct(
        private string $templateDir,
    ) {}

    /**
     * @param non-empty-string $template
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $templatePath = $this->templateDir.\DIRECTORY_SEPARATOR.$template;

        if (!is_file($templatePath)) {
            throw TemplateNotExists::create($template);
        }

        extract($data, \EXTR_SKIP);

        ob_start();
        require $templatePath;

        return ob_get_clean();
    }
}
