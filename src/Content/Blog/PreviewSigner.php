<?php

declare(strict_types=1);

namespace Seteban\Content\Blog;

/**
 * Valida o link de pré-visualização gerado pelo painel
 * (`SetebanPostPreviewSigner`, portal-cbngo-admin #151):
 * `signature = hmac_sha256("{id}|{slug}|{expires}", SETEBAN_PREVIEW_SECRET)`.
 */
final class PreviewSigner
{
    public function __construct(
        private readonly string $secret,
    ) {
    }

    public function sign(int $postId, string $slug, int $expires): string
    {
        return hash_hmac('sha256', "{$postId}|{$slug}|{$expires}", $this->secret);
    }

    public function isValid(int $postId, string $slug, int $expires, string $signature, int $now): bool
    {
        if ($this->secret === '' || $signature === '' || $postId <= 0 || $expires < $now) {
            return false;
        }

        return hash_equals($this->sign($postId, $slug, $expires), strtolower($signature));
    }
}
