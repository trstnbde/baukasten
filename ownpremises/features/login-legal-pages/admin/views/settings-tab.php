<?php
/**
 * Login & Legal tab.
 *
 * @package OwnPremises\LoginLegalPages
 *
 * @var string[] $unreachable  Titles of selected pages visitors cannot open.
 * @var string   $slug         Configured login slug.
 * @var string   $login_url    Full login URL.
 * @var bool     $permalinks   Whether pretty permalinks are on.
 * @var string   $slug_taken   Title of a published post using the same slug.
 * @var int      $privacy_page ID of the privacy policy page, or 0.
 * @var array{enabled: bool, threshold: int, window: int, lockout: int} $rate_limit Rate limit settings.
 * @var array{enabled: bool, threshold: int, window: int, lockout: int} $postpass   Post password limit settings.
 */

namespace OwnPremises\LoginLegalPages;

defined( 'ABSPATH' ) || exit;

?>
<p class="ownpremises-intro">
	<?php
	esc_html_e(
		'The login screen links to your privacy policy, terms and imprint, and is served from a readable address. Its WordPress header and the link back to the site are removed.',
		'ownpremises'
	);
	?>
</p>

<?php if ( ! empty( $unreachable ) ) : ?>
	<div class="notice notice-warning inline">
		<p>
			<strong>
				<?php esc_html_e( 'Some selected pages are not reachable for logged-out visitors:', 'ownpremises' ); ?>
			</strong>
		</p>
		<ul class="ul-disc">
			<?php foreach ( $unreachable as $ownpremises_llp_title ) : ?>
				<li><?php echo esc_html( $ownpremises_llp_title ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p>
			<?php
			esc_html_e(
				'A visitor following one of those links from the login screen is sent straight back to the login form. Legal pages should normally be publicly visible.',
				'ownpremises'
			);
			?>
		</p>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>

	<h2><?php esc_html_e( 'Legal pages', 'ownpremises' ); ?></h2>

	<p>
		<?php
		esc_html_e( 'These pages are linked below the login form. A link only appears once a published page is selected.', 'ownpremises' );
		?>
	</p>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Privacy policy', 'ownpremises' ); ?>
				</th>
				<td>
					<p>
						<?php if ( $privacy_page > 0 ) : ?>
							<strong><?php echo esc_html( get_the_title( $privacy_page ) ); ?></strong>
						<?php else : ?>
							<em><?php esc_html_e( 'No page selected.', 'ownpremises' ); ?></em>
						<?php endif; ?>
					</p>
					<p class="description">
						<?php
						echo wp_kses(
							sprintf(
								/* translators: %s: link to the privacy settings screen. */
								__( 'WordPress stores this one itself, on <a href="%s">Settings &rsaquo; Privacy</a>. Shown as the first link.', 'ownpremises' ),
								esc_url( admin_url( 'options-privacy.php' ) )
							),
							array( 'a' => array( 'href' => array() ) )
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="<?php echo esc_attr( Legal_Pages::OPTION_TERMS ); ?>">
						<?php esc_html_e( 'Terms of service', 'ownpremises' ); ?>
					</label>
				</th>
				<td>
					<?php
					// wp_dropdown_pages() prints an escaped <select>; core calls it
					// the same way for the privacy policy picker.
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
					wp_dropdown_pages(
						array(
							'name'              => Legal_Pages::OPTION_TERMS,
							'id'                => Legal_Pages::OPTION_TERMS,
							'show_option_none'  => __( '&mdash; Select &mdash;', 'ownpremises' ),
							'option_none_value' => '0',
							'selected'          => Legal_Pages::get_page_id( Legal_Pages::OPTION_TERMS ),
							'post_status'       => array( 'draft', 'publish' ),
						)
					);
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
					<p class="description"><?php esc_html_e( 'Shown as the second link.', 'ownpremises' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="<?php echo esc_attr( Legal_Pages::OPTION_IMPRINT ); ?>">
						<?php esc_html_e( 'Imprint', 'ownpremises' ); ?>
					</label>
				</th>
				<td>
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
					wp_dropdown_pages(
						array(
							'name'              => Legal_Pages::OPTION_IMPRINT,
							'id'                => Legal_Pages::OPTION_IMPRINT,
							'show_option_none'  => __( '&mdash; Select &mdash;', 'ownpremises' ),
							'option_none_value' => '0',
							'selected'          => Legal_Pages::get_page_id( Legal_Pages::OPTION_IMPRINT ),
							'post_status'       => array( 'draft', 'publish' ),
						)
					);
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
					<p class="description"><?php esc_html_e( 'Shown as the third link.', 'ownpremises' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Login address', 'ownpremises' ); ?></h2>

	<?php if ( ! $permalinks ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: link to the permalink settings screen. */
						__( 'The login address needs pretty permalinks. Until they are switched on under <a href="%s">Settings &rsaquo; Permalinks</a>, the login screen stays on <code>wp-login.php</code>.', 'ownpremises' ),
						esc_url( admin_url( 'options-permalink.php' ) )
					),
					array(
						'a'    => array( 'href' => array() ),
						'code' => array(),
					)
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $slug_taken ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php
				printf(
					/* translators: %s: post title. */
					esc_html__( 'The content “%s” uses the same address and cannot be opened while the login screen answers there. Pick a different login address, or change that content\'s permalink.', 'ownpremises' ),
					esc_html( $slug_taken )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row">
					<label for="<?php echo esc_attr( Login_URL::OPTION_SLUG ); ?>">
						<?php esc_html_e( 'Login address', 'ownpremises' ); ?>
					</label>
				</th>
				<td>
					<code><?php echo esc_html( trailingslashit( home_url( '/' ) ) ); ?></code>
					<input
						type="text"
						class="regular-text code"
						id="<?php echo esc_attr( Login_URL::OPTION_SLUG ); ?>"
						name="<?php echo esc_attr( Login_URL::OPTION_SLUG ); ?>"
						value="<?php echo esc_attr( $slug ); ?>"
						placeholder="login"
					/>
					<code>/</code>

					<p class="description">
						<?php esc_html_e( 'Leave this empty to keep wp-login.php. An address that is already used by a page or another plugin is not accepted.', 'ownpremises' ); ?>
					</p>
					<?php if ( '' !== $login_url ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: the login URL. */
								esc_html__( 'Every login link and form now points at %s. Opening wp-login.php redirects there; it is not blocked, so nobody can be locked out.', 'ownpremises' ),
								esc_url( $login_url )
							);
							?>
						</p>
					<?php endif; ?>
					<p class="description">
						<?php esc_html_e( 'A readable address is not a security feature. The rate limit below is.', 'ownpremises' ); ?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Failed sign-ins', 'ownpremises' ); ?></h2>

	<?php if ( ( $rate_limit['enabled'] || $postpass['enabled'] ) && Rate_Limit::shares_proxy_address() ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<strong><?php esc_html_e( 'This site seems to be behind a proxy, and all visitors arrive with its address.', 'ownpremises' ); ?></strong>
				<?php esc_html_e( 'The limits below then count everybody together: a few failed attempts by one person lock out all, you included.', 'ownpremises' ); ?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: name of a filter hook. */
					esc_html__( 'Ask your host to pass on the visitor\'s address (mod_remoteip on Apache, real_ip on nginx), or set it with the filter %s. Until then, switch the limits off.', 'ownpremises' ),
					'<code>ownpremises/login/client_ip</code>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<p>
		<?php
		esc_html_e(
			'Counts failed sign-ins per IP address — on this login address, on wp-login.php, over XML-RPC and with application passwords alike — and refuses every attempt from that address for a while once the limit is reached, even with the correct password. Each further lockout within a day doubles the wait, up to 24 hours. Addresses are only stored hashed, and never per user name, so nobody can lock another user out.',
			'ownpremises'
		);
		?>
	</p>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Rate limit', 'ownpremises' ); ?></th>
				<td>
					<input type="hidden" name="rate_limit[enabled]" value="0" />
					<label for="ownpremises-llp-rate-limit-enabled">
						<input
							type="checkbox"
							id="ownpremises-llp-rate-limit-enabled"
							name="rate_limit[enabled]"
							value="1"
							<?php checked( $rate_limit['enabled'] ); ?>
						/>
						<?php esc_html_e( 'Lock out an address after repeated failed sign-ins', 'ownpremises' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-llp-rate-limit-threshold"><?php esc_html_e( 'Failed attempts', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						class="small-text"
						id="ownpremises-llp-rate-limit-threshold"
						name="rate_limit[threshold]"
						min="1"
						max="100"
						value="<?php echo esc_attr( (string) $rate_limit['threshold'] ); ?>"
					/>
					<?php esc_html_e( 'within', 'ownpremises' ); ?>
					<input
						type="number"
						class="small-text"
						id="ownpremises-llp-rate-limit-window"
						name="rate_limit[window]"
						min="1"
						max="1440"
						aria-label="<?php esc_attr_e( 'Window in minutes', 'ownpremises' ); ?>"
						value="<?php echo esc_attr( (string) $rate_limit['window'] ); ?>"
					/>
					<?php esc_html_e( 'minutes', 'ownpremises' ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-llp-rate-limit-lockout"><?php esc_html_e( 'First lockout', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						class="small-text"
						id="ownpremises-llp-rate-limit-lockout"
						name="rate_limit[lockout]"
						min="1"
						max="1440"
						value="<?php echo esc_attr( (string) $rate_limit['lockout'] ); ?>"
					/>
					<?php esc_html_e( 'minutes', 'ownpremises' ); ?>
					<p class="description">
						<?php esc_html_e( 'Password reset requests are limited as well, to three per address and hour.', 'ownpremises' ); ?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Passwords of protected pages', 'ownpremises' ); ?></h2>

	<p>
		<?php esc_html_e( 'A page or card protected with a password can be guessed at without limit, because WordPress checks the password only when the page is shown. This counts every password submitted per IP address, right or wrong, and answers with HTTP 429 once the limit is reached. Addresses are only stored hashed.', 'ownpremises' ); ?>
	</p>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Limit', 'ownpremises' ); ?></th>
				<td>
					<input type="hidden" name="postpass_limit[enabled]" value="0" />
					<label for="ownpremises-llp-postpass-enabled">
						<input type="checkbox" id="ownpremises-llp-postpass-enabled" name="postpass_limit[enabled]" value="1" <?php checked( $postpass['enabled'] ); ?> />
						<?php esc_html_e( 'Refuse further attempts from an address', 'ownpremises' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-llp-postpass-threshold"><?php esc_html_e( 'Attempts', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input type="number" class="small-text" id="ownpremises-llp-postpass-threshold" name="postpass_limit[threshold]" min="1" max="100" value="<?php echo esc_attr( (string) $postpass['threshold'] ); ?>" />
					<?php esc_html_e( 'within', 'ownpremises' ); ?>
					<input type="number" class="small-text" id="ownpremises-llp-postpass-window" name="postpass_limit[window]" min="1" max="1440" aria-label="<?php esc_attr_e( 'Window in minutes', 'ownpremises' ); ?>" value="<?php echo esc_attr( (string) $postpass['window'] ); ?>" />
					<?php esc_html_e( 'minutes', 'ownpremises' ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-llp-postpass-lockout"><?php esc_html_e( 'Lockout', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input type="number" class="small-text" id="ownpremises-llp-postpass-lockout" name="postpass_limit[lockout]" min="1" max="1440" value="<?php echo esc_attr( (string) $postpass['lockout'] ); ?>" />
					<?php esc_html_e( 'minutes', 'ownpremises' ); ?>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save settings', 'ownpremises' ) ); ?>
</form>
