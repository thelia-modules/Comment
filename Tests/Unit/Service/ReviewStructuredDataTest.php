<?php

declare(strict_types=1);

/*************************************************************************************/
/*      This file is part of the Thelia package.                                     */
/*                                                                                   */
/*      Copyright (c) OpenStudio                                                     */
/*      email : dev@thelia.net                                                       */
/*      web : http://www.thelia.net                                                  */
/*                                                                                   */
/*      For the full copyright and license information, please view the LICENSE.txt  */
/*************************************************************************************/
namespace Comment\Tests\Unit\Service;

use Comment\Service\Front\ReviewStructuredData;
use PHPUnit\Framework\TestCase;

final class ReviewStructuredDataTest extends TestCase
{
    private const SCRIPT = '</script><script>alert(1)</script>';

    private function comment(string $content = 'Great', int|string|null $rating = 4): array
    {
        return [
            'author' => 'Jean D.',
            'content' => $content,
            'rating' => $rating,
            'date' => new \DateTimeImmutable('2026-12-01 10:00:00'),
        ];
    }

    public function testNothingIsBuiltWithoutAnAcceptedRating(): void
    {
        $builder = new ReviewStructuredData();

        self::assertNull($builder->build('Mug', [], null, 0, 5));
        self::assertNull($builder->build('Mug', [$this->comment(rating: null)], null, 0, 5));
        self::assertNull($builder->build('Mug', [$this->comment()], 4.0, 0, 5));
        self::assertNull($builder->build('', [$this->comment()], 4.0, 1, 5));
    }

    public function testAggregateRatingAndReviewsAreDescribedOnTheRealScale(): void
    {
        $json = (new ReviewStructuredData())->build('Mug', [$this->comment(), $this->comment('No note', 0)], 4.5, 2, 10);

        self::assertNotNull($json);
        $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame('Product', $data['@type']);
        self::assertSame('Mug', $data['name']);
        self::assertSame(
            ['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'ratingCount' => 2, 'bestRating' => 10, 'worstRating' => 1],
            $data['aggregateRating']
        );
        self::assertCount(2, $data['review']);
        self::assertSame('Jean D.', $data['review'][0]['author']['name']);
        self::assertSame('2026-12-01', $data['review'][0]['datePublished']);
        self::assertSame('Great', $data['review'][0]['reviewBody']);
        self::assertSame(4, $data['review'][0]['reviewRating']['ratingValue']);
        self::assertSame(10, $data['review'][0]['reviewRating']['bestRating']);
        self::assertArrayNotHasKey('reviewRating', $data['review'][1]);
    }

    public function testAReviewCannotCloseTheScriptBlock(): void
    {
        $json = (new ReviewStructuredData())->build('Mug '.self::SCRIPT, [$this->comment(self::SCRIPT)], 5.0, 1, 5);

        self::assertNotNull($json);
        self::assertStringNotContainsStringIgnoringCase('</script', $json);
        self::assertStringNotContainsString('<', $json);
        self::assertStringNotContainsString('>', $json);

        $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(self::SCRIPT, $data['review'][0]['reviewBody']);
    }

    public function testTheComponentPrintsTheMarkupOnlyWhenThereIsSome(): void
    {
        $template = (string) file_get_contents(\dirname(__DIR__, 3).'/templates/components/Comment.html.twig');

        self::assertStringContainsString('this.structuredData', $template);
        self::assertMatchesRegularExpression(
            '#\{% if structuredData %\}\s*<script type="application/ld\+json">\{\{ structuredData\|raw \}\}</script>\s*\{% endif %\}#',
            $template
        );
    }
}
