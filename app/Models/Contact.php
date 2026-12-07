<?php

namespace IXP\Models;

/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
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

use Illuminate\Database\Eloquent\{
    Builder,
    Model,
    Relations\BelongsTo,
    Relations\BelongsToMany
};

use IXP\Traits\Observable;

/**
 * IXP\Models\Contact
 *
 * @property int $id
 * @property int|null $custid
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $mobile
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $lastupdatedby
 * @property string|null $creator
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property string|null $position
 * @property string|null $notes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\ContactGroup> $contactGroups
 * @property-read int|null $contact_groups_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\ContactGroup> $contactGroupsAll
 * @property-read int|null $contact_groups_all_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \IXP\Models\ContactGroup> $contactRoles
 * @property-read int|null $contact_roles_count
 * @property-read \IXP\Models\Customer|null $customer
 * @method static Builder<static>|Contact newModelQuery()
 * @method static Builder<static>|Contact newQuery()
 * @method static Builder<static>|Contact query()
 * @method static Builder<static>|Contact whereCreatedAt($value)
 * @method static Builder<static>|Contact whereCreator($value)
 * @method static Builder<static>|Contact whereCustid($value)
 * @method static Builder<static>|Contact whereEmail($value)
 * @method static Builder<static>|Contact whereId($value)
 * @method static Builder<static>|Contact whereLastupdatedby($value)
 * @method static Builder<static>|Contact whereMobile($value)
 * @method static Builder<static>|Contact whereName($value)
 * @method static Builder<static>|Contact whereNotes($value)
 * @method static Builder<static>|Contact wherePhone($value)
 * @method static Builder<static>|Contact wherePosition($value)
 * @method static Builder<static>|Contact whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class Contact extends Model
{
    use Observable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'contact';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'mobile',
        'lastupdatedby',
        'creator',
        'position',
        'notes',
    ];

    /**
     * Get the contact groups that are type role for the contact
     *
     */
    public function contactRoles(): BelongsToMany
    {
        // NOTE: this became whereType to work around https://github.com/vimeo/psalm/issues/16137
        return $this->belongsToMany(ContactGroup::class, 'contact_to_group', 'contact_id' )
            ->whereType( ContactGroup::TYPE_ROLE )
            ->orderBy( 'name' )
            ->withTimestamps()
        ;
    }

    /**
     * Get the contact groups that are not type role for the contact
     *
     * @return BelongsToMany<ContactGroup, self>
     */
    public function contactGroups(): BelongsToMany
    {
        // @todo: this is only whereNotIn to work around https://github.com/vimeo/psalm/issues/16137
        // revert to where after it's fixed
        return $this->belongsToMany(ContactGroup::class, 'contact_to_group', 'contact_id' )
            ->whereNotIn( 'type', [ ContactGroup::TYPE_ROLE ] )
            ->orderBy( 'name' )
            ->withTimestamps();
    }

    /**
     * Get all the contact groups for the contact
     *
     * @return BelongsToMany<ContactGroup, self>
     */
    public function contactGroupsAll(): BelongsToMany
    {
        return $this->belongsToMany(ContactGroup::class, 'contact_to_group', 'contact_id' )
            ->orderBy( 'name' );
    }

    /**
     * Get the customer that own the contact
     *
     * @return BelongsTo<Customer, self>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'custid' );
    }

    /**
     * String to describe the model being updated / deleted / created
     *
     * @param Model $model
     *
     * @return string
     */
    public static function logSubject( Model $model ): string
    {
        return sprintf(
            "Contact [id:%d] belonging to %s [id:%d] '%s'",
            $model->id,
            config( 'ixp_fe.lang.customer.one' ),
            $model->customer->id,
            $model->customer->shortname
        );
    }
}