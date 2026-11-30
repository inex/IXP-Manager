<?php use Illuminate\Support\Js;

$this->layout( 'layouts/ixpv4' ) ?>

<?php $this->section( 'page-header-preamble' ) ?>
    Password Reset
<?php $this->append() ?>

<?php $this->section( 'content' ) ?>
    <div class="row">
        <div class="col-lg-12">
            <?= $t->alerts() ?>
            <div class="tw:text-center tw:my-6">
                <?php if( config( "identity.biglogo" ) ) :?>
                    <img alt="IXP Manager Logo" class="tw:inline img-fluid tw:w-full tw:max-w-sm tw:mx-auto" src="<?= $t->ee( config( "identity.biglogo" ), "attr" ) ?>" />
                <?php else: ?>
                    <h2>
                        <?= __( '[Your Logo Here]' ) ?>
                    </h2>
                    <div>
                        Configure <code>IDENTITY_BIGLOGO</code> in <code>.env</code>.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row">
         <div class="col-12">
             <div class="tw:w-full tw:max-w-sm tw:mx-auto">
                 <?= Former::open()->method( 'POST' )
                     ->action( route( 'reset-password@reset' ) )
                     ->class( "tw:bg-white tw:shadow-md tw:rounded-sm tw:px-8 tw:pt-6 tw:pb-8 tw:mb-6" )
                 ?>

                 <p class="tw:mb-6 tw:text-grey-dark tw:font-bold">
                     <?= __( 'Please enter your username, the token that was emailed to you and a new password below.' ) ?>
                 </p>

                 <div class="tw:mb-6">
                     <label class="control-label" for="username">
                         <?= __( 'Username' ) ?>
                     </label>

                     <input name="username" class="form-control" id="username" type="text" placeholder="<?= __( 'Username' ) ?>" value="<?= $t->username ? $t->ee( $t->username ) : $t->ee( old('username') ) ?>">
                     <?php foreach( $t->errors->get( 'username' ) as $err ): ?>
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2"><?= $t->ee( $err ) ?></p>
                     <?php endforeach; ?>
                 </div>

                 <div class="tw:mb-6">
                     <label class="control-label" for="token">
                         <?= __( 'Token' ) ?>
                     </label>
                     <input name="token" class="form-control" id="token" type="text" placeholder="" value="<?= $t->token ? $t->ee( $t->token ) : $t->ee( old('token') ) ?>">
                     <?php foreach( $t->errors->get( 'token' ) as $err ): ?>
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2"><?= $t->ee( $err ) ?></p>
                     <?php endforeach; ?>
                 </div>

                 <div class="tw:mb-6">
                     <label class="control-label" for="password">
                         <?= __( 'Password' ) ?>
                     </label>
                     <input name="password" class="form-control" id="password" type="password" autofocus placeholder="******************">
                     <?php foreach( $t->errors->get( 'password' ) as $err ): ?>
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2"><?= $t->ee( $err ) ?></p>
                     <?php endforeach; ?>
                 </div>

                 <div class="tw:mb-6">
                     <label class="control-label" for="password_confirmation">
                         <?= __( 'Confirm Password' ) ?>
                     </label>
                     <input name="password_confirmation" class="form-control" id="password_confirmation" type="password" placeholder="******************">
                     <?php foreach( $t->errors->get( 'password_confirmation' ) as $err ): ?>
                         <p class="tw:text-red-500 tw:text-xs tw:italic tw:mt-2"><?= $t->ee( $err ) ?></p>
                     <?php endforeach; ?>
                 </div>

                 <div class="tw:flex tw:items-center tw:justify-between">
                     <a href="<?= route( "login@login" ) ?>">
                         <?= __( 'Return to Login' ) ?>
                     </a>
                     <button class="btn btn-primary" type="submit">
                         <?= __( 'Reset' ) ?>
                     </button>
                 </div>

                 <hr>

                 <div>
                     <a class="btn-password-policy" href="#" data-policy="<?= $t->ee( Js::encode( $t->policy ), "attr" ) ?>"><?= __( 'Show password policy' ) ?></a>
                 </div>
            </div>
            <?= Former::close() ?>
        </div>
    </div>
<?php $this->append() ?>

<?php $this->section( 'scripts' ) ?>
<?= $t->insert( 'auth/js/show-password-policy' ); ?>
<?php $this->append() ?>
