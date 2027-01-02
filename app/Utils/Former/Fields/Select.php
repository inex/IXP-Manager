<?php
/*
 * Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee.
 * All Rights Reserved.
 *
 * This file is part of IXP Manager.
 *
 * IXP Manager is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation, version v2.0 of the License.
 *
 * IXP Manager is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE.  See the GNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License v2.0
 * along with IXP Manager.  If not, see:
 *
 * http://www.gnu.org/licenses/gpl-2.0.html
 */


declare(strict_types=1);

namespace IXP\Utils\Former\Fields;

use Former\Form\Fields\Select as FormerSelect;
use HtmlObject\Traits\Tag;
use Override;

/**
 * A dropdown which selects its placeholder ("Choose a...") if none of its options match its value.
 *
 * Former only does this if the value is null. If it is an empty string, or something which is not an option (any
 * more), Former selects nothing and the browser then silently selects the first option. Submitting the form would
 * save that option. The placeholder is disabled, so the browser does not submit a value if it is selected.
 */
class Select extends FormerSelect
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function getPlaceholder()
    {
        $placeholder = parent::getPlaceholder();

        if( $placeholder && !$this->hasSelectedOption( $this ) ) {
            $placeholder->setAttribute( 'selected', 'selected' );
        }

        return $placeholder;
    }

    /**
     * Options may be nested in groups.
     */
    private function hasSelectedOption( Tag $parent ): bool
    {
        foreach( $parent->getChildren() as $child ) {
            if( $child instanceof Tag && ( $child->getAttribute( 'selected' ) || $this->hasSelectedOption( $child ) ) ) {
                return true;
            }
        }

        return false;
    }
}
