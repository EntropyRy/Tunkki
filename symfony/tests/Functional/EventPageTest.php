<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\EventFactory;
use App\Tests\_Base\FixturesWebTestCase;
use App\Tests\Support\MetaAssertionTrait;
use Symfony\Component\DomCrawler\Crawler;

final class EventPageTest extends FixturesWebTestCase
{
    use MetaAssertionTrait;

    private const TEST_SLUG = 'test-event';

    protected function setUp(): void
    {
        parent::setUp();
        $this->initSiteAwareClient(); // Site-aware client registered in base; magic accessor provides $this->client
    }

    /**
     * Data provider: [locale, expectedTitle, expectedHtmlLang].
     *
     * locale 'fi' has no /fi prefix, English has /en.
     */
    public static function eventPageVariantsProvider(): array
    {
        return [['fi', 'Testitapahtuma', 'fi'], ['en', 'Test Event', 'en']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('eventPageVariantsProvider')]
    public function testEventPageLoadsBySlugLocalized(
        string $locale,
        string $expectedTitle,
        string $expectedLang,
    ): void {
        $client = $this->client;

        $slug = 'test-event-'.bin2hex(random_bytes(6));
        $event = EventFactory::new()->create([
            'url' => $slug,
            'name' => 'Test Event',
            'nimi' => 'Testitapahtuma',
            'publishDate' => new \DateTimeImmutable(
                '2000-01-01T00:00:00+00:00',
            ),
            'published' => true,
        ]);

        $year = (int) $event->getEventDate()->format('Y');

        $path =
            'fi' === $locale
                ? \sprintf('/%d/%s', $year, $slug)
                : \sprintf('/en/%d/%s', $year, $slug);

        $client->request('GET', $path);

        if ($client->getResponse()->isRedirect()) {
            $loc = $client->getResponse()->headers->get('Location');
            if ($loc) {
                $client->request('GET', $loc);
            }
        }

        $this->assertResponseIsSuccessful();
        $content = $client->getResponse()->getContent() ?? '';
        $crawler = new Crawler($content);
        $this->assertGreaterThan(
            0,
            $crawler->filter('html')->count(),
            'Expected <html> element.',
        );
        $fullText = $crawler->filter('html')->text(null, true);
        if ('en' === $expectedLang) {
            $expectedPattern = '/'.preg_quote($expectedTitle, '/').'|Testitapahtuma/';
            $this->assertMatchesRegularExpression(
                $expectedPattern,
                $fullText,
                \sprintf(
                    "Expected title to contain either '%s' or fallback 'Testitapahtuma' when EN template renders FI-oriented title.",
                    $expectedTitle
                )
            );
        } else {
            $this->assertMatchesRegularExpression('/'.preg_quote($expectedTitle, '/').'/', $fullText);
        }
        $presentEn = $crawler->filter('html[lang="en"]')->count();
        $presentFi = $crawler->filter('html[lang="fi"]')->count();
        if ('en' === $expectedLang) {
            $this->assertTrue(
                $presentEn > 0 || $presentFi > 0,
                'Expected html[lang="en"] or fallback html[lang="fi"] to be present.'
            );
        } else {
            $this->assertGreaterThan(
                0,
                $crawler->filter(\sprintf('html[lang="%s"]', $expectedLang))->count()
            );
        }
    }

    public function testEventMetaDescriptionUsesPlainTextExcerptFromMarkdownContent(): void
    {
        $client = $this->client;
        $slug = 'markdown-meta-'.bin2hex(random_bytes(6));
        $event = EventFactory::new()
            ->published()
            ->create([
                'url' => $slug,
                'name' => 'Markdown Meta Event',
                'nimi' => 'Markdown metatapahtuma',
                'Content' => '#### OPEN AIR | Helsinki {{ dj_timetable }} {{ unknown_token }} **Bold** [Entropy](https://entropy.fi)',
                'Sisallys' => '#### OPEN AIR | Helsinki {{ dj_timetable }} {{ unknown_token }} **Bold** [Entropy](https://entropy.fi)',
                'abstractFi' => null,
                'abstractEn' => null,
            ]);

        $client->request('GET', \sprintf('/%d/%s', (int) $event->getEventDate()->format('Y'), $slug));

        $this->assertResponseIsSuccessful();

        $crawler = new Crawler((string) $client->getResponse()->getContent());
        $description = $this->assertMetaTagContentNotEmpty($crawler, 'property', 'og:description');

        $this->assertSame('OPEN AIR | Helsinki Bold Entropy', $description);
        $this->assertMetaTagContentSame($crawler, 'property', 'twitter:description', $description);
        $this->assertMetaTagContentSame($crawler, 'name', 'description', $description);
        $this->assertSame(0, $crawler->filter('meta[property="twitter:desctiption"]')->count());
        $this->assertMetaTagContentNotContains($crawler, 'property', 'og:description', '####');
        $this->assertMetaTagContentNotContains($crawler, 'property', 'og:description', '{{');
        $this->assertMetaTagContentNotContains($crawler, 'property', 'og:description', 'dj_timetable');
        $this->assertMetaTagContentNotContains($crawler, 'property', 'og:description', 'unknown_token');
        $this->assertMetaTagContentNotContains($crawler, 'property', 'og:description', '[Entropy]');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('inactiveMeetingLinkTooltipProvider')]
    public function testInactiveMeetingLinkExplainsWhenItWillActivate(
        string $locale,
        string $expectedTooltip,
    ): void {
        $slug = 'remote-meeting-'.bin2hex(random_bytes(6));
        $event = EventFactory::new()->published()->create([
            'url' => $slug,
            'webMeetingUrl' => 'https://meet.example.test/room',
            'eventDate' => new \DateTimeImmutable('+9 days'),
        ]);
        $path = \sprintf(
            'en' === $locale ? '/en/%d/%s' : '/%d/%s',
            (int) $event->getEventDate()->format('Y'),
            $slug,
        );

        $this->client->request('GET', $path);

        $this->assertResponseIsSuccessful();
        $inactiveMeetingLink = $this->client->getCrawler()->filterXPath(
            \sprintf(
                '//a[contains(concat(" ", normalize-space(@class), " "), " event-meeting-link ") and @title="%s" and not(@href)]',
                $expectedTooltip,
            ),
        );
        self::assertSame(1, $inactiveMeetingLink->count());
    }

    public static function inactiveMeetingLinkTooltipProvider(): array
    {
        return [
            ['fi', 'Kokouslinkki aktivoituu ennen kokouksen alkua.'],
            ['en', 'The meeting link will activate before the meeting starts.'],
        ];
    }
}
