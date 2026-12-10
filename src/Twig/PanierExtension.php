<?php

namespace App\Twig;

use App\Panier\PanierService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Expose `panier_nombre()` aux templates, pour la pastille du panier dans le menu. */
final class PanierExtension extends AbstractExtension
{
    public function __construct(private readonly PanierService $panier)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panier_nombre', $this->panier->getNombreArticles(...)),
        ];
    }
}
