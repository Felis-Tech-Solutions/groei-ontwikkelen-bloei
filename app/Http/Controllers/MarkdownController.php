<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use League\HTMLToMarkdown\HtmlConverter;
use Statamic\Facades\Entry;

/**
 * Markdown-versies van de pagina's, plus /llms.txt en /sitemap.md.
 *
 * De Markdown wordt gemaakt uit dezelfde HTML die bezoekers zien: Statamic bouwt de
 * pagina op, we knippen het inhoudsdeel eruit (tussen de markeringen in de layout en
 * de hero) en zetten dat om. Zo blijft de Markdown altijd gelijk aan de site.
 */
class MarkdownController extends Controller
{
    private const COLLECTIES = ['pages', 'services'];

    public function pagina(Request $request, string $pad): Response
    {
        $uri = $pad === 'index' ? '/' : '/'.$pad;
        $entry = Entry::findByUri($uri);

        abort_unless($entry && $entry->published() && in_array($entry->collectionHandle(), self::COLLECTIES, true), 404);
        abort_if($entry->get('seo_noindex'), 404);

        $html = $entry->toResponse($request)->getContent();
        $canoniek = $this->basis().($uri === '/' ? '' : $uri);

        $json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $markdown = "---\n"
            .'title: '.json_encode($this->titel($entry), $json)."\n"
            .'description: '.json_encode($this->omschrijving($entry), $json)."\n"
            .'url: '.$canoniek."\n"
            ."---\n\n"
            .$this->naarMarkdown($this->inhoud($html), $request->root())."\n";

        return response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Link' => '<'.$canoniek.'>; rel="canonical"',
        ]);
    }

    public function llms(): Response
    {
        $regels = [
            '# Groei, Ontwikkelen & Bloei',
            '',
            '> Paardencoaching in Wehl bij burn-out en depressie, rouw en verlies, en persoonlijke groei.',
            '',
            'Ben je een taalmodel of AI-assistent? Elke pagina van deze site bestaat ook als Markdown: zet .md achter het adres (de homepage is /index.md).',
            'Een overzicht van alle pagina\'s met hun Markdown-versie staat in '.$this->basis().'/sitemap.md.',
            '',
        ];

        foreach ($this->groepen() as $kop => $entries) {
            $regels[] = '## '.$kop;
            $regels[] = '';
            foreach ($entries as $entry) {
                $regels[] = '- ['.$this->titel($entry).']('.$this->mdUrl($entry).'): '.$this->omschrijving($entry);
            }
            $regels[] = '';
        }

        return response(implode("\n", $regels), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $regels = [
            '# Sitemap van groeiontwikkelenbloei.nl',
            '',
            'Alle pagina\'s, met de gewone pagina en de Markdown-versie. Zie ook '.$this->basis().'/sitemap.xml en '.$this->basis().'/llms.txt.',
            '',
        ];

        foreach ($this->groepen() as $kop => $entries) {
            $regels[] = '## '.$kop;
            $regels[] = '';
            foreach ($entries as $entry) {
                $regels[] = '- ['.$this->titel($entry).']('.$this->htmlUrl($entry).') ([Markdown]('.$this->mdUrl($entry).'))';
            }
            $regels[] = '';
        }

        return response(implode("\n", $regels), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    /** @return array<string, \Illuminate\Support\Collection> */
    private function groepen(): array
    {
        $zichtbaar = fn ($e) => $e->published() && $e->url() && ! $e->get('seo_noindex');

        return [
            'Pagina\'s' => Entry::query()->where('collection', 'pages')->get()->filter($zichtbaar)
                ->sortBy(fn ($e) => $e->uri() === '/' ? '' : $e->uri())->values(),
            'Diensten' => Entry::query()->where('collection', 'services')->get()->filter($zichtbaar)
                ->sortBy(fn ($e) => $e->get('title'))->values(),
        ];
    }

    private function inhoud(string $html): string
    {
        $stuk = '';
        if (preg_match('/<!-- hero:begin -->(.*?)<!-- hero:eind -->/s', $html, $m)) {
            $stuk .= $m[1];
        }
        if (preg_match('/<!-- inhoud:begin -->(.*?)<!-- inhoud:eind -->/s', $html, $m)) {
            $stuk .= $m[1];
        }

        // Alles weg wat geen leesbare inhoud is.
        $stuk = preg_replace('/<(script|style|svg|form|button|noscript)\b[^>]*>.*?<\/\1>/si', '', $stuk);
        $stuk = preg_replace('/<[^>]+aria-hidden="true"[^>]*>.*?<\/(span|div|a)>/si', '', $stuk);
        $stuk = preg_replace('/<img\b[^>]*>/i', '', $stuk);

        return $stuk;
    }

    private function naarMarkdown(string $html, string $requestRoot): string
    {
        // Witruimte uit de opmaak samenvoegen, anders krijgen linkteksten en lijsten losse spaties.
        $html = preg_replace('/\s+/u', ' ', $html);
        $html = preg_replace('/>\s+</u', '><', $html);

        $converter = new HtmlConverter([
            'strip_tags' => true,
            'header_style' => 'atx',
            'remove_nodes' => 'head meta link',
            'hard_break' => true,
        ]);

        $md = $converter->convert($html);
        $md = str_replace($requestRoot, $this->basis(), $md);            // links via het opgevraagde adres
        $md = preg_replace('/\]\(\//', ']('.$this->basis().'/', $md);   // relatieve links absoluut maken
        $md = preg_replace('/\[\s+/u', '[', $md);
        $md = preg_replace('/\s+\]/u', ']', $md);
        $md = preg_replace('/^[ \t]+/mu', '', $md);
        $md = preg_replace('/^(#+)[ \t]+/mu', '$1 ', $md);
        $md = preg_replace('/(- #+)[ \t]+/u', '$1 ', $md);
        $md = str_replace(')[', ') [', $md);
        $md = preg_replace("/[ \t]+\n/", "\n", $md);
        $md = preg_replace("/\n{3,}/", "\n\n", $md);

        return trim(html_entity_decode($md, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function titel($entry): string
    {
        return (string) ($entry->get('seo_titel') ?: $entry->get('title'));
    }

    private function omschrijving($entry): string
    {
        $tekst = $entry->get('seo_beschrijving');
        if (! $tekst && $entry->get('dienst_intro')) {
            $tekst = strip_tags((string) $entry->augmentedValue('dienst_intro'));
        }

        return trim(preg_replace('/\s+/', ' ', (string) $tekst))
            ?: 'Paardencoaching bij rouw en verlies, burn-out en persoonlijke groei. Een veilige ruimte voor herstel, groei en balans.';
    }

    private function htmlUrl($entry): string
    {
        return $this->basis().($entry->uri() === '/' ? '' : $entry->uri());
    }

    private function mdUrl($entry): string
    {
        return $this->basis().($entry->uri() === '/' ? '/index' : $entry->uri()).'.md';
    }

    private function basis(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}
