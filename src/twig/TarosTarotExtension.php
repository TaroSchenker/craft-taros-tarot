<?php

declare(strict_types=1);

namespace tarostarot\tarotdailycard\twig;

use craft\helpers\Template;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * Provides {{ tarosTarotDailyCard(options) }}, {{ tarosTarotCard(slug) }},
 * and {{ tarosTarotDeck() }} to Craft CMS Twig templates.
 */
class TarosTarotExtension extends AbstractExtension
{
    private static bool $assetsEmitted = false;

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $deckCache = null;

    public function getFunctions(): array
    {
        return [
            new TwigFunction('tarosTarotDailyCard', [$this, 'renderWidget']),
            new TwigFunction('tarosTarotCard', [$this, 'getCard']),
            new TwigFunction('tarosTarotDeck', [$this, 'getDeck']),
        ];
    }

    /**
     * Return all 78 bundled Rider-Waite-Smith tarot cards.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDeck(): array
    {
        if (self::$deckCache !== null) {
            return self::$deckCache;
        }

        $path = dirname(__DIR__) . '/data/cards.json';
        if (!is_file($path) || !is_readable($path)) {
            self::$deckCache = [];
            return self::$deckCache;
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$deckCache = is_array($decoded) ? $decoded : [];

        return self::$deckCache;
    }

    /**
     * Look up a single tarot card by slug (e.g. 'the-fool') or English name.
     *
     * @return array<string, mixed>|null
     */
    public function getCard(string $identifier): ?array
    {
        $needle = strtolower(trim($identifier));
        if ($needle === '') {
            return null;
        }
        $normalized = preg_replace('/[^a-z0-9]+/', '-', str_replace(["'", "\u{2019}"], '', $needle)) ?? '';
        $normalized = trim($normalized, '-');

        foreach ($this->getDeck() as $card) {
            if (($card['slug'] ?? '') === $normalized || strtolower((string)($card['name'] ?? '')) === $needle) {
                return $card;
            }
        }

        return null;
    }

    /**
     * Compute a deterministic daily card draw for a UTC date (YYYY-MM-DD).
     *
     * @return array{card: array<string, mixed>, orientation: string, date: string}|null
     */
    private function dailyDraw(string $utcDate, bool $allowReversed): ?array
    {
        $deck = $this->getDeck();
        $count = count($deck);
        if ($count === 0) {
            return null;
        }

        $hash = crc32('taros-tarot-' . $utcDate);
        $unsigned = (int)sprintf('%u', $hash);
        $index = $unsigned % $count;
        $isReversed = $allowReversed && (($unsigned >> 8) % 3 === 0);

        return [
            'card' => $deck[$index],
            'orientation' => $isReversed ? 'reversed' : 'upright',
            'date' => $utcDate,
        ];
    }

    /**
     * Render a self-contained, 100% offline daily tarot card or 3-card spread widget.
     *
     * @param array{
     *     title?: string,
     *     mode?: string,
     *     theme?: string,
     *     allowReversed?: bool
     * } $options
     */
    public function renderWidget(array $options = []): Markup
    {
        $title = isset($options['title']) && is_string($options['title']) && trim($options['title']) !== ''
            ? trim($options['title'])
            : 'Daily Tarot Card';

        $mode = isset($options['mode']) && strtolower((string)$options['mode']) === 'three'
            ? 'three'
            : 'single';

        $theme = isset($options['theme']) && strtolower((string)$options['theme']) === 'light'
            ? 'light'
            : 'dark';

        $allowReversed = !isset($options['allowReversed']) || (bool)$options['allowReversed'];

        $utcDate = gmdate('Y-m-d');
        $draw = $this->dailyDraw($utcDate, $allowReversed);

        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $initialHtml = '';
        if ($draw !== null) {
            $card = $draw['card'];
            $orient = $draw['orientation'];
            $kwList = $orient === 'reversed' ? ($card['reversedKeywords'] ?? []) : ($card['uprightKeywords'] ?? []);
            $meaning = (string)($orient === 'reversed' ? ($card['reversed'] ?? '') : ($card['upright'] ?? ''));
            $arcanaLabel = ucfirst((string)($card['arcana'] ?? 'major')) . ' Arcana';
            if (!empty($card['suit'])) {
                $arcanaLabel .= ' · ' . ucfirst((string)$card['suit']);
            }
            $initialHtml = sprintf(
                '<div class="ttdc-grid"><article class="ttdc-card"><div class="ttdc-meta"><span>%s</span><span>%s</span></div>'
                . '<h4 class="ttdc-name">%s</h4><p class="ttdc-kw">%s</p><p class="ttdc-meaning">%s</p></article></div>',
                $esc($arcanaLabel),
                $esc(ucfirst($orient)),
                $esc((string)($card['name'] ?? '')),
                $esc(implode(' · ', is_array($kwList) ? $kwList : [])),
                $esc($meaning)
            );
        }

        $prefix = '';
        if (!self::$assetsEmitted) {
            self::$assetsEmitted = true;
            $deckJson = json_encode(
                $this->getDeck(),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) ?: '[]';
            $prefix = $this->inlineStyleAndScript($deckJson);
        }

        $html = $prefix . sprintf(
            '<section class="ttdc-widget ttdc-theme-%s" data-ttdc-widget="1" data-mode="%s" data-reversed="%s" data-date="%s" aria-label="%s">'
            . '<div class="ttdc-head"><div><h3 class="ttdc-title">%s</h3><span class="ttdc-sub">%s</span></div>'
            . '<div class="ttdc-actions"><button type="button" class="ttdc-btn" data-ttdc-draw="daily">Daily Card</button>'
            . '<button type="button" class="ttdc-btn ttdc-btn-primary" data-ttdc-draw="shuffle">Draw Again</button></div></div>'
            . '<div class="ttdc-stage">%s</div></section>',
            $esc($theme),
            $esc($mode),
            $allowReversed ? 'true' : 'false',
            $esc($utcDate),
            $esc($title),
            $esc($title),
            $esc($mode === 'three' ? 'Past · Present · Future' : 'UTC Daily Draw · ' . $utcDate),
            $initialHtml
        );

        return Template::raw($html);
    }

    private function inlineStyleAndScript(string $deckJson): string
    {
        return '<script type="application/json" id="ttdc-deck-data">' . $deckJson . '</script>'
            . <<<'HTML'
<style>
.ttdc-widget{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;border-radius:14px;padding:18px;max-width:780px;box-sizing:border-box}
.ttdc-theme-dark{background:#131629;color:#f3f0e8;border:1px solid rgba(212,175,55,.35)}
.ttdc-theme-light{background:#fbf7ec;color:#1e2235;border:1px solid rgba(154,123,36,.35)}
.ttdc-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.ttdc-title{margin:0;font-size:1.15rem;font-weight:700}
.ttdc-sub{font-size:.82rem;opacity:.75}
.ttdc-actions{display:flex;gap:8px}
.ttdc-btn{appearance:none;border-radius:8px;padding:7px 12px;font-size:.85rem;font-weight:600;cursor:pointer;border:1px solid rgba(212,175,55,.45);background:transparent;color:inherit}
.ttdc-btn-primary{background:#d4af37;color:#131629;border-color:#d4af37}
.ttdc-grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.ttdc-card{border-radius:10px;padding:14px;border:1px solid rgba(212,175,55,.25);background:rgba(255,255,255,.04)}
.ttdc-theme-light .ttdc-card{background:#ffffff;border-color:rgba(30,34,53,.14)}
.ttdc-meta{display:flex;justify-content:space-between;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;opacity:.78;margin-bottom:6px}
.ttdc-pos{font-size:.74rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#d4af37;margin-bottom:4px}
.ttdc-theme-light .ttdc-pos{color:#8c6b10}
.ttdc-name{margin:0 0 6px;font-size:1.08rem}
.ttdc-kw{margin:0 0 8px;font-size:.84rem;opacity:.82;font-weight:600}
.ttdc-meaning{margin:0;font-size:.92rem;line-height:1.45}
@media (prefers-reduced-motion:no-preference){.ttdc-card{transition:transform .2s ease}}
</style>
<script>
(function(){
  var dataEl=document.getElementById("ttdc-deck-data");
  if(!dataEl)return;
  var deck=[];
  try{deck=JSON.parse(dataEl.textContent||"[]")}catch(e){return}
  if(!deck.length)return;
  function esc(s){return String(s||"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}
  function hashStr(s){var h=2166136261>>>0;for(var i=0;i<s.length;i++){h^=s.charCodeAt(i);h=Math.imul(h,16777619)>>>0}return h>>>0}
  function pickDaily(dateStr,count,allowRev){
    var pool=deck.slice(),out=[];
    for(var i=0;i<count&&pool.length;i++){
      var h=hashStr("taros-tarot-"+dateStr+"-"+i);
      var idx=h%pool.length;
      var card=pool.splice(idx,1)[0];
      out.push({card:card,orient:(allowRev&&((h>>>8)%3===0))?"reversed":"upright"});
    }
    return out;
  }
  function pickRandom(count,allowRev){
    var pool=deck.slice(),out=[];
    for(var i=0;i<count&&pool.length;i++){
      var idx=Math.floor(Math.random()*pool.length);
      var card=pool.splice(idx,1)[0];
      out.push({card:card,orient:(allowRev&&Math.random()<0.33)?"reversed":"upright"});
    }
    return out;
  }
  var positions=["Past","Present","Future"];
  function renderCards(stage,picks,isThree){
    var html='<div class="ttdc-grid">';
    for(var i=0;i<picks.length;i++){
      var c=picks[i].card,o=picks[i].orient;
      var kw=(o==="reversed"?c.reversedKeywords:c.uprightKeywords)||[];
      var meaning=o==="reversed"?c.reversed:c.upright;
      var arc=(c.arcana==="major"?"Major Arcana":"Minor Arcana")+(c.suit?" · "+c.suit.charAt(0).toUpperCase()+c.suit.slice(1):"");
      html+='<article class="ttdc-card">'+
        (isThree?'<div class="ttdc-pos">'+positions[i]+'</div>':'')+
        '<div class="ttdc-meta"><span>'+esc(arc)+'</span><span>'+esc(o.charAt(0).toUpperCase()+o.slice(1))+'</span></div>'+
        '<h4 class="ttdc-name">'+esc(c.name)+'</h4>'+
        '<p class="ttdc-kw">'+esc(kw.join(" · "))+'</p>'+
        '<p class="ttdc-meaning">'+esc(meaning)+'</p>'+
      '</article>';
    }
    html+='</div>';
    stage.innerHTML=html;
  }
  function mount(el){
    var mode=el.getAttribute("data-mode")==="three"?"three":"single";
    var allowRev=el.getAttribute("data-reversed")!=="false";
    var dateStr=el.getAttribute("data-date")||new Date().toISOString().slice(0,10);
    var stage=el.querySelector(".ttdc-stage");
    var count=mode==="three"?3:1;
    if(mode==="three"){renderCards(stage,pickDaily(dateStr,3,allowRev),true)}
    el.addEventListener("click",function(e){
      var btn=e.target&&e.target.closest&&e.target.closest("[data-ttdc-draw]");
      if(!btn)return;
      var kind=btn.getAttribute("data-ttdc-draw");
      renderCards(stage,kind==="shuffle"?pickRandom(count,allowRev):pickDaily(dateStr,count,allowRev),count===3);
    });
  }
  function boot(){var list=document.querySelectorAll("[data-ttdc-widget]");for(var i=0;i<list.length;i++)mount(list[i])}
  if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",boot)}else{boot()}
})();
</script>
HTML;
    }
}
