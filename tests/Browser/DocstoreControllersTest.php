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

namespace Tests\Browser;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use IXP\Models\{
    DocstoreCustomerDirectory,
    DocstoreCustomerFile,
    DocstoreDirectory,
    DocstoreFile,
    DocstoreLog,
    User
};

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

/**
 * Test what needs a browser in the document store and the per-customer document store: the forms, menus and
 * pop-ups. The tests in tests/Docstore and tests/DocstoreCustomer check who can do what, and the downloads.
 *
 * Both stores have the same directories in the CI data: Folder 1 (ID 1), its Sub Folder 1 (2) and Folder 2 (3).
 */
class DocstoreControllersTest extends DuskTestCase
{
    use FillsForms;

    private const int CUSTOMER_ID = 5;

    private const string NAME        = 'Q&A "2026" <b>it\'s</b>';
    private const string DESCRIPTION = "Some **bold** text & \"quotes\"\n\n* a [link](https://www.example.com/)";

    /** @var list<string> */
    private array $uploads = [];

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // the web server uses the same directories: see TestingStorageServiceProvider
        Storage::fake( 'docstore' );
        Storage::fake( 'docstore_customers' );
    }

    #[\Override]
    protected function tearDown(): void
    {
        array_map( unlink( ... ), $this->uploads );

        parent::tearDown();
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function stores(): array
    {
        return [ 'document store' => [ false ], 'customer document store' => [ true ] ];
    }

    #[DataProvider( 'stores' )]
    public function testDirectoryForm( bool $forCustomer ): void
    {
        $class = $forCustomer ? DocstoreCustomerDirectory::class : DocstoreDirectory::class;

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $class ): void {
            $others = $this->storedRows( $class );

            // the new directory goes in the one that is open, unless another is chosen
            $browser->visit( $this->url( $forCustomer, 'dir@list', [ 'dir' => 1 ] ) )
                ->click( 'a[href*="/dir/create"]' )
                ->waitForText( 'Create Directory' );
            $this->assertFormShows( $browser, [ 'name' => '', 'parent_dir_id' => 1, 'description' => '' ] );

            // a refused form still has what was entered, including another directory than the one in the URL
            foreach( [ 3, '' ] as $parent ) {
                $this->fillForm( $browser, [ 'parent_dir_id' => $parent, 'description' => self::DESCRIPTION ] );
                $this->submitWithLongName( $browser, 'Create' );
                $this->assertFormShows( $browser, [ 'parent_dir_id' => $parent, 'description' => self::DESCRIPTION ] );
            }
            $this->assertSame( $others, $this->storedRows( $class ) );

            $this->fillForm( $browser, [ 'name' => self::NAME, 'parent_dir_id' => 1 ] );
            $this->assertPreview( $browser );
            $browser->press( 'Create' )
                ->waitForText( 'created.' );

            $dir   = $class::withoutGlobalScopes()->orderByDesc( 'id' )->firstOrFail();
            $saved = [ 'name' => self::NAME, 'parent_dir_id' => 1, 'description' => self::DESCRIPTION ];
            $this->assertStoredRow( $class, $dir->id, $forCustomer ? [ ...$saved, 'cust_id' => self::CUSTOMER_ID ] : $saved );
            $browser->assertSeeIn( '.docstore', self::NAME )
                ->assertSee( 'Some bold text & "quotes"' );

            // save it without changes
            $row  = $this->storedRows( $class )[ $dir->id ];
            $edit = $this->url( $forCustomer, 'dir@edit', [ 'dir' => $dir->id ] );
            $browser->visit( $this->url( $forCustomer, 'dir@list', [ 'dir' => 1 ] ) );
            $this->chooseFromMenu( $browser, $edit );
            $browser->waitForText( 'Edit Directory' );
            $this->assertFormShows( $browser, $saved );
            $this->save( $browser );
            $this->assertSame( $row, $this->storedRows( $class )[ $dir->id ] );

            // change everything, with the root directory as its parent
            $browser->visit( $edit );
            $this->fillForm( $browser, [ 'name' => 'Renamed', 'parent_dir_id' => '', 'description' => '' ] );
            $this->save( $browser );
            $this->assertStoredRow( $class, $dir->id, [ 'name' => 'Renamed', 'parent_dir_id' => '', 'description' => '' ] );

            // a refused form still has what was changed, and what was cleared
            foreach( [ [ 'parent_dir_id' => 3, 'description' => 'Changed' ], [ 'parent_dir_id' => '', 'description' => '' ] ] as $changed ) {
                $browser->visit( $edit );
                $this->fillForm( $browser, $changed );
                $this->submitWithLongName( $browser, 'Save' );
                $this->assertFormShows( $browser, $changed );
                $this->fillForm( $browser, [ 'name' => 'Corrected' ] );
                $this->save( $browser );
                $this->assertStoredRow( $class, $dir->id, [ ...$changed, 'name' => 'Corrected' ] );
            }

            // nothing else was changed
            $this->assertSame( $others, array_diff_key( $this->storedRows( $class ), [ $dir->id => true ] ) );
        } );
    }

    /**
     * A directory inside itself, or inside one of its own subdirectories, could never be opened again.
     */
    #[DataProvider( 'stores' )]
    public function testDirectoryCannotBeMovedIntoItself( bool $forCustomer ): void
    {
        $class = $forCustomer ? DocstoreCustomerDirectory::class : DocstoreDirectory::class;

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $class ): void {
            $rows = $this->storedRows( $class );

            $browser->visit( $this->url( $forCustomer, 'dir@edit', [ 'dir' => 1 ] ) )
                ->assertPresent( '#parent_dir_id option[value="1"]:disabled' )
                ->assertPresent( '#parent_dir_id option[value="3"]:enabled' );
            $this->fillForm( $browser, [ 'parent_dir_id' => 2 ] );
            $browser->press( 'Save' )
                ->waitForText( 'A directory cannot be moved into itself or one of its subdirectories.' );
            $this->assertSame( $rows, $this->storedRows( $class ) );
        } );
    }

    #[DataProvider( 'stores' )]
    public function testFileForm( bool $forCustomer ): void
    {
        $class  = $forCustomer ? DocstoreCustomerFile::class : DocstoreFile::class;
        $column = $forCustomer ? 'docstore_customer_directory_id' : 'docstore_directory_id';
        $disk   = Storage::disk( $forCustomer ? 'docstore_customers' : 'docstore' );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $class, $column, $disk ): void {
            $others = $this->storedRows( $class );

            $browser->visit( $this->url( $forCustomer, 'dir@list', [ 'dir' => 1 ] ) )
                ->click( 'a[href*="/file/upload"]' )
                ->waitForText( 'Upload File' );
            $this->assertFormShows( $browser, [
                'name' => '', 'sha256' => '', $column => 1, 'min_privs' => User::AUTH_SUPERUSER, 'description' => '',
            ] );

            // the name is filled in from the file, but only if there is none yet
            $browser->attach( 'uploadedFile', $this->upload( 'first.txt', 'First' ) );
            $this->assertFormShows( $browser, [ 'name' => 'first.txt' ] );
            $this->fillForm( $browser, [ 'name' => 'Q&A "1".txt' ] );
            $browser->attach( 'uploadedFile', $this->upload( 'second.txt', 'Second' ) );
            $this->assertFormShows( $browser, [ 'name' => 'Q&A "1".txt' ] );

            // a refused form still has everything but the file, which browsers do not allow
            $fields = [ 'name' => 'Q&A "1".txt', $column => 2, 'min_privs' => User::AUTH_CUSTUSER, 'description' => self::DESCRIPTION ];
            $this->fillForm( $browser, [ ...$fields, 'sha256' => str_repeat( '0', 64 ) ] );
            $this->assertPreview( $browser );
            $browser->press( 'Upload' )
                ->waitForText( 'checksum' )
                ->waitFor( '.invalid-feedback, .is-invalid' );
            $this->assertSame( $others, $this->storedRows( $class ) );
            $this->assertFormShows( $browser, [ ...$fields, 'sha256' => str_repeat( '0', 64 ) ] );

            $this->fillForm( $browser, [ 'sha256' => hash( 'sha256', 'Second' ) ] );
            $browser->attach( 'uploadedFile', $this->upload( 'second.txt', 'Second' ) )
                ->press( 'Upload' )
                ->waitForText( 'uploaded.' );
            $file  = $class::withoutGlobalScopes()->orderByDesc( 'id' )->firstOrFail();
            $saved = [ ...$fields, 'sha256' => hash( 'sha256', 'Second' ) ];
            $this->assertStoredRow( $class, $file->id, $forCustomer ? [ ...$saved, 'cust_id' => self::CUSTOMER_ID ] : $saved );
            $this->assertSame( 'Second', $disk->get( $file->path ) );

            // save it without changes
            $row  = $this->storedRows( $class )[ $file->id ];
            $edit = $this->url( $forCustomer, 'file@edit', [ 'file' => $file->id ] );
            $this->chooseFromMenu( $browser, $edit );
            $browser->waitForText( 'Edit' )
                ->assertDisabled( 'sha256' );
            $this->assertFormShows( $browser, $saved );
            $this->save( $browser );
            $this->assertSame( $row, $this->storedRows( $class )[ $file->id ] );

            // a refused form still has what was cleared
            $browser->visit( $edit );
            $this->fillForm( $browser, [ $column => '', 'description' => '' ] );
            $this->submitWithLongName( $browser, 'Save' );
            $this->assertFormShows( $browser, [ $column => '', 'description' => '' ] );
            $this->assertSame( $row, $this->storedRows( $class )[ $file->id ] );

            // change everything but the file, with the root directory as its directory
            $changed = [ 'name' => 'renamed.md', $column => '', 'min_privs' => User::AUTH_CUSTADMIN, 'description' => '' ];
            $browser->visit( $edit );
            $this->fillForm( $browser, $changed );
            $this->save( $browser );
            $this->assertStoredRow( $class, $file->id, [ ...$saved, ...$changed, 'path' => $file->path ] );

            // replace only the file, for which the old checksum has to go
            $browser->visit( $edit )
                ->attach( 'uploadedFile', $this->upload( 'third.txt', 'Third' ) )
                ->assertEnabled( 'sha256' );
            $this->assertFormShows( $browser, [ ...$changed, 'sha256' => '' ] );
            $this->save( $browser );
            $this->assertStoredRow( $class, $file->id, [ ...$changed, 'sha256' => hash( 'sha256', 'Third' ) ] );
            $this->assertSame( 'Third', $disk->get( $class::withoutGlobalScopes()->findOrFail( $file->id )->path ) );
            $disk->assertMissing( $file->path );

            $this->assertSame( $others, array_diff_key( $this->storedRows( $class ), [ $file->id => true ] ) );
        } );
    }

    /**
     * Download logs are only purged if the checkbox is ticked. The customer document store has no such logs.
     */
    public function testPurgeLogs(): void
    {
        $file = $this->file( false, 'notes.txt' );
        foreach( [ $file->id, 1 ] as $id ) {
            DocstoreLog::create( [ 'docstore_file_id' => $id, 'downloaded_by' => 1 ] );
        }

        $this->browseAs( 'travis', function( Browser $browser ) use ( $file ): void {
            $edit = $this->url( false, 'file@edit', [ 'file' => $file->id ] );

            $browser->visit( $edit );
            $this->assertFormShows( $browser, [ 'purgeLogs' => false ] );
            $this->save( $browser );
            $this->assertSame( 1, $file->logs()->count() );

            $browser->visit( $edit );
            $this->fillForm( $browser, [ 'purgeLogs' => true ] );
            $this->save( $browser );
            $this->assertSame( [ 1 ], DocstoreLog::pluck( 'docstore_file_id' )->all() );
        } );
    }

    #[DataProvider( 'stores' )]
    public function testFileMenu( bool $forCustomer ): void
    {
        $file = $this->file( $forCustomer, 'notes.md' );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $file ): void {
            $list   = $this->url( $forCustomer, 'dir@list', [ 'dir' => 1 ] );
            $view   = $this->url( $forCustomer, 'file@view', [ 'file' => $file->id ] );
            $info   = route( $forCustomer ? 'docstore-c-file-api@info' : 'docstore-file-api@info', $file->id );
            $delete = route( $forCustomer ? 'docstore-c-file@delete' : 'docstore-file@delete', $file->id );

            // the description is the tooltip, including any links in it
            $browser->visit( $list )
                ->mouseover( "a[href=\"{$view}\"]" )
                ->waitForTextIn( '.tooltip', 'Some bold text & "quotes"' )
                ->assertSeeIn( '.tooltip strong', 'bold' )
                ->assertSeeIn( '.tooltip a', 'link' )
                ->click( "a[href=\"{$view}\"]" )
                ->waitForText( 'Viewing File: notes.md' )
                ->assertSeeIn( 'strong', 'contents' );

            // metadata
            $browser->visit( $list );
            $this->chooseFromMenu( $browser, $info );
            $this->waitForDialog( $browser );
            $browser->waitForTextIn( self::DIALOG, 'Metadata for notes.md' )
                ->assertSeeIn( self::DIALOG . ' [data-field="created_by"]', 'travis' )
                ->assertSeeIn( self::DIALOG . ' [data-field="dspath"]', $file->path )
                ->assertSeeIn( self::DIALOG . ' [data-field="size"]', (string) strlen( 'Some **contents**' ) );
            if( $forCustomer ) {
                $browser->assertSeeIn( self::DIALOG . ' [data-field="customer"]', $file->customer->name );
            }

            // checksum
            $browser->visit( $list )
                ->click( "tr:has( a[href=\"{$delete}\"] ) .dropdown button" )
                ->waitForLink( 'Show SHA256' )
                ->clickLink( 'Show SHA256' );
            $this->waitForDialog( $browser );
            $browser->assertSeeIn( self::DIALOG . ' pre', $file->sha256 );

            // logs of downloads: the file was viewed once above
            if( !$forCustomer ) {
                $browser->visit( $list );
                $this->chooseFromMenu( $browser, route( 'docstore-log@unique-list', $file->id ) );
                $browser->waitForText( 'Unique Downloads for: notes.md' )
                    ->waitForTextIn( '#table-logs', 'travis' )
                    ->clickLink( 'All Downloads' )
                    ->waitForText( 'All Downloads for: notes.md' )
                    ->waitForTextIn( '#table-logs', 'travis' );
            }

            // delete it
            $rows = $this->storedRows( $file::class );
            $browser->visit( $list );
            $this->chooseFromMenu( $browser, $delete );
            $this->waitForDialog( $browser );
            $browser->assertSeeIn( self::DIALOG, 'Do you really want to delete this file?' )
                ->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
            $this->assertSame( $rows, $this->storedRows( $file::class ) );
            $this->chooseFromMenu( $browser, $delete );
            $this->waitForDialog( $browser );
            $browser->press( 'Delete' )
                ->waitForText( 'deleted.' );
            unset( $rows[ $file->id ] );
            $this->assertSame( $rows, $this->storedRows( $file::class ) );
            Storage::disk( $file->disk )->assertMissing( $file->path );
        } );
    }

    /**
     * The pop-up says so if the user who uploaded the file has been deleted, and changes nothing else on the page.
     */
    #[DataProvider( 'stores' )]
    public function testMetadataOfFileFromDeletedUser( bool $forCustomer ): void
    {
        $file = $this->file( $forCustomer, 'notes.md' );
        $file->forceFill( [ 'created_by' => null ] )->save();
        $directory = $forCustomer ? DocstoreCustomerDirectory::class : DocstoreDirectory::class;
        $directory::withoutGlobalScopes()->whereKey( 1 )->update( [ 'description' => 'Some *emphasised* text' ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $file ): void {
            $browser->visit( $this->url( $forCustomer, 'dir@list', [ 'dir' => 1 ] ) );
            $this->chooseFromMenu( $browser, route( $forCustomer ? 'docstore-c-file-api@info' : 'docstore-file-api@info', $file->id ) );
            $browser->waitForTextIn( self::DIALOG, 'Metadata for notes.md' )
                ->assertSeeIn( self::DIALOG . ' [data-field="created_by"]', 'User no longer exists in database.' )
                ->assertSee( 'Some emphasised text' );
        } );
    }

    #[DataProvider( 'stores' )]
    public function testDeleteDirectory( bool $forCustomer ): void
    {
        $file  = $this->file( $forCustomer, 'notes.md', 2 );
        $class = $forCustomer ? DocstoreCustomerDirectory::class : DocstoreDirectory::class;

        $this->browseAs( 'travis', function( Browser $browser ) use ( $forCustomer, $file, $class ): void {
            $delete = route( $forCustomer ? 'docstore-c-dir@delete' : 'docstore-dir@delete', 1 );

            $browser->visit( $this->url( $forCustomer, 'dir@list' ) );
            $this->chooseFromMenu( $browser, $delete );
            $this->waitForDialog( $browser );
            $browser->assertSeeIn( self::DIALOG, 'All subdirectories and all files within those directories will also be deleted!' )
                ->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
            $this->assertCount( 3, $this->storedRows( $class ) );

            $this->chooseFromMenu( $browser, $delete );
            $this->waitForDialog( $browser );
            $browser->press( 'Delete' )
                ->waitForText( 'deleted.' )
                ->assertSeeIn( '.docstore', 'Folder 2' )
                ->assertDontSeeIn( '.docstore', 'Folder 1' );
            $this->assertSame( [ 3 ], array_keys( $this->storedRows( $class ) ) );
            $this->assertSame( [], $this->storedRows( $file::class ) );
            Storage::disk( $file->disk )->assertMissing( $file->path );
        } );
    }

    /**
     * All documents of one customer can be deleted from the list of customers.
     */
    public function testPurgeCustomer(): void
    {
        $file        = $this->file( true, 'notes.md', 2 );
        $other       = $this->file( true, 'other.md', null, 2 );
        $directories = $this->storedRows( DocstoreCustomerDirectory::class );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $file, $other, $directories ): void {
            $purge = route( 'docstore-c-dir@delete-for-customer', self::CUSTOMER_ID );

            $browser->visit( route( 'docstore-c-dir@customers' ) )
                ->assertSeeIn( '.docstore', $file->customer->name )
                ->assertSeeIn( '.docstore', $other->customer->name );
            $this->chooseFromMenu( $browser, $purge );
            $this->waitForDialog( $browser );
            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
            $this->assertSame( $directories, $this->storedRows( DocstoreCustomerDirectory::class ) );

            $this->chooseFromMenu( $browser, $purge );
            $this->waitForDialog( $browser );
            $browser->press( 'Delete' )
                ->waitForText( 'purged.' )
                ->assertDontSeeIn( '.docstore', $file->customer->name )
                ->assertSeeIn( '.docstore', $other->customer->name );
            $this->assertSame( [], $this->storedRows( DocstoreCustomerDirectory::class ) );
            $this->assertSame( [ $other->id ], array_keys( $this->storedRows( DocstoreCustomerFile::class ) ) );
            Storage::disk( 'docstore_customers' )->assertMissing( $file->path );
            Storage::disk( 'docstore_customers' )->assertExists( $other->path );
        } );
    }

    /**
     * All rows of a model. The customer document store hides them from anyone who is not logged in, as this test is.
     *
     * @param class-string<Model> $class
     * @return array<int, array<string, mixed>>
     */
    private function storedRows( string $class ): array
    {
        return $class::withoutGlobalScopes()->orderBy( 'id' )->get()
            ->mapWithKeys( fn( Model $model ): array => [ $model->getKey() => $this->rowWithoutTimestamp( $model ) ] )
            ->all();
    }

    /**
     * @param class-string<Model>       $class
     * @param array<string, string|int> $fields
     */
    private function assertStoredRow( string $class, int $id, array $fields ): void
    {
        $this->assertRowMatches( $fields, $class::withoutGlobalScopes()->findOrFail( $id ) );
    }

    /**
     * @param array<string, int> $parameters
     */
    private function url( bool $forCustomer, string $route, array $parameters = [] ): string
    {
        return $forCustomer
            ? route( "docstore-c-{$route}", [ 'cust' => self::CUSTOMER_ID, ...$parameters ] )
            : route( "docstore-{$route}", $parameters );
    }

    private function file( bool $forCustomer, string $name, ?int $directory = 1, int $customerId = self::CUSTOMER_ID ): DocstoreFile|DocstoreCustomerFile
    {
        $file = $forCustomer ? new DocstoreCustomerFile : new DocstoreFile;
        $file->forceFill( [
            'name'              => $name,
            'description'       => self::DESCRIPTION,
            'disk'              => $forCustomer ? 'docstore_customers' : 'docstore',
            'path'              => $forCustomer ? "{$customerId}/{$name}" : $name,
            'sha256'            => hash( 'sha256', 'Some **contents**' ),
            'min_privs'         => User::AUTH_SUPERUSER,
            'created_by'        => 1,
            'file_last_updated' => now(),
            ...( $forCustomer
                ? [ 'cust_id' => $customerId, 'docstore_customer_directory_id' => $directory ]
                : [ 'docstore_directory_id' => $directory ] ),
        ] )->save();
        Storage::disk( $file->disk )->put( $file->path, 'Some **contents**' );

        return $file;
    }

    /**
     * Create a file to upload.
     */
    private function upload( string $name, string $contents ): string
    {
        $path = sys_get_temp_dir() . '/' . $name;
        file_put_contents( $path, $contents );
        $this->uploads[ $name ] = $path;

        return $path;
    }

    /**
     * Open the menu of the row that has this link, and click on it.
     */
    private function chooseFromMenu( Browser $browser, string $url ): void
    {
        $link = "a.dropdown-item[href=\"{$url}\"]";
        $browser->click( "tr:has( {$link} ) .dropdown button" )
            ->waitFor( $link )
            ->click( $link );
    }

    /**
     * Submit a form that the server refuses. The browser does not let anyone type a name this long.
     */
    private function submitWithLongName( Browser $browser, string $button ): void
    {
        $name = str_repeat( 'a', 101 );
        $browser->waitForReload( fn( Browser $browser ) => $browser->value( '#name', $name )->press( $button ) )
            ->assertSee( 'must not be greater than 100 characters' );
        $this->assertFormShows( $browser, [ 'name' => $name ] );
    }

    private function save( Browser $browser ): void
    {
        $browser->press( 'Save' )
            ->waitForText( 'updated.' );
    }

    /**
     * Check the preview of self::DESCRIPTION, and go back to its text.
     */
    private function assertPreview( Browser $browser ): void
    {
        $browser->click( '.tab-link-preview-note' )
            ->waitForTextIn( '.well-preview strong', 'bold' )
            ->assertSeeIn( '.well-preview li a', 'link' )
            ->click( '.tab-link-body-note' )
            ->waitFor( '#description' );
    }

    /**
     * A file can be dropped on the form, or chosen with the button beside that.
     */
    public function testDropAFile(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $drop = fn( string $on, string ...$names ): array => $browser->script( '
                const files = new DataTransfer();
                ' . json_encode( $names ) . '.forEach( name => files.items.add( new File( [ "Dropped" ], name, { type: "text/plain" } ) ) );
                const event = new DragEvent( "drop", { dataTransfer: files, bubbles: true, cancelable: true } );
                document.querySelector( "' . $on . '" ).dispatchEvent( event );
                return event.defaultPrevented;' );

            $browser->visit( $this->url( false, 'dir@list', [ 'dir' => 1 ] ) )
                ->click( 'a[href*="/file/upload"]' )
                ->waitFor( '.droppable' )
                ->assertSeeIn( '.droppable', 'Drop a file here, or' )
                ->assertSeeIn( '.droppable', 'max size' )
                ->assertMissing( '.ixp-chosen-file' );

            // without a file, the form is refused and says why beside it
            $this->fillForm( $browser, [ 'name' => 'no-file.txt' ] );
            $browser->press( 'Upload' )->waitFor( '.droppable.is-invalid' )->assertVisible( '.droppable.is-invalid ~ .invalid-feedback' );
            $this->fillForm( $browser, [ 'name' => '' ] );

            // beside it, a file does not replace the page
            $this->assertSame( [ true ], $drop( '#name', 'beside.txt' ) );
            $browser->assertMissing( '.ixp-chosen-file' );

            // only one file can be sent
            $drop( '.droppable', 'dropped.txt', 'another.txt' );
            $browser->waitForTextIn( '.ixp-chosen-file', 'dropped.txt' )
                ->assertDontSeeIn( '.ixp-chosen-file', 'another.txt' )
                ->assertInputValue( 'name', 'dropped.txt' )
                ->assertMissing( '.droppable.is-invalid' )
                ->press( 'Upload' )
                ->waitForText( 'uploaded.' );

            $file = DocstoreFile::withoutGlobalScopes()->orderByDesc( 'id' )->firstOrFail();
            $this->assertSame( 'dropped.txt', $file->name );
            $this->assertSame( 'Dropped', Storage::disk( 'docstore' )->get( $file->path ) );
        } );
    }
}
