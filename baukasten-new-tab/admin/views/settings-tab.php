<?php
/**
 * New Tab Page tab.
 *
 * @package Baukasten\NewTab
 *
 * @var int                  $page_id    Selected page, or 0.
 * @var \WP_Post|null        $page       The selected page.
 * @var array<string, mixed> $settings   Settings, completed with the defaults.
 * @var bool                 $has_key    Whether an Unsplash access key is stored.
 * @var bool                 $is_private Whether Content Visibility keeps the page from logged-out visitors.
 * @var bool                 $is_protected Whether the page has a password.
 * @var bool                 $is_front   Whether the page is also the homepage.
 * @var array<int, string>   $media      Thumbnail URL per selected attachment.
 */

namespace Baukasten\NewTab;

defined( 'ABSPATH' ) || exit;

$baukasten_nt_action = esc_url( admin_url( 'admin-post.php' ) );
$baukasten_nt_data   = Settings_Tab::manager_data( (array) $settings['bar'] );
$baukasten_nt_cv_tab = class_exists( '\Baukasten\Admin' ) ? \Baukasten\Admin::page_url( 'content-visibility' ) : '';

?>
<p class="baukasten-intro">
	<?php esc_html_e( 'A page of the site that works as the start page of a browser: search with a choice of engines, a favourites bar, a greeting and a background. It is served without the theme and makes no request to a third party, except when the background is set to photos from Unsplash.', 'baukasten-new-tab' ); ?>
</p>

<?php if ( ! $page instanceof \WP_Post ) : ?>
<div class="notice notice-info inline">
	<p><?php esc_html_e( 'No page is selected yet. Choose one below, or let this plugin create one.', 'baukasten-new-tab' ); ?></p>
	<form method="post" action="<?php echo $baukasten_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_CREATE_PAGE ); ?>" />
		<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
		<?php submit_button( __( 'Create page and select it', 'baukasten-new-tab' ), 'secondary', 'submit', false ); ?>
		<span class="description">
			<?php
			printf(
				/* translators: %s: page slug. */
				esc_html__( 'Creates a published page called "New Tab" at /%s/, if that address is free.', 'baukasten-new-tab' ),
				esc_html( Settings_Tab::PAGE_SLUG )
			);
			?>
		</span>
	</form>
</div>
<?php endif; ?>

<form method="post" action="<?php echo $baukasten_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>" class="baukasten-new-tab-form">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_SAVE ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>

	<h2><?php esc_html_e( 'Page', 'baukasten-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-page"><?php esc_html_e( 'New tab page', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'page_id',
							'id'                => 'baukasten-new-tab-page',
							'selected'          => (int) $page_id,
							'show_option_none'  => esc_html__( '— Select —', 'baukasten-new-tab' ),
							'option_none_value' => '0',
							'post_status'       => 'publish',
						)
					);
					?>
					<?php if ( $page instanceof \WP_Post ) : ?>
						<a class="button" href="<?php echo esc_url( (string) get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the page', 'baukasten-new-tab' ); ?></a>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'This page shows search, favourites and a greeting instead of its content. It cannot be the posts page. It may be the homepage.', 'baukasten-new-tab' ); ?></p>
					<?php if ( $is_front ) : ?>
						<p class="description"><?php esc_html_e( 'This page is also the homepage, so the address of the site opens it.', 'baukasten-new-tab' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Who can open it', 'baukasten-new-tab' ); ?></th>
				<td>
					<?php if ( 0 >= $page_id ) : ?>
						<?php esc_html_e( 'Decided per page, with the public/private switch of Content Visibility.', 'baukasten-new-tab' ); ?>
					<?php elseif ( $is_private ) : ?>
						<?php esc_html_e( 'Private: only logged-in users see it, everybody else is sent to the login screen.', 'baukasten-new-tab' ); ?>
					<?php elseif ( $is_protected ) : ?>
						<?php esc_html_e( 'Password protected: visitors who are not signed in see only a password form until they enter the password. Signed-in users see the page without it.', 'baukasten-new-tab' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Public: anybody with the address sees it.', 'baukasten-new-tab' ); ?>
					<?php endif; ?>
					<p class="description">
						<?php esc_html_e( 'Switch it in the page editor, under Visibility. A public page shows its favourites to everybody — and favourites can give away addresses that are meant to stay private. A password protects them.', 'baukasten-new-tab' ); ?>
						<?php if ( '' !== $baukasten_nt_cv_tab ) : ?>
							<a href="<?php echo esc_url( $baukasten_nt_cv_tab ); ?>"><?php esc_html_e( 'Content Visibility', 'baukasten-new-tab' ); ?></a>
						<?php endif; ?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Greeting', 'baukasten-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Show a greeting', 'baukasten-new-tab' ); ?></th>
				<td>
					<label><input type="checkbox" name="greeting" value="1" <?php checked( ! empty( $settings['greeting'] ) ); ?> /> <?php esc_html_e( 'A line above the search box', 'baukasten-new-tab' ); ?></label><br />
					<label><input type="checkbox" name="greeting_holidays" value="1" <?php checked( ! empty( $settings['greeting_holidays'] ) ); ?> /> <?php esc_html_e( 'On a holiday, in the week it falls in, show its own greeting', 'baukasten-new-tab' ); ?></label>
					<p class="description"><?php esc_html_e( 'Carnival in Cologne, Easter, Eid al-Fitr, Europe Day, Eid al-Adha, Rosh Hashanah, Yom Kippur, German Unity Day, Christmas and New Year\'s Eve.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-greeting-custom"><?php esc_html_e( 'Greetings', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<textarea id="baukasten-new-tab-greeting-custom" name="greeting_custom" rows="12" class="large-text" maxlength="30000"><?php echo esc_textarea( implode( "\n", Greetings::pool()['random'] ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One per line, picked at random. These are the built-in greetings: edit, add or delete lines. Clearing the field restores them.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Holiday greetings', 'baukasten-new-tab' ); ?></th>
				<td>
					<?php
					$baukasten_nt_holiday_names = array(
						'carnival_cologne' => __( 'Carnival in Cologne', 'baukasten-new-tab' ),
						'easter'           => __( 'Easter', 'baukasten-new-tab' ),
						'eid_al_fitr'      => __( 'Eid al-Fitr', 'baukasten-new-tab' ),
						'europe_day'       => __( 'Europe Day', 'baukasten-new-tab' ),
						'eid_al_adha'      => __( 'Eid al-Adha', 'baukasten-new-tab' ),
						'rosh_hashanah'    => __( 'Rosh Hashanah', 'baukasten-new-tab' ),
						'yom_kippur'       => __( 'Yom Kippur', 'baukasten-new-tab' ),
						'german_unity'     => __( 'German Unity Day', 'baukasten-new-tab' ),
						'christmas'        => __( 'Christmas', 'baukasten-new-tab' ),
						'new_years_eve'    => __( 'New Year\'s Eve', 'baukasten-new-tab' ),
					);
					$baukasten_nt_holiday_texts = Greetings::pool()['holidays'];
					?>
					<table class="baukasten-new-tab-holidays">
						<?php foreach ( $baukasten_nt_holiday_names as $baukasten_nt_key => $baukasten_nt_name ) : ?>
						<tr>
							<th scope="row"><label for="baukasten-new-tab-holiday-<?php echo esc_attr( $baukasten_nt_key ); ?>"><?php echo esc_html( $baukasten_nt_name ); ?></label></th>
							<td><input type="text" class="large-text" id="baukasten-new-tab-holiday-<?php echo esc_attr( $baukasten_nt_key ); ?>" name="greeting_holiday_texts[<?php echo esc_attr( $baukasten_nt_key ); ?>]" value="<?php echo esc_attr( (string) ( $baukasten_nt_holiday_texts[ $baukasten_nt_key ] ?? '' ) ); ?>" maxlength="200" /></td>
						</tr>
						<?php endforeach; ?>
					</table>
					<p class="description"><?php esc_html_e( 'Shown in the week the holiday falls in. {hebrew_year}, {unity_years} and {next_year} are replaced by the year. Clearing a field restores the built-in greeting. Yom Kippur is a day of fasting: keep it respectful.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Search', 'baukasten-new-tab' ); ?></h2>

	<p><?php esc_html_e( 'The menu in the search box offers the engines that are switched on; the choice is remembered per browser. Typing @ and a shortcut in front of the terms searches one engine once. {q} in an address stands for the search terms.', 'baukasten-new-tab' ); ?></p>

	<table class="widefat striped baukasten-new-tab-engines">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'On', 'baukasten-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Default', 'baukasten-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'baukasten-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shortcut', 'baukasten-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Address', 'baukasten-new-tab' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( (array) $settings['engines'] as $baukasten_nt_id => $baukasten_nt_engine ) : ?>
			<tr>
				<td><input type="checkbox" name="engines[<?php echo esc_attr( $baukasten_nt_id ); ?>][enabled]" value="1" <?php checked( ! empty( $baukasten_nt_engine['enabled'] ) ); ?> aria-label="<?php echo esc_attr( (string) $baukasten_nt_engine['label'] ); ?>" /></td>
				<td><input type="radio" name="default_engine" value="<?php echo esc_attr( $baukasten_nt_id ); ?>" <?php checked( $settings['default_engine'], $baukasten_nt_id ); ?> aria-label="<?php echo esc_attr( (string) $baukasten_nt_engine['label'] ); ?>" /></td>
				<td><input type="text" class="regular-text" name="engines[<?php echo esc_attr( $baukasten_nt_id ); ?>][label]" value="<?php echo esc_attr( (string) $baukasten_nt_engine['label'] ); ?>" maxlength="40" /></td>
				<td><input type="text" class="small-text" name="engines[<?php echo esc_attr( $baukasten_nt_id ); ?>][shortcut]" value="<?php echo esc_attr( (string) $baukasten_nt_engine['shortcut'] ); ?>" maxlength="8" /></td>
				<td><input type="url" class="large-text code" name="engines[<?php echo esc_attr( $baukasten_nt_id ); ?>][template]" value="<?php echo esc_attr( (string) $baukasten_nt_engine['template'] ); ?>" /></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Suggestions', 'baukasten-new-tab' ); ?></th>
				<td>
					<?php esc_html_e( 'From Startpage, asked for by the server: Startpage sees what is typed, but not who typed it. Answers are cached for ten minutes.', 'baukasten-new-tab' ); ?>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Background', 'baukasten-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Source', 'baukasten-new-tab' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Source', 'baukasten-new-tab' ); ?></legend>
						<label><input type="radio" name="background" value="media" <?php checked( $settings['background'], 'media' ); ?> /> <?php esc_html_e( 'Images from the media library', 'baukasten-new-tab' ); ?></label><br />
						<label><input type="radio" name="background" value="unsplash" <?php checked( $settings['background'], 'unsplash' ); ?> /> <?php esc_html_e( 'Photos from the Unsplash API', 'baukasten-new-tab' ); ?></label><br />
						<label><input type="radio" name="background" value="off" <?php checked( $settings['background'], 'off' ); ?> /> <?php esc_html_e( 'None, a gradient', 'baukasten-new-tab' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Library images', 'baukasten-new-tab' ); ?></th>
				<td>
					<div class="baukasten-new-tab-media" data-baukasten-new-tab-media>
						<input type="hidden" name="media_ids" value="<?php echo esc_attr( implode( ',', array_keys( $media ) ) ); ?>" />
						<ul class="baukasten-new-tab-media__list">
							<?php foreach ( $media as $baukasten_nt_media_id => $baukasten_nt_thumb ) : ?>
							<li data-id="<?php echo esc_attr( (string) $baukasten_nt_media_id ); ?>"><img src="<?php echo esc_url( $baukasten_nt_thumb ); ?>" alt="" width="75" height="75" /></li>
							<?php endforeach; ?>
						</ul>
						<button type="button" class="button" data-baukasten-new-tab-choose><?php esc_html_e( 'Choose images', 'baukasten-new-tab' ); ?></button>
						<noscript><p class="description"><?php esc_html_e( 'Choosing images needs JavaScript.', 'baukasten-new-tab' ); ?></p></noscript>
					</div>
					<p class="description">
						<?php esc_html_e( 'One is picked at random on every page load. Meant for photos downloaded from unsplash.com: the Unsplash License allows that and asks for no credit, but credit is welcome — write it into the image caption, which the page shows in its footer. An empty caption shows nothing.', 'baukasten-new-tab' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-key"><?php esc_html_e( 'Unsplash access key', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<input type="password" class="regular-text code" id="baukasten-new-tab-key" name="unsplash_key" value="" autocomplete="off" placeholder="<?php echo esc_attr( $has_key ? __( 'Stored — leave empty to keep it', 'baukasten-new-tab' ) : '' ); ?>" />
					<?php if ( $has_key ) : ?>
						<label><input type="checkbox" name="unsplash_key_delete" value="1" /> <?php esc_html_e( 'Delete the stored key', 'baukasten-new-tab' ); ?></label>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'The Access Key of an application at unsplash.com/developers. It stays on the server and never reaches a browser.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Privacy notice', 'baukasten-new-tab' ); ?></th>
				<td>
					<p class="description"><strong><?php esc_html_e( 'Mention this in your privacy policy.', 'baukasten-new-tab' ); ?></strong>
					<?php esc_html_e( 'With photos from Unsplash, every visitor\'s browser loads the photos directly from images.unsplash.com, as the Unsplash API guidelines require. That sends the visitor\'s IP address and browser details to Unsplash, Inc. (USA), without asking first. The API calls for the list of photos come from this server and carry only the access key. With photos from the media library or no photo, the page loads nothing from third parties.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-query"><?php esc_html_e( 'Unsplash search terms', 'baukasten-new-tab' ); ?></label></th>
				<td><input type="text" class="regular-text" id="baukasten-new-tab-query" name="unsplash_query" value="<?php echo esc_attr( (string) $settings['unsplash_query'] ); ?>" maxlength="100" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-orientation"><?php esc_html_e( 'Orientation', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<select id="baukasten-new-tab-orientation" name="unsplash_orientation">
						<?php
						$baukasten_nt_orientations = array(
							'landscape' => __( 'Landscape', 'baukasten-new-tab' ),
							'portrait'  => __( 'Portrait', 'baukasten-new-tab' ),
							'squarish'  => __( 'Square', 'baukasten-new-tab' ),
							'any'       => __( 'Any', 'baukasten-new-tab' ),
						);
						foreach ( $baukasten_nt_orientations as $baukasten_nt_value => $baukasten_nt_name ) :
							?>
							<option value="<?php echo esc_attr( $baukasten_nt_value ); ?>" <?php selected( $settings['unsplash_orientation'], $baukasten_nt_value ); ?>><?php echo esc_html( $baukasten_nt_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-app"><?php esc_html_e( 'Application name', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="baukasten-new-tab-app" name="unsplash_app_name" value="<?php echo esc_attr( (string) $settings['unsplash_app_name'] ); ?>" placeholder="<?php echo esc_attr( Unsplash::app_name() ); ?>" />
					<p class="description"><?php esc_html_e( 'As registered at Unsplash; used as utm_source in the links to the photographer.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="baukasten-new-tab-interval"><?php esc_html_e( 'Change every', 'baukasten-new-tab' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="baukasten-new-tab-interval" name="interval" value="<?php echo esc_attr( (string) $settings['interval'] ); ?>" min="0" max="1440" step="1" />
					<?php esc_html_e( 'minutes', 'baukasten-new-tab' ); ?>
					<p class="description"><?php esc_html_e( '0 changes the background only when the page is loaded. A hidden tab does not change.', 'baukasten-new-tab' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Favourites', 'baukasten-new-tab' ); ?></h2>

	<p><?php esc_html_e( 'The bar at the top. Links, groups that open from one button, and separator lines. What does not fit moves into the » menu. A link always shows the icon of its site, or its first letter. A link without a title gets the title of its page when you save.', 'baukasten-new-tab' ); ?></p>

	<div class="baukasten-new-tab-fav" data-baukasten-new-tab-favorites>
		<noscript><p class="notice notice-warning inline"><?php esc_html_e( 'Editing the favourites needs JavaScript. What is saved stays as it is.', 'baukasten-new-tab' ); ?></p></noscript>

		<div class="baukasten-new-tab-fav__toolbar" role="toolbar" aria-label="<?php esc_attr_e( 'Favourites', 'baukasten-new-tab' ); ?>">
			<button type="button" class="button" data-act="add-link"><span class="dashicons dashicons-star-empty" aria-hidden="true"></span> <?php esc_html_e( 'Add a favourite', 'baukasten-new-tab' ); ?></button>
			<button type="button" class="button" data-act="add-group"><span class="dashicons dashicons-category" aria-hidden="true"></span> <?php esc_html_e( 'Add a group', 'baukasten-new-tab' ); ?></button>
			<button type="button" class="button" data-act="add-separator"><span class="dashicons dashicons-minus" aria-hidden="true"></span> <?php esc_html_e( 'Add a separator', 'baukasten-new-tab' ); ?></button>
			<span class="baukasten-new-tab-fav__more">
				<button type="button" class="button" data-act="more" aria-haspopup="true" aria-expanded="false" aria-label="<?php esc_attr_e( 'More', 'baukasten-new-tab' ); ?>"><span class="dashicons dashicons-ellipsis" aria-hidden="true"></span></button>
				<ul class="baukasten-new-tab-fav__menu" data-menu hidden>
					<li><button type="button" class="button-link" data-act="sort"><?php esc_html_e( 'Sort by name', 'baukasten-new-tab' ); ?></button></li>
				</ul>
			</span>
			<span class="baukasten-new-tab-fav__status" data-status aria-live="polite"></span>
		</div>

		<div class="baukasten-new-tab-fav__selection" data-selection hidden>
			<span data-selection-count></span>
			<label class="screen-reader-text" for="baukasten-new-tab-move"><?php esc_html_e( 'Move to…', 'baukasten-new-tab' ); ?></label>
			<select id="baukasten-new-tab-move" data-move></select>
			<button type="button" class="button" data-act="delete-selected"><?php esc_html_e( 'Delete', 'baukasten-new-tab' ); ?></button>
			<button type="button" class="button-link" data-act="clear-selection"><?php esc_html_e( 'Clear selection', 'baukasten-new-tab' ); ?></button>
		</div>

		<div class="baukasten-new-tab-fav__body">
			<nav class="baukasten-new-tab-fav__tree" data-tree aria-label="<?php esc_attr_e( 'Groups', 'baukasten-new-tab' ); ?>"></nav>
			<div class="baukasten-new-tab-fav__pane">
				<h3 class="baukasten-new-tab-fav__heading" data-heading></h3>
				<ul class="baukasten-new-tab-fav__list" data-list></ul>
				<p class="baukasten-new-tab-fav__empty description" data-empty hidden></p>
			</div>
		</div>

		<p class="description baukasten-new-tab-fav__hint"><span data-unsaved hidden><strong><?php esc_html_e( 'Not saved yet.', 'baukasten-new-tab' ); ?></strong> </span><?php esc_html_e( 'Drag the handle of a row to move it, also onto a group on the left. Without a mouse, press the arrow keys on the handle.', 'baukasten-new-tab' ); ?></p>

		<script type="application/json" data-data>
		<?php echo wp_json_encode( $baukasten_nt_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with every HTML-significant character escaped. ?>
		</script>

		<div data-serialized hidden>
			<?php
			// What is saved now, as fields: without JavaScript the tab saves it unchanged; the script replaces these on submit.
			foreach ( $baukasten_nt_data['bar'] as $baukasten_nt_i => $baukasten_nt_entry ) {
				$baukasten_nt_fields = array(
					'bar[' . $baukasten_nt_i . '][type]' => $baukasten_nt_entry['type'],
				);

				if ( 'group' === $baukasten_nt_entry['type'] ) {
					$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][id]' ]         = $baukasten_nt_entry['id'];
					$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][name]' ]       = $baukasten_nt_entry['name'];
					$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][group_icon]' ] = (string) $baukasten_nt_entry['icon'];

					foreach ( $baukasten_nt_entry['links'] as $baukasten_nt_j => $baukasten_nt_member ) {
						$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][links][' . $baukasten_nt_j . '][type]' ] = $baukasten_nt_member['type'];

						if ( 'link' === $baukasten_nt_member['type'] ) {
							$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][links][' . $baukasten_nt_j . '][title]' ] = $baukasten_nt_member['title'];
							$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][links][' . $baukasten_nt_j . '][url]' ]   = $baukasten_nt_member['url'];
						}
					}
				} elseif ( 'link' === $baukasten_nt_entry['type'] ) {
					$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][title]' ] = $baukasten_nt_entry['title'];
					$baukasten_nt_fields[ 'bar[' . $baukasten_nt_i . '][url]' ]   = $baukasten_nt_entry['url'];
				}

				foreach ( $baukasten_nt_fields as $baukasten_nt_name => $baukasten_nt_value ) {
					printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $baukasten_nt_name ), esc_attr( (string) $baukasten_nt_value ) );
				}
			}
			?>
		</div>
	</div>

	<p class="submit">
		<?php submit_button( __( 'Save settings', 'baukasten-new-tab' ), 'primary', 'submit', false ); ?>
		<?php submit_button( __( 'Save and test the Unsplash connection', 'baukasten-new-tab' ), 'secondary', 'test_unsplash', false ); ?>
	</p>
</form>

<?php // The dialogs sit outside the form: their fields are not part of what is saved. ?>
<dialog class="baukasten-new-tab-dialog" data-dialog="link" aria-labelledby="baukasten-new-tab-dialog-link">
	<h2 id="baukasten-new-tab-dialog-link" data-dialog-title></h2>
	<p>
		<label for="baukasten-new-tab-link-title"><?php esc_html_e( 'Name', 'baukasten-new-tab' ); ?></label>
		<input type="text" class="large-text" id="baukasten-new-tab-link-title" data-field="title" maxlength="60" autocomplete="off" />
		<span class="description"><?php esc_html_e( 'May stay empty: the title of the page is filled in when you save.', 'baukasten-new-tab' ); ?></span>
	</p>
	<p>
		<label for="baukasten-new-tab-link-url"><?php esc_html_e( 'Address', 'baukasten-new-tab' ); ?></label>
		<input type="text" class="large-text code" id="baukasten-new-tab-link-url" data-field="url" inputmode="url" placeholder="https://" autocomplete="off" />
		<span class="baukasten-new-tab-dialog__error" data-error role="alert" hidden></span>
	</p>
	<p class="baukasten-new-tab-dialog__buttons">
		<button type="button" class="button button-primary" data-dialog-ok><?php esc_html_e( 'Save', 'baukasten-new-tab' ); ?></button>
		<button type="button" class="button" data-dialog-cancel><?php esc_html_e( 'Cancel', 'baukasten-new-tab' ); ?></button>
	</p>
</dialog>

<dialog class="baukasten-new-tab-dialog" data-dialog="group" aria-labelledby="baukasten-new-tab-dialog-group">
	<h2 id="baukasten-new-tab-dialog-group" data-dialog-title></h2>
	<p>
		<label for="baukasten-new-tab-group-name"><?php esc_html_e( 'Name', 'baukasten-new-tab' ); ?></label>
		<input type="text" class="large-text" id="baukasten-new-tab-group-name" data-field="name" maxlength="<?php echo esc_attr( (string) Settings::MAX_GROUP_NAME ); ?>" autocomplete="off" />
	</p>
	<p class="baukasten-new-tab-dialog__icon">
		<span class="baukasten-new-tab-icon" data-icon-preview></span>
		<button type="button" class="button" data-icon-choose><?php esc_html_e( 'Own image', 'baukasten-new-tab' ); ?></button>
		<button type="button" class="button" data-icon-reset><?php esc_html_e( 'Standard icon', 'baukasten-new-tab' ); ?></button>
	</p>
	<p class="baukasten-new-tab-dialog__buttons">
		<button type="button" class="button button-primary" data-dialog-ok><?php esc_html_e( 'Save', 'baukasten-new-tab' ); ?></button>
		<button type="button" class="button" data-dialog-cancel><?php esc_html_e( 'Cancel', 'baukasten-new-tab' ); ?></button>
	</p>
</dialog>

<form method="post" action="<?php echo $baukasten_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_CLEAR_CACHE ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
	<?php submit_button( __( 'Empty the cache', 'baukasten-new-tab' ), 'secondary', 'submit', false ); ?>
	<span class="description"><?php esc_html_e( 'Forgets the Unsplash photo pool and the cached suggestions.', 'baukasten-new-tab' ); ?></span>
</form>
