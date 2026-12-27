<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductRedirect\Model\Config\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;
use Magento\Framework\Phrase;

/**
 * The types of a redirect; permanent and temporary redirects have the value of their HTTP status.
 */
class Type extends AbstractSource
{
    /** No redirect. */
    public const TYPE_NONE = 0;

    /** The replacement is shown under the address of the original product. */
    public const TYPE_INTERNAL = 1;

    /** Redirect with the HTTP status 301. */
    public const TYPE_PERMANENT = 301;

    /** Redirect with the HTTP status 302. */
    public const TYPE_TEMPORARY = 302;

    /**
     * Returns the types.
     *
     * @return array
     * @phpstan-return array<int, array{label: Phrase, value: int}>
     */
    public function getAllOptions(): array
    {
        return [
            ['label' => __('None'), 'value' => self::TYPE_NONE],
            ['label' => __('Internal'), 'value' => self::TYPE_INTERNAL],
            ['label' => __('Permanent'), 'value' => self::TYPE_PERMANENT],
            ['label' => __('Temporary'), 'value' => self::TYPE_TEMPORARY]
        ];
    }
}
