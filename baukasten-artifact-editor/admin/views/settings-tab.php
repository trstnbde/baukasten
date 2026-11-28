<?php
/**
 * Artifact Editor tab.
 *
 * @package Baukasten\ArtifactEditor
 *
 * @var array<int, array<string, mixed>> $baukasten_ae_pages    Posts with the shortcode.
 * @var array<string, object>            $baukasten_ae_counts   Post counts per status, for artifacts and folders.
 * @var int                              $baukasten_ae_size     Size limit in kilobytes.
 * @var string                           $baukasten_ae_delivery `header` or `frame`.
 * @var string                           $baukasten_ae_base     First path segment of the addresses.
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

$baukasten_ae_published = (int) ( $baukasten_ae_counts['artifacts']->publish ?? 0 );
$baukasten_ae_trashed   = (int) ( $baukasten_ae_counts['artifacts']->trash ?? 0 );
$baukasten_ae_folders   = (int) ( $baukasten_ae_counts['folders']->publish ?? 0 );

?>
<p class="baukasten-intro">
	<?php esc_html_e( 'Publishes artifacts – HTML documents and Markdown texts, for instance from an AI – each on an address of its own made of six random words. HTML is served as it is, without the theme and in a sandbox; Markdown as a plain reading page in Noto Serif. They are written in an editor with a file tree, on a page of your own that a password protects: whoever knows the password can create, change and delete artifacts.', 'baukasten-artifact-editor' ); ?>
</p>

<h2><?php esc_html_e( 'Editor pages', 'baukasten-artifact-editor' ); ?></h2>

<?php if ( array() === $baukasten_ae_pages ) : ?>
	<p>
		<?php
		printf(
			/* translators: %s: the shortcode. */
			esc_html__( 'No page holds the editor yet. Create a page with the shortcode %s and set its visibility to "Password protected".', 'baukasten-artifact-editor' ),
			'<code>[' . esc_html( Editor_Page::SHORTCODE ) . ']</code>'
		);
		?>
	</p>
<?php else : ?>
	<table class="widefat striped">
		<caption class="screen-reader-text"><?php esc_html_e( 'Editor pages', 'baukasten-artifact-editor' ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Page', 'baukasten-artifact-editor' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Password', 'baukasten-artifact-editor' ); ?></th>
				<th scope="col"><?php esc_html_e( 'State', 'baukasten-artifact-editor' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $baukasten_ae_pages as $baukasten_ae_page ) : ?>
				<tr>
					<td>
						<a href="<?php echo esc_url( (string) $baukasten_ae_page['edit'] ); ?>"><strong><?php echo esc_html( (string) $baukasten_ae_page['title'] ); ?></strong></a><br />
						<a href="<?php echo esc_url( (string) $baukasten_ae_page['url'] ); ?>"><code><?php echo esc_html( (string) wp_parse_url( (string) $baukasten_ae_page['url'], PHP_URL_PATH ) ); ?></code></a>
					</td>
					<td>
						<?php if ( $baukasten_ae_page['password'] ) : ?>
							<?php esc_html_e( 'Set', 'baukasten-artifact-editor' ); ?>
						<?php else : ?>
							<strong class="baukasten-ae-warning"><?php esc_html_e( 'None – the editor stays closed to visitors until the page has one.', 'baukasten-artifact-editor' ); ?></strong>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( 'publish' !== $baukasten_ae_page['status'] ) : ?>
							<?php esc_html_e( 'Not published – the editor only runs on a published page.', 'baukasten-artifact-editor' ); ?>
						<?php elseif ( $baukasten_ae_page['private'] ) : ?>
							<?php esc_html_e( 'Private under Content Visibility: visitors who are not logged in are sent to the login first. Make the page public to use the password alone.', 'baukasten-artifact-editor' ); ?>
						<?php elseif ( $baukasten_ae_page['password'] ) : ?>
							<?php esc_html_e( 'Ready', 'baukasten-artifact-editor' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'Open to you only', 'baukasten-artifact-editor' ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description">
		<?php
		printf(
			/* translators: %s: the shortcode. */
			esc_html__( 'Every published page with %s is an editor page. Anyone who can edit such a page in WordPress gets past its password.', 'baukasten-artifact-editor' ),
			'<code>[' . esc_html( Editor_Page::SHORTCODE ) . ']</code>'
		);
		?>
	</p>
<?php endif; ?>

<h2><?php esc_html_e( 'Artifacts', 'baukasten-artifact-editor' ); ?></h2>

<p>
	<?php
	printf(
		/* translators: 1: number of published artifacts, 2: number of folders, 3: number of artifacts in the trash. */
		esc_html__( 'Published: %1$s. Folders: %2$s. In the trash: %3$s.', 'baukasten-artifact-editor' ),
		esc_html( number_format_i18n( $baukasten_ae_published ) ),
		esc_html( number_format_i18n( $baukasten_ae_folders ) ),
		esc_html( number_format_i18n( $baukasten_ae_trashed ) )
	);
	?>
	<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Post_Types::ARTIFACT ) ); ?>"><?php esc_html_e( 'All artifacts', 'baukasten-artifact-editor' ); ?></a>
</p>

<table class="form-table" role="presentation">
	<tbody>
		<tr>
			<th scope="row"><?php esc_html_e( 'Addresses', 'baukasten-artifact-editor' ); ?></th>
			<td>
				<code><?php echo esc_html( home_url( '/' . $baukasten_ae_base . '/' ) ); ?>endurable-handsfree-isolating-serve-disdain-briar/</code>
				<p class="description"><?php esc_html_e( 'Six words from the EFF wordlist, drawn when a file is first saved and never changed afterwards. Search engines are asked not to index artifacts, and they are in no sitemap, feed or search.', 'baukasten-artifact-editor' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'HTML delivery', 'baukasten-artifact-editor' ); ?></th>
			<td>
				<?php if ( 'header' === $baukasten_ae_delivery ) : ?>
					<p><?php esc_html_e( 'As it is, with a sandbox policy in the response header. Scripts run, but in an origin of their own, without access to this site\'s cookies or logins.', 'baukasten-artifact-editor' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Inside a sandboxed frame that fills the window. The web server replaces the security header the plugin sends, so the sandbox has to come from the frame instead; for visitors it looks the same.', 'baukasten-artifact-editor' ); ?></p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_PROBE ); ?>" />
					<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
					<?php submit_button( __( 'Check again', 'baukasten-artifact-editor' ), 'secondary small', 'submit', false ); ?>
				</form>
			</td>
		</tr>
	</tbody>
</table>

<h2><?php esc_html_e( 'Settings', 'baukasten-artifact-editor' ); ?></h2>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_SAVE ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="baukasten-ae-max-size"><?php esc_html_e( 'Largest artifact', 'baukasten-artifact-editor' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="baukasten-ae-max-size" name="max_size" value="<?php echo esc_attr( (string) $baukasten_ae_size ); ?>" min="<?php echo esc_attr( (string) Settings::MIN_MAX_SIZE ); ?>" max="<?php echo esc_attr( (string) Settings::MAX_MAX_SIZE ); ?>" step="1" /> KB
					<p class="description">
						<?php
						printf(
							/* translators: 1: current limit, such as "2 MB". 2: number of revisions. */
							esc_html__( 'Currently %1$s. Every save keeps the previous version as a revision, up to %2$s per artifact, so each one can take that much again.', 'baukasten-artifact-editor' ),
							esc_html( size_format( $baukasten_ae_size * 1024 ) ),
							esc_html( number_format_i18n( Settings::revisions() ) )
						);
						?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save settings', 'baukasten-artifact-editor' ) ); ?>
</form>
