<?php

namespace App\Suporte;

use Illuminate\Support\Str;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Markdown da descrição do cartão, convertido no servidor (D33, D77):
 * GitHub Flavored Markdown, sem HTML (o digitado aparece como texto), sem
 * links perigosos (javascript:, data:…) e sem imagens (fica só o texto
 * alternativo). Links abrem em outra aba, sem passar quem os abriu.
 */
final class Markdown
{
    public static function paraHtml(string $texto): string
    {
        return Str::markdown($texto, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'external_link' => [
                'internal_hosts' => [],
                'open_in_new_window' => true,
                'nofollow' => 'external',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], [
            new ExternalLinkExtension,
            new class implements ExtensionInterface, NodeRendererInterface
            {
                public function register(EnvironmentBuilderInterface $environment): void
                {
                    // Prioridade acima do renderizador padrão de imagens.
                    $environment->addRenderer(Image::class, $this, 10);
                }

                public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
                {
                    return $childRenderer->renderNodes($node->children());
                }
            },
        ]);
    }
}
