# Release Notes for Taro's Tarot Daily Card

## 1.0.0 - 2026-12-14

### Added
- Initial release supporting Craft CMS 4 and Craft CMS 5.
- Bundled 100% offline 78-card Rider-Waite-Smith deck (`src/data/cards.json`) with upright and reversed keywords and meanings.
- `{{ tarosTarotDailyCard(options) }}` Twig function rendering an interactive single Daily Card or three-card Past, Present, Future spread widget with dark/light themes, deterministic UTC daily draw, and optional shuffle.
- `{{ tarosTarotCard(slug) }}` and `{{ tarosTarotDeck() }}` Twig functions for custom template rendering.
