# Taro's Tarot Daily Card for Craft CMS

Add an offline, privacy-first **Daily Tarot Card** or **Three-Card Spread (Past, Present, Future)** widget and Twig lookup functions to any Craft CMS 4 or Craft CMS 5 site.

The complete 78-card Rider-Waite-Smith tarot dataset (22 Major Arcana + 56 Minor Arcana, upright and reversed keywords and core meanings) is bundled locally inside the plugin. Zero external API requests, zero iframes, zero tracking scripts, and zero unsolicited frontend branding.

## Requirements

- Craft CMS `^4.0.0` or `^5.0.0`
- PHP `>=8.0.2`

## Installation

```bash
composer require tarostarot/craft-taros-tarot
php craft plugin/install taros-tarot-daily-card
```

## Twig Usage

### 1. Interactive Daily Card or Three-Card Spread Widget

```twig
{# Default single daily tarot card (midnight-indigo dark theme) #}
{{ tarosTarotDailyCard() }}

{# Three-card Past / Present / Future spread in light parchment theme #}
{{ tarosTarotDailyCard({
    title: 'Past, Present & Future Spread',
    mode: 'three',
    theme: 'light',
    allowReversed: true
}) }}
```

### 2. Server-Side Card Lookup & Full Deck Access

```twig
{% set card = tarosTarotCard('the-fool') %}
{% if card %}
  <h2>{{ card.name }}</h2>
  <p>{{ card.upright }}</p>
{% endif %}

{% set allCards = tarosTarotDeck() %}
<p>Total cards bundled: {{ allCards|length }}</p>
```

## Documentation & Resources

- Maintainer: [Taro's Tarot](https://tarostarot.com/)
- 78-Card Meanings Library: https://tarostarot.com/tarot-card-meanings
- Developer API & Documentation: https://tarostarot.com/developers
- License: MIT
