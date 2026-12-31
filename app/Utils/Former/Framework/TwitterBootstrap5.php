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

namespace IXP\Utils\Former\Framework;

use Former\Framework\TwitterBootstrap5 as FormerTwitterBootstrap5;
use Former\Traits\Field;
use HtmlObject\Element;
use Illuminate\Foundation\Application;

/**
 * Overrides some methods of Former's default framework
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @copyright  Copyright (C) 2009 - 2020 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 * @psalm-suppress ImplementedReturnTypeMismatch  - upstream has a mismatch between template and the interface, so we'll never pass
 */
class TwitterBootstrap5 extends FormerTwitterBootstrap5
{
    /**
     * Create a new TwitterBootstrap instance
     *
     * @param Application $app
     */
    public function __construct( Application $app )
    {
        parent::__construct($app);
    }

    /**
     * Wrap a field with potential additional tags
     *
     *
     * @param Field $field
     *
     * @return Element A wrapped field
     * @psalm-suppress UndefinedDocblockClass - Former Container type confusing psalm
     */
    #[\Override]
    public function wrapField( $field )
    {
        $width = $this->app[ 'former.form' ]->getAttributes()[ 'custom-input-width-class' ] ?? $this->fieldWidth;

        if( $this->app[ 'former.form' ]->isOfType( 'horizontal' ) ) {
            return Element::create('div', $field )->addClass( $width );
        }
        return $field;
    }

    /**
     * Add label classes
     *
     * @psalm-suppress UndefinedDocblockClass - Former Container type confusing psalm
     */
    #[\Override]
    public function getLabelClasses()
    {
        $width = $this->app[ 'former.form' ]->getAttributes()[ 'custom-label-width-class' ] ?? $this->labelWidth;

        if( $this->app[ 'former.form' ]->isOfType( 'horizontal' ) ) {
            return [ 'col-form-label', $width ];
        }
        if ( $this->app[ 'former.form' ]->isOfType( 'inline' ) ) {
            return [ 'visually-hidden' ];
        }

        return [ 'form-label' ];
    }

    /**
     * Render an help text
     *
     * @param string $text
     * @param array  $attributes
     *
     * @return Element
     */
    #[\Override]
    public function createBlockHelp( $text, $attributes = array() )
    {
        return Element::create('small', $text, $attributes )
            ->addClass( 'form-text former-help-text' );
    }

    /**
     * Wrap what is put before or after a field, other than when there is nothing to wrap
     *
     * @param string|object|array $item
     * @param string|null $place
     */
    #[\Override]
    public function placeAround( $item, $place = null ): ?string
    {
        return is_string( $item ) && trim( $item ) === '' ? '' : (string) parent::placeAround( $item, $place );
    }

    /**
     * Add group classes
     *
     * @return string A list of group classes
     * @psalm-suppress UndefinedDocblockClass - Former Container type confusing psalm
     */
    #[\Override]
    public function getGroupClasses(): string
    {
        $classes = 'mb-3 ';
        if( $this->app[ 'former.form' ]->isOfType( 'horizontal' ) ){
            $classes .= 'row ';
        }

        if( isset( $this->app[ 'former.form' ]->getAttributes()[ 'inputs-position' ] ) ){
            $classes .= $this->app['former.form']->getAttributes()[ 'inputs-position' ];
        }

        return $classes;
    }

    /**
     * Add actions block class
     *
     * @psalm-suppress UndefinedDocblockClass - Former Container type confusing psalm
     */
    #[\Override]
    public function getActionClasses(): ?string
    {
        if( $this->app[ 'former.form' ]->isOfType( 'horizontal' ) || $this->app[ 'former.form' ]->isOfType( 'inline' ) ) {
            $classes = 'mb-3';

            if( isset( $this->app[ 'former.form' ]->getAttributes()[ 'inputs-positions' ] ) ){
                $classes .= $this->app[ 'former.form' ]->getAttributes()[ 'inputs-positions' ];
            }

            if( isset( $this->app[ 'former.form' ]->getAttributes()[ 'action-buttons-custom-class' ] ) &&  $this->app[ 'former.form' ]->getAttributes()[ 'action-buttons-custom-class' ] === "grey-box" ){
                $classes .= " col-sm-12";
            } else{
                $classes .= " row";
            }
            return $classes;
        }
        return null;
    }

    /**
     * Wrap actions block with potential additional tags
     *
     * @param \Former\Form\Actions $actions
     *
     * @return string A wrapped actions block
     * @psalm-suppress UndefinedDocblockClass, ImplementedParamTypeMismatch, NullableReturnStatement, InvalidNullableReturnType
     *         Former/HtmlObject docblocks are wrong: missing Actions import in parent; Tag::__toString() says string|null but PHP guarantees string
     */
    #[\Override]
    public function wrapActions( $actions ): string
    {
        // For horizontal forms, we wrap the actions in a div
        if( $this->app[ 'former.form' ]->isOfType( 'horizontal' ) ) {
            $class = $this->app[ 'former.form' ]->getAttributes()[ 'action-buttons-custom-class' ] ?? "";

            if( $class === 'grey-box' ){
                return (string) Element::create('div', $actions )->addClass( 'ixp-form-actions' );
            }
            return (string) Element::create('div', $actions )->addClass( $this->fieldOffset.' '.$this->fieldWidth.' '.$class );
        }

        return (string) $actions;
    }
}