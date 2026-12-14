<?php

declare(strict_types=1);

namespace tarostarot\tarotdailycard;

use Craft;
use craft\base\Plugin as BasePlugin;
use tarostarot\tarotdailycard\twig\TarosTarotExtension;

/**
 * Taro's Tarot Daily Card plugin for Craft CMS 4 & 5.
 *
 * Registers {{ tarosTarotDailyCard() }}, {{ tarosTarotCard() }}, and
 * {{ tarosTarotDeck() }} Twig functions backed by a bundled 78-card
 * Rider-Waite-Smith dataset with zero external API calls.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public function init(): void
    {
        parent::init();

        Craft::$app->view->registerTwigExtension(new TarosTarotExtension());
    }
}
