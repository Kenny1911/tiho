<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Templater;

final class TemplateNotExists extends \LogicException
{
    public static function create(string $template): self
    {
        return new self("Template {$template} not exists.");
    }
}
