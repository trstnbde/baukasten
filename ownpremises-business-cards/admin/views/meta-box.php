<?php
/**
 * One card meta box.
 *
 * Every box is this file with a different group; the schema decides which
 * control each field gets.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var string                              $group  Field group being rendered.
 * @var string[]                            $keys   Unprefixed field keys in this group.
 * @var array<string, string>               $labels Field key to label.
 * @var array<string, string>               $notes  Field key to description.
 * @var array<string, string>               $types  Field key to schema type.
 * @var array<string, string>               $values Stored values, keyed by field key.
 * @var string                              $intro  A word about the box, or an empty string.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

?>
<?php if ( '' !== $intro ) : ?>
	<p class="description"><?php echo esc_html( $intro ); ?></p>
<?php endif; ?>
<table class="form-table ownpremises-bc-fields ownpremises-bc-fields--<?php echo esc_attr( $group ); ?>" role="presentation">
	<tbody>
	<?php foreach ( $keys as $ownpremises_bc_key ) : ?>
		<?php
		$ownpremises_bc_type  = isset( $types[ $ownpremises_bc_key ] ) ? (string) $types[ $ownpremises_bc_key ] : 'text';
		$ownpremises_bc_name  = Fields::meta_key( $ownpremises_bc_key );
		$ownpremises_bc_value = isset( $values[ $ownpremises_bc_key ] ) ? $values[ $ownpremises_bc_key ] : '';
		$ownpremises_bc_label = isset( $labels[ $ownpremises_bc_key ] ) ? $labels[ $ownpremises_bc_key ] : $ownpremises_bc_key;
		$ownpremises_bc_note  = isset( $notes[ $ownpremises_bc_key ] ) ? $notes[ $ownpremises_bc_key ] : '';
		?>
		<tr>
			<th scope="row">
				<?php if ( 'layout' === $ownpremises_bc_type ) : ?>
					<span><?php echo esc_html( $ownpremises_bc_label ); ?></span>
				<?php elseif ( 'bool' === $ownpremises_bc_type ) : ?>
					<?php /* The checkbox carries its own label; a second one here just says it twice. */ ?>
				<?php else : ?>
					<label for="<?php echo esc_attr( $ownpremises_bc_name ); ?>"><?php echo esc_html( $ownpremises_bc_label ); ?></label>
				<?php endif; ?>
			</th>
			<td>
				<?php if ( 'layout' === $ownpremises_bc_type ) : ?>
					<?php
					$ownpremises_bc_choices = Skins::choices();
					$ownpremises_bc_current = isset( $ownpremises_bc_choices[ $ownpremises_bc_value ] )
						? $ownpremises_bc_value
						: Skins::DEFAULT_SKIN;
					?>
					<fieldset>
						<legend class="screen-reader-text"><?php echo esc_html( $ownpremises_bc_label ); ?></legend>
						<?php foreach ( $ownpremises_bc_choices as $ownpremises_bc_choice => $ownpremises_bc_choice_label ) : ?>
							<label class="ownpremises-bc-radio">
								<input
									type="radio"
									name="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
									value="<?php echo esc_attr( $ownpremises_bc_choice ); ?>"
									<?php checked( $ownpremises_bc_current, $ownpremises_bc_choice ); ?>
								/>
								<?php echo esc_html( $ownpremises_bc_choice_label ); ?>
							</label><br />
						<?php endforeach; ?>
					</fieldset>

				<?php elseif ( 'scheme' === $ownpremises_bc_type ) : ?>
					<?php
					$ownpremises_bc_schemes = array(
						'system' => __( 'Follow the reader', 'ownpremises-business-cards' ),
						'light'  => __( 'Always light', 'ownpremises-business-cards' ),
						'dark'   => __( 'Always dark', 'ownpremises-business-cards' ),
					);

					$ownpremises_bc_current = isset( $ownpremises_bc_schemes[ $ownpremises_bc_value ] )
						? $ownpremises_bc_value
						: Fields::DEFAULT_SCHEME;
					?>
					<select id="<?php echo esc_attr( $ownpremises_bc_name ); ?>" name="<?php echo esc_attr( $ownpremises_bc_name ); ?>">
						<?php foreach ( $ownpremises_bc_schemes as $ownpremises_bc_scheme => $ownpremises_bc_scheme_label ) : ?>
							<option value="<?php echo esc_attr( $ownpremises_bc_scheme ); ?>" <?php selected( $ownpremises_bc_current, $ownpremises_bc_scheme ); ?>>
								<?php echo esc_html( $ownpremises_bc_scheme_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

				<?php elseif ( 'page' === $ownpremises_bc_type ) : ?>
					<?php
					// wp_dropdown_pages() prints an escaped <select>; core calls it
					// the same way for the privacy policy picker, and so does the
					// Login & Legal tab.
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
					wp_dropdown_pages(
						array(
							'name'              => $ownpremises_bc_name,
							'id'                => $ownpremises_bc_name,
							'selected'          => absint( $ownpremises_bc_value ),
							'show_option_none'  => __( '— No page —', 'ownpremises-business-cards' ),
							'option_none_value' => '0',
							// Drafts are offered so a card can point at a page that
							// is not live yet; the footer will not print it until
							// it is.
							'post_status'       => array( 'publish', 'draft' ),
						)
					);
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
					?>

				<?php elseif ( 'bool' === $ownpremises_bc_type ) : ?>
					<label>
						<input
							type="checkbox"
							id="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
							name="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
							value="1"
							<?php checked( '1', $ownpremises_bc_value ); ?>
						/>
						<?php echo esc_html( $ownpremises_bc_label ); ?>
					</label>

				<?php elseif ( 'image' === $ownpremises_bc_type || 'file' === $ownpremises_bc_type ) : ?>
					<?php
					$ownpremises_bc_id      = absint( $ownpremises_bc_value );
					$ownpremises_bc_preview = '';

					if ( 0 < $ownpremises_bc_id ) {
						$ownpremises_bc_preview = 'image' === $ownpremises_bc_type
							? (string) wp_get_attachment_image( $ownpremises_bc_id, 'medium', false, array( 'alt' => '' ) )
							: esc_html( (string) get_the_title( $ownpremises_bc_id ) );
					}
					?>
					<?php
					// The Apple pass field takes exactly one media type, so the
					// library is filtered to it rather than offering every file
					// on the site and failing later.
					$ownpremises_bc_mime = 'wallet_apple_pass_id' === $ownpremises_bc_key ? Pass::MIME : '';
					?>
					<div
						class="ownpremises-bc-media"
						data-kind="<?php echo esc_attr( $ownpremises_bc_type ); ?>"
						<?php echo '' !== $ownpremises_bc_mime ? 'data-mime="' . esc_attr( $ownpremises_bc_mime ) . '"' : ''; ?>
					>
						<input
							type="hidden"
							id="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
							name="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
							value="<?php echo esc_attr( (string) $ownpremises_bc_id ); ?>"
							class="ownpremises-bc-media__value"
						/>
						<div class="ownpremises-bc-media__preview">
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output, and the file title branch is escaped above.
							echo $ownpremises_bc_preview;
							?>
						</div>
						<p>
							<button type="button" class="button ownpremises-bc-media__select">
								<?php echo 'image' === $ownpremises_bc_type ? esc_html__( 'Choose image', 'ownpremises-business-cards' ) : esc_html__( 'Choose file', 'ownpremises-business-cards' ); ?>
							</button>
							<button type="button" class="button-link ownpremises-bc-media__clear"<?php echo 0 < $ownpremises_bc_id ? '' : ' hidden'; ?>>
								<?php esc_html_e( 'Remove', 'ownpremises-business-cards' ); ?>
							</button>
						</p>
					</div>

				<?php elseif ( 'form' === $ownpremises_bc_type ) : ?>
					<?php if ( Forms::is_available() ) : ?>
						<select id="<?php echo esc_attr( $ownpremises_bc_name ); ?>" name="<?php echo esc_attr( $ownpremises_bc_name ); ?>">
							<option value="0"><?php esc_html_e( '— No form —', 'ownpremises-business-cards' ); ?></option>
							<?php foreach ( Forms::choices() as $ownpremises_bc_form_id => $ownpremises_bc_form_title ) : ?>
								<option value="<?php echo esc_attr( (string) $ownpremises_bc_form_id ); ?>" <?php selected( (string) $ownpremises_bc_form_id, $ownpremises_bc_value ); ?>>
									<?php echo esc_html( $ownpremises_bc_form_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'The form must contain an acceptance checkbox for the email consent, otherwise it cannot be submitted.', 'ownpremises-business-cards' ); ?>
						</p>
					<?php else : ?>
						<input type="hidden" name="<?php echo esc_attr( $ownpremises_bc_name ); ?>" value="<?php echo esc_attr( $ownpremises_bc_value ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Contact Form 7 is not active. Any form already chosen is kept and will come back when the plugin does.', 'ownpremises-business-cards' ); ?>
						</p>
					<?php endif; ?>

				<?php elseif ( 'html' === $ownpremises_bc_type || 'textarea' === $ownpremises_bc_type ) : ?>
					<textarea
						id="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
						name="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
						rows="5"
						class="large-text"
					><?php echo esc_textarea( $ownpremises_bc_value ); ?></textarea>

				<?php else : ?>
					<?php
					$ownpremises_bc_input = 'text';

					if ( 'email' === $ownpremises_bc_type ) {
						$ownpremises_bc_input = 'email';
					} elseif ( 'url' === $ownpremises_bc_type ) {
						$ownpremises_bc_input = 'url';
					} elseif ( 'tel' === $ownpremises_bc_type ) {
						$ownpremises_bc_input = 'tel';
					}
					?>
					<input
						type="<?php echo esc_attr( $ownpremises_bc_input ); ?>"
						id="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
						name="<?php echo esc_attr( $ownpremises_bc_name ); ?>"
						value="<?php echo esc_attr( $ownpremises_bc_value ); ?>"
						class="regular-text"
					/>
				<?php endif; ?>

				<?php if ( '' !== $ownpremises_bc_note ) : ?>
					<p class="description"><?php echo esc_html( $ownpremises_bc_note ); ?></p>
				<?php endif; ?>

			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
