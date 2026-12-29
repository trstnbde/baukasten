<?php
/**
 * Consent tab.
 *
 * @package OwnPremises\ConsentBlockingEngine
 *
 * @var array<string, mixed>                                                    $settings   Current settings.
 * @var array<string, array{label: string, description: string, required: bool}> $categories Category definitions.
 * @var array<string, string>                                                   $map        Handle to category.
 * @var array<string, array{type: string, host: string}>                        $handles    Handles seen on the front end.
 * @var int                                                                     $log_count  Rows in the consent log.
 * @var array<int, array{label: string, changed: bool, detail: string}>         $report     Last hardening report, possibly empty.
 * @var int                                                                     $scan_until End of a running asset scan, 0 if none.
 */

namespace OwnPremises\ConsentBlockingEngine;

defined( 'ABSPATH' ) || exit;

$ownpremises_cbe_optional = Categories::optional_slugs();

// Third-party assets first: they are the ones that need a decision, and a
// site can easily print forty first-party block stylesheets around them.
uksort(
	$handles,
	static function ( string $a, string $b ) use ( $handles ): int {
		$a_host = (string) ( $handles[ $a ]['host'] ?? '' );
		$b_host = (string) ( $handles[ $b ]['host'] ?? '' );

		if ( ( '' === $a_host ) !== ( '' === $b_host ) ) {
			return '' === $a_host ? 1 : -1;
		}

		if ( $a_host !== $b_host ) {
			return strnatcasecmp( $a_host, $b_host );
		}

		return strnatcasecmp( $a, $b );
	}
);

?>
<p class="ownpremises-intro">
	<?php
	esc_html_e(
		'Everything below is blocked for every visitor, in every response, whether the page came from a cache or not. A small script in the browser reads the consent cookie afterwards and puts back what that visitor allowed.',
		'ownpremises'
	);
	?>
</p>

<div class="notice notice-info inline">
	<p>
		<?php
		esc_html_e(
			'This plugin blocks and records. It does not display a consent banner — that is the job of a theme or a separate addon, which writes the visitor\'s decision through the REST endpoint below.',
			'ownpremises'
		);
		?>
		<code>POST <?php echo esc_html( rest_url( REST_Controller::NAMESPACE . '/consent' ) ); ?></code>
	</p>
</div>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>

	<h2><?php esc_html_e( 'What is blocked', 'ownpremises' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Measures', 'ownpremises' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Blocking measures', 'ownpremises' ); ?></legend>

						<?php
						$ownpremises_cbe_measures = array(
							'block_scripts'        => __( 'Scripts that need consent', 'ownpremises' ),
							'block_styles'         => __( 'Stylesheets that need consent', 'ownpremises' ),
							'block_script_modules' => __( 'ES modules, including Interactivity API blocks', 'ownpremises' ),
							'block_resource_hints' => __( 'dns-prefetch and preconnect hints to other hosts', 'ownpremises' ),
							'block_oembed'         => __( 'Embedded content from other providers', 'ownpremises' ),
							'block_gravatar'       => __( 'Avatars from gravatar.com', 'ownpremises' ),
							'block_emoji'          => __( 'The emoji script WordPress loads from a WordPress.org server', 'ownpremises' ),
						);

						$ownpremises_cbe_audit = array(
							'block_comment_ip'          => __( 'Storing the IP address of a commenter in the database', 'ownpremises' ),
							'block_speculative_loading' => __( 'Speculative loading (prefetch and prerender rules)', 'ownpremises' ),
							'block_dashboard_requests'  => __( 'Dashboard requests to api.wordpress.org (news widget, browser check)', 'ownpremises' ),
							'warn_insecure_urls'        => __( 'Warn on this screen when the site is not served over HTTPS', 'ownpremises' ),
						);

						$ownpremises_cbe_hardening = array(
							'hide_rest_users'         => __( 'Hide the user list of the REST API from visitors who are not logged in', 'ownpremises' ),
							'disable_author_archives' => __( 'Answer author archives and ?author= with "not found"', 'ownpremises' ),
							'strip_oembed_author'     => __( 'Leave the author name and URL out of oEmbed responses', 'ownpremises' ),
							'disable_users_sitemap'   => __( 'Leave users out of the XML sitemap', 'ownpremises' ),
							'disable_xmlrpc'          => __( 'Switch off XML-RPC, the pingback header and the RSD link', 'ownpremises' ),
							'disable_application_passwords' => __( 'Switch off application passwords', 'ownpremises' ),
						);

						foreach ( $ownpremises_cbe_measures as $ownpremises_cbe_key => $ownpremises_cbe_label ) :
							?>
							<label for="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>">
								<input
									type="checkbox"
									id="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>"
									name="settings[<?php echo esc_attr( $ownpremises_cbe_key ); ?>]"
									value="1"
									<?php checked( ! empty( $settings[ $ownpremises_cbe_key ] ) ); ?>
								/>
								<?php echo esc_html( $ownpremises_cbe_label ); ?>
							</label><br />
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Not tied to consent', 'ownpremises' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Measures that are not consent gated', 'ownpremises' ); ?></legend>

						<?php foreach ( $ownpremises_cbe_audit as $ownpremises_cbe_key => $ownpremises_cbe_label ) : ?>
							<label for="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>">
								<input
									type="checkbox"
									id="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>"
									name="settings[<?php echo esc_attr( $ownpremises_cbe_key ); ?>]"
									value="1"
									<?php checked( ! empty( $settings[ $ownpremises_cbe_key ] ) ); ?>
								/>
								<?php echo esc_html( $ownpremises_cbe_label ); ?>
							</label><br />
						<?php endforeach; ?>

						<p class="description">
							<?php
							esc_html_e(
								'Nothing above is consent gated. A commenter cannot usefully be asked whether their IP address may be written to the database, and nobody visits a dashboard to read WordPress.org news — so these are simply switched off.',
								'ownpremises'
							);
							?>
						</p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Site hardening', 'ownpremises' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Site hardening', 'ownpremises' ); ?></legend>

						<?php foreach ( $ownpremises_cbe_hardening as $ownpremises_cbe_key => $ownpremises_cbe_label ) : ?>
							<label for="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>">
								<input
									type="checkbox"
									id="ownpremises-cbe-<?php echo esc_attr( $ownpremises_cbe_key ); ?>"
									name="settings[<?php echo esc_attr( $ownpremises_cbe_key ); ?>]"
									value="1"
									<?php checked( ! empty( $settings[ $ownpremises_cbe_key ] ) ); ?>
								/>
								<?php echo esc_html( $ownpremises_cbe_label ); ?>
							</label><br />
						<?php endforeach; ?>

						<p class="description">
							<?php
							esc_html_e(
								'The first four keep the name an administrator logs in with off the public site. Application passwords stay available unless switched off here, because integrations such as mobile apps depend on them.',
								'ownpremises'
							);
							?>
						</p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Front end script', 'ownpremises' ); ?></th>
				<td>
					<label for="ownpremises-cbe-always_load_frontend">
						<input
							type="checkbox"
							id="ownpremises-cbe-always_load_frontend"
							name="settings[always_load_frontend]"
							value="1"
							<?php checked( ! empty( $settings['always_load_frontend'] ) ); ?>
						/>
						<?php esc_html_e( 'Load the consent script and placeholder styles on every page', 'ownpremises' ); ?>
					</label>
					<p class="description">
						<?php
						esc_html_e(
							'By default they are only loaded on pages that load something from another host or contain an embed. Switch this on if a banner or another plugin expects the script everywhere.',
							'ownpremises'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-cbe-log-retention"><?php esc_html_e( 'Keep consent log entries', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						class="small-text"
						id="ownpremises-cbe-log-retention"
						name="settings[log_retention_months]"
						min="<?php echo esc_attr( (string) Consent_Log::MIN_RETENTION_MONTHS ); ?>"
						step="1"
						value="<?php echo esc_attr( (string) Consent_Log::retention_months() ); ?>"
					/>
					<?php esc_html_e( 'months', 'ownpremises' ); ?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: minimum number of months. */
							esc_html__( 'Older entries are deleted once a day. At least %s months: the consent cookie lasts twelve, and a decision has to stay provable for as long as it is in force.', 'ownpremises' ),
							esc_html( (string) Consent_Log::MIN_RETENTION_MONTHS )
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-cbe-external-default">
						<?php esc_html_e( 'Assets from other hosts', 'ownpremises' ); ?>
					</label>
				</th>
				<td>
					<select
						id="ownpremises-cbe-external-default"
						name="settings[external_default]"
					>
						<?php foreach ( $ownpremises_cbe_optional as $ownpremises_cbe_slug ) : ?>
							<option
								value="<?php echo esc_attr( $ownpremises_cbe_slug ); ?>"
								<?php selected( Categories::external_default(), $ownpremises_cbe_slug ); ?>
							>
								<?php echo esc_html( $categories[ $ownpremises_cbe_slug ]['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php
						esc_html_e(
							'A script or stylesheet loaded from a host other than this one is put in this category unless it is listed below. Anything served from this site counts as necessary.',
							'ownpremises'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-cbe-oembed-category"><?php esc_html_e( 'Embeds', 'ownpremises' ); ?></label>
				</th>
				<td>
					<select id="ownpremises-cbe-oembed-category" name="settings[oembed_category]">
						<?php foreach ( $ownpremises_cbe_optional as $ownpremises_cbe_slug ) : ?>
							<option value="<?php echo esc_attr( $ownpremises_cbe_slug ); ?>" <?php selected( $settings['oembed_category'], $ownpremises_cbe_slug ); ?>>
								<?php echo esc_html( $categories[ $ownpremises_cbe_slug ]['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-cbe-gravatar-category"><?php esc_html_e( 'Avatars', 'ownpremises' ); ?></label>
				</th>
				<td>
					<select id="ownpremises-cbe-gravatar-category" name="settings[gravatar_category]">
						<?php foreach ( $ownpremises_cbe_optional as $ownpremises_cbe_slug ) : ?>
							<option value="<?php echo esc_attr( $ownpremises_cbe_slug ); ?>" <?php selected( $settings['gravatar_category'], $ownpremises_cbe_slug ); ?>>
								<?php echo esc_html( $categories[ $ownpremises_cbe_slug ]['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ownpremises-cbe-policy-version"><?php esc_html_e( 'Policy version', 'ownpremises' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						class="regular-text"
						id="ownpremises-cbe-policy-version"
						name="settings[policy_version]"
						value="<?php echo esc_attr( (string) $settings['policy_version'] ); ?>"
					/>
					<p class="description">
						<?php
						esc_html_e(
							'Written into every logged decision. Change it whenever the wording of your banner or privacy policy changes, so consent given before and after can be told apart.',
							'ownpremises'
						);
						?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Categories', 'ownpremises' ); ?></h2>

	<table class="widefat striped ownpremises-consent-categories">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Category', 'ownpremises' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Slug', 'ownpremises' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Description', 'ownpremises' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $categories as $ownpremises_cbe_slug => $ownpremises_cbe_category ) : ?>
				<tr>
					<th scope="row">
						<?php echo esc_html( $ownpremises_cbe_category['label'] ); ?>
						<?php if ( ! empty( $ownpremises_cbe_category['required'] ) ) : ?>
							<span class="ownpremises-consent-required">
								<?php esc_html_e( 'always allowed', 'ownpremises' ); ?>
							</span>
						<?php endif; ?>
					</th>
					<td><code><?php echo esc_html( $ownpremises_cbe_slug ); ?></code></td>
					<td><?php echo esc_html( $ownpremises_cbe_category['description'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<p class="description">
		<?php
		echo wp_kses(
			__( 'Add or rename categories with the <code>ownpremises/consent/categories</code> filter.', 'ownpremises' ),
			array( 'code' => array() )
		);
		?>
	</p>

	<h2><?php esc_html_e( 'Assets on this site', 'ownpremises' ); ?></h2>

	<p>
		<?php
		esc_html_e(
			'Every front end page you open while logged in as an administrator adds the scripts and stylesheets it printed to this list. Open the pages that matter — the home page, a post with an embed, the checkout — and the list fills itself.',
			'ownpremises'
		);
		?>
	</p>

	<?php if ( array() === $handles ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'Nothing recorded yet. Open the front end once and come back.', 'ownpremises' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped ownpremises-consent-handles">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Handle', 'ownpremises' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'ownpremises' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Loaded from', 'ownpremises' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Category', 'ownpremises' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $handles as $ownpremises_cbe_handle => $ownpremises_cbe_asset ) : ?>
					<?php
					$ownpremises_cbe_host    = (string) ( $ownpremises_cbe_asset['host'] ?? '' );
					$ownpremises_cbe_current = $map[ $ownpremises_cbe_handle ] ?? '';
					?>
					<tr>
						<th scope="row">
							<label for="ownpremises-cbe-handle-<?php echo esc_attr( $ownpremises_cbe_handle ); ?>">
								<code><?php echo esc_html( $ownpremises_cbe_handle ); ?></code>
							</label>
						</th>
						<td>
							<?php
							echo esc_html(
								'style' === ( $ownpremises_cbe_asset['type'] ?? '' )
									? __( 'Stylesheet', 'ownpremises' )
									: __( 'Script', 'ownpremises' )
							);
							?>
						</td>
						<td>
							<?php if ( '' === $ownpremises_cbe_host ) : ?>
								<?php esc_html_e( 'this site', 'ownpremises' ); ?>
							<?php else : ?>
								<strong><?php echo esc_html( $ownpremises_cbe_host ); ?></strong>
							<?php endif; ?>
						</td>
						<td>
							<select
								id="ownpremises-cbe-handle-<?php echo esc_attr( $ownpremises_cbe_handle ); ?>"
								name="categories[<?php echo esc_attr( $ownpremises_cbe_handle ); ?>]"
							>
								<option value="">
									<?php
									printf(
										/* translators: %s: category label. */
										esc_html__( 'Default (%s)', 'ownpremises' ),
										esc_html( $categories[ '' === $ownpremises_cbe_host ? Categories::NECESSARY : Categories::external_default() ]['label'] )
									);
									?>
								</option>
								<?php foreach ( $categories as $ownpremises_cbe_slug => $ownpremises_cbe_category ) : ?>
									<option value="<?php echo esc_attr( $ownpremises_cbe_slug ); ?>" <?php selected( $ownpremises_cbe_current, $ownpremises_cbe_slug ); ?>>
										<?php echo esc_html( $ownpremises_cbe_category['label'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Cookie overview', 'ownpremises' ); ?></h2>

	<p>
		<?php
		esc_html_e(
			'A place to keep the cookie list your privacy policy needs. Nothing reads it automatically — no site can be scanned reliably from the inside, and a wrong list is worse than none.',
			'ownpremises'
		);
		?>
	</p>

	<textarea
		class="large-text code"
		rows="8"
		name="settings[cookie_notes]"
		aria-label="<?php esc_attr_e( 'Cookie overview', 'ownpremises' ); ?>"
	><?php echo esc_textarea( (string) $settings['cookie_notes'] ); ?></textarea>

	<p class="description">
		<?php
		printf(
			/* translators: %s: cookie name. */
			esc_html__( 'This plugin sets exactly one cookie itself: %s, which holds the visitor\'s decision, an anonymous id and a timestamp for twelve months.', 'ownpremises' ),
			'<code>' . esc_html( Consent_State::COOKIE ) . '</code>'
		);
		?>
	</p>

	<?php submit_button( __( 'Save settings', 'ownpremises' ) ); ?>
</form>

<?php if ( current_user_can( Settings_Tab::CAPABILITY_HARDEN ) ) : ?>
<h2><?php esc_html_e( 'Privacy hardening', 'ownpremises' ); ?></h2>

<p>
	<?php
	esc_html_e(
		'Puts the whole site into a defensible default state in one go: closes comments and pings on every entry, writes the privacy related WordPress settings, empties the credentials on Settings → Connectors, and switches on every blocking and hardening measure above. Safe to run again — each step reports whether it changed anything. It never runs on its own — not on activation, not on update — only from this button or the WP-CLI command.',
		'ownpremises'
	);
	?>
</p>

<div class="notice notice-warning inline">
	<p>
		<strong><?php esc_html_e( 'This changes the whole site, not just this plugin.', 'ownpremises' ); ?></strong>
		<?php
		esc_html_e(
			'Comments are closed everywhere, registration is switched off, search engines are asked not to index the site, and every connector is disconnected. None of it is undone by deactivating this plugin.',
			'ownpremises'
		);
		?>
	</p>
</div>

	<?php if ( array() !== $report ) : ?>
	<table class="widefat striped ownpremises-consent-report">
		<caption class="screen-reader-text"><?php esc_html_e( 'Result of the last hardening run', 'ownpremises' ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Step', 'ownpremises' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Result', 'ownpremises' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Detail', 'ownpremises' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $report as $ownpremises_cbe_row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( (string) $ownpremises_cbe_row['label'] ); ?></th>
					<td>
						<?php
						echo esc_html(
							! empty( $ownpremises_cbe_row['changed'] )
								? __( 'changed', 'ownpremises' )
								: __( 'no change', 'ownpremises' )
						);
						?>
					</td>
					<td><?php echo esc_html( (string) $ownpremises_cbe_row['detail'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>

<form
	method="post"
	action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
	data-ownpremises-confirm="<?php echo esc_attr( __( 'This closes comments on every entry, asks search engines not to index the site and empties all connector credentials. Continue?', 'ownpremises' ) ); ?>"
>
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_HARDEN ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
	<?php submit_button( __( 'Apply privacy hardening and defaults', 'ownpremises' ), 'secondary', 'submit', false ); ?>
	<p class="description">
		<?php
		printf(
			/* translators: %s: WP-CLI command. */
			esc_html__( 'The same routine runs from the command line as %s.', 'ownpremises' ),
			'<code>wp ownpremises harden</code>'
		);
		?>
	</p>
</form>
<?php endif; ?>

<h2><?php esc_html_e( 'Consent log', 'ownpremises' ); ?></h2>

<p>
	<?php
	printf(
		/* translators: %s: number of rows. */
		esc_html__( 'The log holds %s decisions. Every change writes a new row; nothing is ever overwritten, so the history can be reconstructed. It contains no IP address and no user id — only the random id from the visitor’s cookie, and each row is deleted once the retention period set above has passed.', 'ownpremises' ),
		esc_html( number_format_i18n( $log_count ) )
	);
	?>
</p>

<div class="notice notice-warning inline">
	<p>
		<strong><?php esc_html_e( 'Export before you delete this plugin.', 'ownpremises' ); ?></strong>
		<?php
		esc_html_e(
			'Deleting it drops the log table, and with it the record you would need to demonstrate that consent was given.',
			'ownpremises'
		);
		?>
	</p>
</div>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_EXPORT ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
	<button type="submit" class="button" name="format" value="csv"><?php esc_html_e( 'Export as CSV', 'ownpremises' ); ?></button>
	<button type="submit" class="button" name="format" value="json"><?php esc_html_e( 'Export as JSON', 'ownpremises' ); ?></button>
</form>

<h2><?php esc_html_e( 'Maintenance', 'ownpremises' ); ?></h2>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_RESCAN ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
	<?php submit_button( __( 'Clear the asset list and scan', 'ownpremises' ), 'secondary', 'submit', false ); ?>
	<p class="description">
		<?php
		esc_html_e(
			'Forgets every handle recorded so far and records every visitor’s page views for the next 30 minutes, not only yours. The categories you assigned are kept. Useful after removing a plugin whose handles are still listed.',
			'ownpremises'
		);
		?>
	</p>
	<?php if ( $scan_until > time() ) : ?>
		<p>
			<?php
			printf(
				/* translators: %s: time of day. */
				esc_html__( 'A scan is running until %s.', 'ownpremises' ),
				esc_html( wp_date( (string) get_option( 'time_format' ), $scan_until ) )
			);
			?>
		</p>
	<?php endif; ?>
</form>
