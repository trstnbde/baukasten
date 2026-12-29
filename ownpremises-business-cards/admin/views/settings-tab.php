<?php
/**
 * Business Cards tab.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var string                $base       The base segment cards are served from.
 * @var bool                  $pretty     Whether the site serves pretty permalinks.
 * @var int                   $published  Number of published cards.
 * @var int                   $drafts     Number of draft cards.
 * @var bool                  $has_cf7    Whether Contact Form 7 is active.
 * @var int                   $form_id    Id of the form this plugin created, or 0.
 * @var bool                  $site_legal Whether Login Legal Pages supplies the legal links.
 * @var array<string, string> $skins      Skin id to label.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

?>
<p class="ownpremises-intro">
	<?php esc_html_e( 'A business card is a post. It has no content, only fields, and it is served on its own short URL with none of the theme attached.', 'ownpremises-business-cards' ); ?>
</p>

<h2><?php esc_html_e( 'Where cards live', 'ownpremises-business-cards' ); ?></h2>

<table class="widefat striped">
	<caption class="screen-reader-text"><?php esc_html_e( 'Business card overview', 'ownpremises-business-cards' ); ?></caption>
	<tbody>
		<tr>
			<th scope="row"><?php esc_html_e( 'Card address', 'ownpremises-business-cards' ); ?></th>
			<td>
				<?php if ( $pretty ) : ?>
					<code><?php echo esc_html( home_url( '/' . $base . '/' ) ); ?></code>
					<?php
					printf(
						' <a href="%s">%s</a>',
						esc_url( admin_url( 'options-permalink.php' ) ),
						esc_html__( 'Change the base', 'ownpremises-business-cards' )
					);
					?>
				<?php else : ?>
					<code><?php echo esc_html( home_url( '/?ownpremises_card=' ) ); ?></code>
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to the Permalinks screen. */
							esc_html__( 'This site uses plain permalinks, so cards have no short address. Choose a permalink structure on %s to give them one.', 'ownpremises-business-cards' ),
							sprintf(
								'<a href="%s">%s</a>',
								esc_url( admin_url( 'options-permalink.php' ) ),
								esc_html__( 'Settings, Permalinks', 'ownpremises-business-cards' )
							)
						);
						?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Cards', 'ownpremises-business-cards' ); ?></th>
			<td>
				<?php
				printf(
					/* translators: 1: number of published cards. 2: number of drafts. */
					esc_html__( '%1$s published, %2$s draft.', 'ownpremises-business-cards' ),
					esc_html( number_format_i18n( $published ) ),
					esc_html( number_format_i18n( $drafts ) )
				);
				?>
				<?php
				printf(
					' <a href="%s">%s</a>',
					esc_url( admin_url( 'edit.php?post_type=' . Post_Type::POST_TYPE ) ),
					esc_html__( 'All cards', 'ownpremises-business-cards' )
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Designs', 'ownpremises-business-cards' ); ?></th>
			<td>
				<?php echo esc_html( implode( ', ', $skins ) ); ?>
				<p class="description">
					<?php esc_html_e( 'One layout in three looks. The design is chosen per card, together with whether it follows the visitor\'s light or dark setting.', 'ownpremises-business-cards' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Legal links', 'ownpremises-business-cards' ); ?></th>
			<td>
				<?php if ( $site_legal ) : ?>
					<?php esc_html_e( 'Taken from Login Legal Pages in OwnPremises, so every card shows the same imprint, privacy policy and terms.', 'ownpremises-business-cards' ); ?>
					<?php if ( class_exists( '\OwnPremises\Admin' ) ) : ?>
						<?php
						printf(
							' <a href="%s">%s</a>',
							esc_url( \OwnPremises\Admin::page_url( 'login-legal-pages' ) ),
							esc_html__( 'Change them', 'ownpremises-business-cards' )
						);
						?>
					<?php endif; ?>
				<?php else : ?>
					<?php esc_html_e( 'Chosen per card, from the site\'s pages. Update OwnPremises - Privacy and Business Tools to set them once for the whole site instead.', 'ownpremises-business-cards' ); ?>
				<?php endif; ?>
			</td>
		</tr>
	</tbody>
</table>

<h2><?php esc_html_e( 'Contact form', 'ownpremises-business-cards' ); ?></h2>

<?php if ( ! $has_cf7 ) : ?>
	<p><?php esc_html_e( 'Contact Form 7 is not active. Every other part of a card works without it; only the contact form field is hidden.', 'ownpremises-business-cards' ); ?></p>
<?php elseif ( 0 < $form_id ) : ?>
	<p>
		<?php esc_html_e( 'The card contact form exists.', 'ownpremises-business-cards' ); ?>
		<a href="<?php echo esc_url( (string) get_edit_post_link( $form_id, 'raw' ) ); ?>">
			<?php esc_html_e( 'Edit it', 'ownpremises-business-cards' ); ?>
		</a>
	</p>

	<form
		method="post"
		action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		data-ownpremises-confirm="<?php echo esc_attr( __( 'This replaces the form, its mail settings and its additional settings with the current template. Changes you made to the form by hand are lost. Continue?', 'ownpremises-business-cards' ) ); ?>"
	>
		<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_REAPPLY_FORM ); ?>" />
		<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
		<?php submit_button( __( 'Apply the template again', 'ownpremises-business-cards' ), 'secondary', 'submit', false ); ?>
		<p class="description">
			<?php esc_html_e( 'For a form created by an earlier version: sends mail to the address of the card it was sent from, from the site\'s administration address. That address should belong to this site\'s domain, or mail may be rejected as spam.', 'ownpremises-business-cards' ); ?>
		</p>
	</form>
<?php else : ?>
	<p>
		<?php esc_html_e( 'A form with a name, an email address, a message and a consent checkbox that links the card\'s own privacy policy and terms. It is created once and can be edited afterwards like any other form.', 'ownpremises-business-cards' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_CREATE_FORM ); ?>" />
		<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
		<?php submit_button( __( 'Create the contact form', 'ownpremises-business-cards' ), 'secondary', 'submit', false ); ?>
	</form>
<?php endif; ?>

<h2><?php esc_html_e( 'What a card address looks like', 'ownpremises-business-cards' ); ?></h2>

<p>
	<?php esc_html_e( 'Each card gets eight random characters instead of a readable slug, assigned once and never changed, so a card cannot be found by guessing a name and a printed QR code keeps working.', 'ownpremises-business-cards' ); ?>
</p>

<p class="description">
	<?php esc_html_e( 'Cards are deliberately outside Content Visibility: a card is a link you hand to someone who is not logged in.', 'ownpremises-business-cards' ); ?>
</p>
