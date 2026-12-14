<?php

declare(strict_types=1);

namespace Binable\AddressKit\Permutation\Strategy\De;

use Binable\AddressKit\Model\Address;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * "Sankt" in front of a saint's name, written out and abbreviated:
 * "Am Bahnhof St.Magnus" / "Am Bahnhof Sankt Magnus", "St. Magnus" /
 * "Sankt Magnus", "St.-Magnus-Straße" / "Sankt-Magnus-Straße".
 *
 * Not built on {@see self::getPairVariations()}: the typed form glues the
 * abbreviation to the name ("St.Magnus"), which a whole-word replacement never
 * sees, and the hyphenated chain keeps its hyphen in both directions.
 *
 * "St." is only read as "Sankt" where it is a word of its own that a name
 * follows - "Str." and the "…st." of a word ("Hauptst.") are left alone, and
 * so is a trailing "St." that no name follows. The abbreviation is generated
 * with a space ("St. Magnus"), the spelling the registers use; the glued one
 * is typed input, not a register entry.
 */
#[AsTaggedItem(priority: 60)]
final class SanktPermutation extends AbstractGermanPermutation
{
    /**
     * "St." as a word of its own, glued to the name, followed by spaces or a
     * hyphen.
     */
    private const ABBREVIATION = '/(?<![\p{L}\d])(st\.)(\s*|-)(?=\p{L})/iu';

    /**
     * "Sankt" as a word of its own, followed by a space or a hyphen and a name.
     */
    private const FULL = '/(?<![\p{L}\d])(sankt)(\s+|-)(?=\p{L})/iu';

    public function permute(Address $address): iterable
    {
        $street = $address->street;
        if (null === $street) {
            return;
        }

        foreach ([[self::ABBREVIATION, 'sankt'], [self::FULL, 'st.']] as [$pattern, $replacement]) {
            $variant = preg_replace_callback(
                $pattern,
                fn (array $match): string => $this->matchCase($replacement, $match[1]).('-' === $match[2] ? '-' : ' '),
                $street,
            );

            if (null !== $variant && $variant !== $street) {
                yield $address->withStreet($variant);
            }
        }
    }
}
