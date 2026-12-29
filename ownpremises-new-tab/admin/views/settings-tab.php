<?php
/**
 * New Tab Page tab.
 *
 * @package OwnPremises\NewTab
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

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

$ownpremises_nt_action = esc_url( admin_url( 'admin-post.php' ) );
$ownpremises_nt_data   = Settings_Tab::manager_data( (array) $settings['bar'] );
$ownpremises_nt_cv_tab = class_exists( '\OwnPremises\Admin' ) ? \OwnPremises\Admin::page_url( 'content-visibility' ) : '';

?>
<p class="ownpremises-intro">
	<?php esc_html_e( 'A page of the site that works as the start page of a browser: search with a choice of engines, a favourites bar, a greeting and a background. It is served without the theme and makes no request to a third party, except when the background is set to photos from Unsplash.', 'ownpremises-new-tab' ); ?>
</p>

<?php if ( ! $page instanceof \WP_Post ) : ?>
<div class="notice notice-info inline">
	<p><?php esc_html_e( 'No page is selected yet. Choose one below, or let this plugin create one.', 'ownpremises-new-tab' ); ?></p>
	<form method="post" action="<?php echo $ownpremises_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_CREATE_PAGE ); ?>" />
		<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
		<?php submit_button( __( 'Create page and select it', 'ownpremises-new-tab' ), 'secondary', 'submit', false ); ?>
		<span class="description">
			<?php
			printf(
				/* translators: %s: page slug. */
				esc_html__( 'Creates a published page called "New Tab" at /%s/, if that address is free.', 'ownpremises-new-tab' ),
				esc_html( Settings_Tab::PAGE_SLUG )
			);
			?>
		</span>
	</form>
</div>
<?php endif; ?>

<form method="post" action="<?php echo $ownpremises_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>" class="ownpremises-new-tab-form">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_SAVE ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>

	<h2><?php esc_html_e( 'Page', 'ownpremises-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-page"><?php esc_html_e( 'New tab page', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'page_id',
							'id'                => 'ownpremises-new-tab-page',
							'selected'          => (int) $page_id,
							'show_option_none'  => esc_html__( '— Select —', 'ownpremises-new-tab' ),
							'option_none_value' => '0',
							'post_status'       => 'publish',
						)
					);
					?>
					<?php if ( $page instanceof \WP_Post ) : ?>
						<a class="button" href="<?php echo esc_url( (string) get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the page', 'ownpremises-new-tab' ); ?></a>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'This page shows search, favourites and a greeting instead of its content. It cannot be the posts page. It may be the homepage.', 'ownpremises-new-tab' ); ?></p>
					<?php if ( $is_front ) : ?>
						<p class="description"><?php esc_html_e( 'This page is also the homepage, so the address of the site opens it.', 'ownpremises-new-tab' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Who can open it', 'ownpremises-new-tab' ); ?></th>
				<td>
					<?php if ( 0 >= $page_id ) : ?>
						<?php esc_html_e( 'Decided per page, with the public/private switch of Content Visibility.', 'ownpremises-new-tab' ); ?>
					<?php elseif ( $is_private ) : ?>
						<?php esc_html_e( 'Private: only logged-in users see it, everybody else is sent to the login screen.', 'ownpremises-new-tab' ); ?>
					<?php elseif ( $is_protected ) : ?>
						<?php esc_html_e( 'Password protected: visitors who are not signed in see only a password form until they enter the password. Signed-in users see the page without it.', 'ownpremises-new-tab' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Public: anybody with the address sees it.', 'ownpremises-new-tab' ); ?>
					<?php endif; ?>
					<p class="description">
						<?php esc_html_e( 'Switch it in the page editor, under Visibility. A public page shows its favourites to everybody — and favourites can give away addresses that are meant to stay private. A password protects them.', 'ownpremises-new-tab' ); ?>
						<?php if ( '' !== $ownpremises_nt_cv_tab ) : ?>
							<a href="<?php echo esc_url( $ownpremises_nt_cv_tab ); ?>"><?php esc_html_e( 'Content Visibility', 'ownpremises-new-tab' ); ?></a>
						<?php endif; ?>
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Greeting', 'ownpremises-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Show a greeting', 'ownpremises-new-tab' ); ?></th>
				<td>
					<label><input type="checkbox" name="greeting" value="1" <?php checked( ! empty( $settings['greeting'] ) ); ?> /> <?php esc_html_e( 'A line above the search box', 'ownpremises-new-tab' ); ?></label><br />
					<label><input type="checkbox" name="greeting_holidays" value="1" <?php checked( ! empty( $settings['greeting_holidays'] ) ); ?> /> <?php esc_html_e( 'On a holiday, in the week it falls in, show its own greeting', 'ownpremises-new-tab' ); ?></label>
					<p class="description"><?php esc_html_e( 'Carnival in Cologne, Easter, Eid al-Fitr, Europe Day, Eid al-Adha, Rosh Hashanah, Yom Kippur, German Unity Day, Christmas and New Year\'s Eve.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-greeting-custom"><?php esc_html_e( 'Greetings', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<textarea id="ownpremises-new-tab-greeting-custom" name="greeting_custom" rows="12" class="large-text" maxlength="30000"><?php echo esc_textarea( implode( "\n", Greetings::pool()['random'] ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One per line, picked at random. These are the built-in greetings: edit, add or delete lines. Clearing the field restores them.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Holiday greetings', 'ownpremises-new-tab' ); ?></th>
				<td>
					<?php
					$ownpremises_nt_holiday_names = array(
						'carnival_cologne' => __( 'Carnival in Cologne', 'ownpremises-new-tab' ),
						'easter'           => __( 'Easter', 'ownpremises-new-tab' ),
						'eid_al_fitr'      => __( 'Eid al-Fitr', 'ownpremises-new-tab' ),
						'europe_day'       => __( 'Europe Day', 'ownpremises-new-tab' ),
						'eid_al_adha'      => __( 'Eid al-Adha', 'ownpremises-new-tab' ),
						'rosh_hashanah'    => __( 'Rosh Hashanah', 'ownpremises-new-tab' ),
						'yom_kippur'       => __( 'Yom Kippur', 'ownpremises-new-tab' ),
						'german_unity'     => __( 'German Unity Day', 'ownpremises-new-tab' ),
						'christmas'        => __( 'Christmas', 'ownpremises-new-tab' ),
						'new_years_eve'    => __( 'New Year\'s Eve', 'ownpremises-new-tab' ),
					);
					$ownpremises_nt_holiday_texts = Greetings::pool()['holidays'];
					?>
					<table class="ownpremises-new-tab-holidays">
						<?php foreach ( $ownpremises_nt_holiday_names as $ownpremises_nt_key => $ownpremises_nt_name ) : ?>
						<tr>
							<th scope="row"><label for="ownpremises-new-tab-holiday-<?php echo esc_attr( $ownpremises_nt_key ); ?>"><?php echo esc_html( $ownpremises_nt_name ); ?></label></th>
							<td><input type="text" class="large-text" id="ownpremises-new-tab-holiday-<?php echo esc_attr( $ownpremises_nt_key ); ?>" name="greeting_holiday_texts[<?php echo esc_attr( $ownpremises_nt_key ); ?>]" value="<?php echo esc_attr( (string) ( $ownpremises_nt_holiday_texts[ $ownpremises_nt_key ] ?? '' ) ); ?>" maxlength="200" /></td>
						</tr>
						<?php endforeach; ?>
					</table>
					<p class="description"><?php esc_html_e( 'Shown in the week the holiday falls in. {hebrew_year}, {unity_years} and {next_year} are replaced by the year. Clearing a field restores the built-in greeting. Yom Kippur is a day of fasting: keep it respectful.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Search', 'ownpremises-new-tab' ); ?></h2>

	<p><?php esc_html_e( 'The menu in the search box offers the engines that are switched on; the choice is remembered per browser. Typing @ and a shortcut in front of the terms searches one engine once. {q} in an address stands for the search terms.', 'ownpremises-new-tab' ); ?></p>

	<table class="widefat striped ownpremises-new-tab-engines">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'On', 'ownpremises-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Default', 'ownpremises-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'ownpremises-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shortcut', 'ownpremises-new-tab' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Address', 'ownpremises-new-tab' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( (array) $settings['engines'] as $ownpremises_nt_id => $ownpremises_nt_engine ) : ?>
			<tr>
				<td><input type="checkbox" name="engines[<?php echo esc_attr( $ownpremises_nt_id ); ?>][enabled]" value="1" <?php checked( ! empty( $ownpremises_nt_engine['enabled'] ) ); ?> aria-label="<?php echo esc_attr( (string) $ownpremises_nt_engine['label'] ); ?>" /></td>
				<td><input type="radio" name="default_engine" value="<?php echo esc_attr( $ownpremises_nt_id ); ?>" <?php checked( $settings['default_engine'], $ownpremises_nt_id ); ?> aria-label="<?php echo esc_attr( (string) $ownpremises_nt_engine['label'] ); ?>" /></td>
				<td><input type="text" class="regular-text" name="engines[<?php echo esc_attr( $ownpremises_nt_id ); ?>][label]" value="<?php echo esc_attr( (string) $ownpremises_nt_engine['label'] ); ?>" maxlength="40" /></td>
				<td><input type="text" class="small-text" name="engines[<?php echo esc_attr( $ownpremises_nt_id ); ?>][shortcut]" value="<?php echo esc_attr( (string) $ownpremises_nt_engine['shortcut'] ); ?>" maxlength="8" /></td>
				<td><input type="url" class="large-text code" name="engines[<?php echo esc_attr( $ownpremises_nt_id ); ?>][template]" value="<?php echo esc_attr( (string) $ownpremises_nt_engine['template'] ); ?>" /></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Suggestions', 'ownpremises-new-tab' ); ?></th>
				<td>
					<?php esc_html_e( 'From Startpage, asked for by the server: Startpage sees what is typed, but not who typed it. Answers are cached for ten minutes.', 'ownpremises-new-tab' ); ?>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Background', 'ownpremises-new-tab' ); ?></h2>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Source', 'ownpremises-new-tab' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Source', 'ownpremises-new-tab' ); ?></legend>
						<label><input type="radio" name="background" value="media" <?php checked( $settings['background'], 'media' ); ?> /> <?php esc_html_e( 'Images from the media library', 'ownpremises-new-tab' ); ?></label><br />
						<label><input type="radio" name="background" value="unsplash" <?php checked( $settings['background'], 'unsplash' ); ?> /> <?php esc_html_e( 'Photos from the Unsplash API', 'ownpremises-new-tab' ); ?></label><br />
						<label><input type="radio" name="background" value="off" <?php checked( $settings['background'], 'off' ); ?> /> <?php esc_html_e( 'None, a gradient', 'ownpremises-new-tab' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Library images', 'ownpremises-new-tab' ); ?></th>
				<td>
					<div class="ownpremises-new-tab-media" data-ownpremises-new-tab-media>
						<input type="hidden" name="media_ids" value="<?php echo esc_attr( implode( ',', array_keys( $media ) ) ); ?>" />
						<ul class="ownpremises-new-tab-media__list">
							<?php foreach ( $media as $ownpremises_nt_media_id => $ownpremises_nt_thumb ) : ?>
							<li data-id="<?php echo esc_attr( (string) $ownpremises_nt_media_id ); ?>"><img src="<?php echo esc_url( $ownpremises_nt_thumb ); ?>" alt="" width="75" height="75" /></li>
							<?php endforeach; ?>
						</ul>
						<button type="button" class="button" data-ownpremises-new-tab-choose><?php esc_html_e( 'Choose images', 'ownpremises-new-tab' ); ?></button>
						<noscript><p class="description"><?php esc_html_e( 'Choosing images needs JavaScript.', 'ownpremises-new-tab' ); ?></p></noscript>
					</div>
					<p class="description">
						<?php esc_html_e( 'One is picked at random on every page load. Meant for photos downloaded from unsplash.com: the Unsplash License allows that and asks for no credit, but credit is welcome — write it into the image caption, which the page shows in its footer. An empty caption shows nothing.', 'ownpremises-new-tab' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-key"><?php esc_html_e( 'Unsplash access key', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<input type="password" class="regular-text code" id="ownpremises-new-tab-key" name="unsplash_key" value="" autocomplete="off" placeholder="<?php echo esc_attr( $has_key ? __( 'Stored — leave empty to keep it', 'ownpremises-new-tab' ) : '' ); ?>" />
					<?php if ( $has_key ) : ?>
						<label><input type="checkbox" name="unsplash_key_delete" value="1" /> <?php esc_html_e( 'Delete the stored key', 'ownpremises-new-tab' ); ?></label>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'The Access Key of an application at unsplash.com/developers. It stays on the server and never reaches a browser.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Privacy notice', 'ownpremises-new-tab' ); ?></th>
				<td>
					<p class="description"><strong><?php esc_html_e( 'Mention this in your privacy policy.', 'ownpremises-new-tab' ); ?></strong>
					<?php esc_html_e( 'With photos from Unsplash, every visitor\'s browser loads the photos directly from images.unsplash.com, as the Unsplash API guidelines require. That sends the visitor\'s IP address and browser details to Unsplash, Inc. (USA), without asking first. The API calls for the list of photos come from this server and carry only the access key. With photos from the media library or no photo, the page loads nothing from third parties.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-query"><?php esc_html_e( 'Unsplash search terms', 'ownpremises-new-tab' ); ?></label></th>
				<td><input type="text" class="regular-text" id="ownpremises-new-tab-query" name="unsplash_query" value="<?php echo esc_attr( (string) $settings['unsplash_query'] ); ?>" maxlength="100" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-orientation"><?php esc_html_e( 'Orientation', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<select id="ownpremises-new-tab-orientation" name="unsplash_orientation">
						<?php
						$ownpremises_nt_orientations = array(
							'landscape' => __( 'Landscape', 'ownpremises-new-tab' ),
							'portrait'  => __( 'Portrait', 'ownpremises-new-tab' ),
							'squarish'  => __( 'Square', 'ownpremises-new-tab' ),
							'any'       => __( 'Any', 'ownpremises-new-tab' ),
						);
						foreach ( $ownpremises_nt_orientations as $ownpremises_nt_value => $ownpremises_nt_name ) :
							?>
							<option value="<?php echo esc_attr( $ownpremises_nt_value ); ?>" <?php selected( $settings['unsplash_orientation'], $ownpremises_nt_value ); ?>><?php echo esc_html( $ownpremises_nt_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-app"><?php esc_html_e( 'Application name', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="ownpremises-new-tab-app" name="unsplash_app_name" value="<?php echo esc_attr( (string) $settings['unsplash_app_name'] ); ?>" placeholder="<?php echo esc_attr( Unsplash::app_name() ); ?>" />
					<p class="description"><?php esc_html_e( 'As registered at Unsplash; used as utm_source in the links to the photographer.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ownpremises-new-tab-interval"><?php esc_html_e( 'Change every', 'ownpremises-new-tab' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="ownpremises-new-tab-interval" name="interval" value="<?php echo esc_attr( (string) $settings['interval'] ); ?>" min="0" max="1440" step="1" />
					<?php esc_html_e( 'minutes', 'ownpremises-new-tab' ); ?>
					<p class="description"><?php esc_html_e( '0 changes the background only when the page is loaded. A hidden tab does not change.', 'ownpremises-new-tab' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Favourites', 'ownpremises-new-tab' ); ?></h2>

	<p><?php esc_html_e( 'The bar at the top. Links, groups that open from one button, and separator lines. What does not fit moves into the » menu. A link always shows the icon of its site, or its first letter. A link without a title gets the title of its page when you save.', 'ownpremises-new-tab' ); ?></p>

	<div class="ownpremises-new-tab-fav" data-ownpremises-new-tab-favorites>
		<noscript><p class="notice notice-warning inline"><?php esc_html_e( 'Editing the favourites needs JavaScript. What is saved stays as it is.', 'ownpremises-new-tab' ); ?></p></noscript>

		<div class="ownpremises-new-tab-fav__toolbar" role="toolbar" aria-label="<?php esc_attr_e( 'Favourites', 'ownpremises-new-tab' ); ?>">
			<button type="button" class="button" data-act="add-link"><span class="dashicons dashicons-star-empty" aria-hidden="true"></span> <?php esc_html_e( 'Add a favourite', 'ownpremises-new-tab' ); ?></button>
			<button type="button" class="button" data-act="add-group"><span class="dashicons dashicons-category" aria-hidden="true"></span> <?php esc_html_e( 'Add a group', 'ownpremises-new-tab' ); ?></button>
			<button type="button" class="button" data-act="add-separator"><span class="dashicons dashicons-minus" aria-hidden="true"></span> <?php esc_html_e( 'Add a separator', 'ownpremises-new-tab' ); ?></button>
			<span class="ownpremises-new-tab-fav__more">
				<button type="button" class="button" data-act="more" aria-haspopup="true" aria-expanded="false" aria-label="<?php esc_attr_e( 'More', 'ownpremises-new-tab' ); ?>"><span class="dashicons dashicons-ellipsis" aria-hidden="true"></span></button>
				<ul class="ownpremises-new-tab-fav__menu" data-menu hidden>
					<li><button type="button" class="button-link" data-act="sort"><?php esc_html_e( 'Sort by name', 'ownpremises-new-tab' ); ?></button></li>
				</ul>
			</span>
			<span class="ownpremises-new-tab-fav__status" data-status aria-live="polite"></span>
		</div>

		<div class="ownpremises-new-tab-fav__selection" data-selection hidden>
			<span data-selection-count></span>
			<label class="screen-reader-text" for="ownpremises-new-tab-move"><?php esc_html_e( 'Move to…', 'ownpremises-new-tab' ); ?></label>
			<select id="ownpremises-new-tab-move" data-move></select>
			<button type="button" class="button" data-act="delete-selected"><?php esc_html_e( 'Delete', 'ownpremises-new-tab' ); ?></button>
			<button type="button" class="button-link" data-act="clear-selection"><?php esc_html_e( 'Clear selection', 'ownpremises-new-tab' ); ?></button>
		</div>

		<div class="ownpremises-new-tab-fav__body">
			<nav class="ownpremises-new-tab-fav__tree" data-tree aria-label="<?php esc_attr_e( 'Groups', 'ownpremises-new-tab' ); ?>"></nav>
			<div class="ownpremises-new-tab-fav__pane">
				<h3 class="ownpremises-new-tab-fav__heading" data-heading></h3>
				<ul class="ownpremises-new-tab-fav__list" data-list></ul>
				<p class="ownpremises-new-tab-fav__empty description" data-empty hidden></p>
			</div>
		</div>

		<p class="description ownpremises-new-tab-fav__hint"><span data-unsaved hidden><strong><?php esc_html_e( 'Not saved yet.', 'ownpremises-new-tab' ); ?></strong> </span><?php esc_html_e( 'Drag the handle of a row to move it, also onto a group on the left. Without a mouse, press the arrow keys on the handle.', 'ownpremises-new-tab' ); ?></p>

		<script type="application/json" data-data>
		<?php echo wp_json_encode( $ownpremises_nt_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with every HTML-significant character escaped. ?>
		</script>

		<div data-serialized hidden>
			<?php
			// What is saved now, as fields: without JavaScript the tab saves it unchanged; the script replaces these on submit.
			foreach ( $ownpremises_nt_data['bar'] as $ownpremises_nt_i => $ownpremises_nt_entry ) {
				$ownpremises_nt_fields = array(
					'bar[' . $ownpremises_nt_i . '][type]' => $ownpremises_nt_entry['type'],
				);

				if ( 'group' === $ownpremises_nt_entry['type'] ) {
					$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][id]' ]         = $ownpremises_nt_entry['id'];
					$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][name]' ]       = $ownpremises_nt_entry['name'];
					$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][group_icon]' ] = (string) $ownpremises_nt_entry['icon'];

					foreach ( $ownpremises_nt_entry['links'] as $ownpremises_nt_j => $ownpremises_nt_member ) {
						$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][links][' . $ownpremises_nt_j . '][type]' ] = $ownpremises_nt_member['type'];

						if ( 'link' === $ownpremises_nt_member['type'] ) {
							$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][links][' . $ownpremises_nt_j . '][title]' ] = $ownpremises_nt_member['title'];
							$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][links][' . $ownpremises_nt_j . '][url]' ]   = $ownpremises_nt_member['url'];
						}
					}
				} elseif ( 'link' === $ownpremises_nt_entry['type'] ) {
					$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][title]' ] = $ownpremises_nt_entry['title'];
					$ownpremises_nt_fields[ 'bar[' . $ownpremises_nt_i . '][url]' ]   = $ownpremises_nt_entry['url'];
				}

				foreach ( $ownpremises_nt_fields as $ownpremises_nt_name => $ownpremises_nt_value ) {
					printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $ownpremises_nt_name ), esc_attr( (string) $ownpremises_nt_value ) );
				}
			}
			?>
		</div>
	</div>

	<p class="submit">
		<?php submit_button( __( 'Save settings', 'ownpremises-new-tab' ), 'primary', 'submit', false ); ?>
		<?php submit_button( __( 'Save and test the Unsplash connection', 'ownpremises-new-tab' ), 'secondary', 'test_unsplash', false ); ?>
	</p>
</form>

<?php // The dialogs sit outside the form: their fields are not part of what is saved. ?>
<dialog class="ownpremises-new-tab-dialog" data-dialog="link" aria-labelledby="ownpremises-new-tab-dialog-link">
	<h2 id="ownpremises-new-tab-dialog-link" data-dialog-title></h2>
	<p>
		<label for="ownpremises-new-tab-link-title"><?php esc_html_e( 'Name', 'ownpremises-new-tab' ); ?></label>
		<input type="text" class="large-text" id="ownpremises-new-tab-link-title" data-field="title" maxlength="60" autocomplete="off" />
		<span class="description"><?php esc_html_e( 'May stay empty: the title of the page is filled in when you save.', 'ownpremises-new-tab' ); ?></span>
	</p>
	<p>
		<label for="ownpremises-new-tab-link-url"><?php esc_html_e( 'Address', 'ownpremises-new-tab' ); ?></label>
		<input type="text" class="large-text code" id="ownpremises-new-tab-link-url" data-field="url" inputmode="url" placeholder="https://" autocomplete="off" />
		<span class="ownpremises-new-tab-dialog__error" data-error role="alert" hidden></span>
	</p>
	<p class="ownpremises-new-tab-dialog__buttons">
		<button type="button" class="button button-primary" data-dialog-ok><?php esc_html_e( 'Save', 'ownpremises-new-tab' ); ?></button>
		<button type="button" class="button" data-dialog-cancel><?php esc_html_e( 'Cancel', 'ownpremises-new-tab' ); ?></button>
	</p>
</dialog>

<dialog class="ownpremises-new-tab-dialog" data-dialog="group" aria-labelledby="ownpremises-new-tab-dialog-group">
	<h2 id="ownpremises-new-tab-dialog-group" data-dialog-title></h2>
	<p>
		<label for="ownpremises-new-tab-group-name"><?php esc_html_e( 'Name', 'ownpremises-new-tab' ); ?></label>
		<input type="text" class="large-text" id="ownpremises-new-tab-group-name" data-field="name" maxlength="<?php echo esc_attr( (string) Settings::MAX_GROUP_NAME ); ?>" autocomplete="off" />
	</p>
	<p class="ownpremises-new-tab-dialog__icon">
		<span class="ownpremises-new-tab-icon" data-icon-preview></span>
		<button type="button" class="button" data-icon-choose><?php esc_html_e( 'Own image', 'ownpremises-new-tab' ); ?></button>
		<button type="button" class="button" data-icon-reset><?php esc_html_e( 'Standard icon', 'ownpremises-new-tab' ); ?></button>
	</p>
	<p class="ownpremises-new-tab-dialog__buttons">
		<button type="button" class="button button-primary" data-dialog-ok><?php esc_html_e( 'Save', 'ownpremises-new-tab' ); ?></button>
		<button type="button" class="button" data-dialog-cancel><?php esc_html_e( 'Cancel', 'ownpremises-new-tab' ); ?></button>
	</p>
</dialog>

<form method="post" action="<?php echo $ownpremises_nt_action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Settings_Tab::ACTION_CLEAR_CACHE ); ?>" />
	<?php wp_nonce_field( Settings_Tab::NONCE ); ?>
	<?php submit_button( __( 'Empty the cache', 'ownpremises-new-tab' ), 'secondary', 'submit', false ); ?>
	<span class="description"><?php esc_html_e( 'Forgets the Unsplash photo pool and the cached suggestions.', 'ownpremises-new-tab' ); ?></span>
</form>
