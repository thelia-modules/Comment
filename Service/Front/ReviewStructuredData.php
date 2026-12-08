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
namespace Comment\Service\Front;

/**
 * The schema.org description of the reviews a product page shows: one AggregateRating for the
 * product and one Review per comment, as a JSON-LD document.
 *
 * Nothing is built without an accepted rating: an AggregateRating with no rating behind it is
 * what search engines penalise, so the answer is then null and the page carries no markup.
 *
 * The JSON is safe to print inside a <script> element: `<`, `>`, `&`, `'` and `"` leave as
 * \uXXXX escapes, so a comment holding "</script>" cannot close the block.
 */
final readonly class ReviewStructuredData
{
    private const JSON_FLAGS = \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_THROW_ON_ERROR;

    /**
     * @param list<array{author: string, content: string, rating: int|string|null, date: ?\DateTimeInterface}> $comments the accepted comments shown on the page
     * @param int                                                                                              $ratingCount how many accepted comments carry a rating
     * @param int                                                                                              $maxRating   the top of the scale, whose bottom is 1
     */
    public function build(string $productName, array $comments, ?float $averageRating, int $ratingCount, int $maxRating): ?string
    {
        if ('' === trim($productName) || null === $averageRating || $ratingCount < 1) {
            return null;
        }

        $reviews = [];

        foreach ($comments as $comment) {
            $review = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $comment['author']],
            ];

            if ($comment['date'] instanceof \DateTimeInterface) {
                $review['datePublished'] = $comment['date']->format('Y-m-d');
            }

            if ('' !== $comment['content']) {
                $review['reviewBody'] = $comment['content'];
            }

            $rating = (int) $comment['rating'];

            // A comment posted without a note is a review without a rating, not a rating of 0.
            if ($rating >= 1) {
                $review['reviewRating'] = [
                    '@type' => 'Rating',
                    'ratingValue' => $rating,
                    'bestRating' => $maxRating,
                    'worstRating' => 1,
                ];
            }

            $reviews[] = $review;
        }

        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $productName,
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => $averageRating,
                'ratingCount' => $ratingCount,
                'bestRating' => $maxRating,
                'worstRating' => 1,
            ],
            'review' => $reviews,
        ], self::JSON_FLAGS);
    }
}
