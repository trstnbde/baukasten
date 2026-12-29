<?php
/**
 * Settings screen frame.
 *
 * @package OwnPremises
 *
 * @var array<string, array{title: string, render: callable}> $tabs    All tabs.
 * @var string                                                $current Id of the active tab.
 * @var array{0: string, 1: string}|null                      $notice  Notice from the last action, or a warning for a tab that does not exist.
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

?>
<div class="wrap ownpremises-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'OwnPremises - Privacy and Business Tools', 'ownpremises' ); ?></h1>
	<hr class="wp-header-end">

	<?php if ( null !== $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( in_array( $notice[0], array( 'error', 'warning' ), true ) ? $notice[0] : 'success' ); ?> is-dismissible">
			<p><?php echo esc_html( $notice[1] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( count( $tabs ) > 1 ) : ?>
		<nav class="nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'OwnPremises settings tabs', 'ownpremises' ); ?>">
			<?php foreach ( $tabs as $ownpremises_tab_id => $ownpremises_tab ) : ?>
				<a
					href="<?php echo esc_url( Admin::page_url( (string) $ownpremises_tab_id ) ); ?>"
					class="nav-tab<?php echo $ownpremises_tab_id === $current ? ' nav-tab-active' : ''; ?>"
					<?php echo $ownpremises_tab_id === $current ? ' aria-current="page"' : ''; ?>
				>
					<?php echo esc_html( (string) $ownpremises_tab['title'] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="ownpremises-tab-panel">
		<?php call_user_func( $tabs[ $current ]['render'] ); ?>
	</div>
</div>
