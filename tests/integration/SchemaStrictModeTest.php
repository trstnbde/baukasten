<?php
/**
 * The custom tables install under a strict SQL mode, lose the zero-date
 * default of older versions, and record their schema version only once they
 * exist.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\ConsentBlockingEngine\Consent_Log;
use OwnPremises\TwoFactor\Challenges;

/**
 * Consent log and 2FA challenges.
 */
class SchemaStrictModeTest extends WP_UnitTestCase {

	/**
	 * Real tables, not the temporary ones the test case turns CREATE into:
	 * the point is what the server accepts.
	 */
	public function set_up(): void {
		parent::set_up();
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
	}

	/**
	 * Back to WordPress' own SQL mode and temporary tables.
	 */
	public function tear_down(): void {
		global $wpdb;

		$wpdb->set_sql_mode();
		add_filter( 'query', array( $this, '_create_temporary_tables' ) );
		add_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		parent::tear_down();
	}

	/**
	 * Both tables: class, datetime columns without a default.
	 *
	 * @return array<string, array{0: class-string, 1: string[]}> Cases.
	 */
	public static function tables(): array {
		return array(
			'consent log'    => array( Consent_Log::class, array( 'created_at' ) ),
			'2fa challenges' => array( Challenges::class, array( 'created_at', 'expires_at' ) ),
		);
	}

	/**
	 * Drops the table and forgets its version.
	 *
	 * @param class-string $cls Class with table() and OPTION_DB_VERSION.
	 * @return string Table name.
	 */
	private function reset( string $cls ): string {
		global $wpdb;

		$table = $cls::table();

		// A temporary table left by another test hides the real one of the same
		// name, and DROP takes the temporary one first: drop until none is left.
		$suppress = $wpdb->suppress_errors( true );
		for ( $i = 0; $i < 3 && $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) ); $i++ ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
		$wpdb->suppress_errors( $suppress );

		delete_option( $cls::OPTION_DB_VERSION );

		return $table;
	}

	/**
	 * Default of a column, null when there is none.
	 *
	 * @param string $table  Table name.
	 * @param string $column Column name.
	 * @return string|null Default.
	 */
	private function column_default( string $table, string $column ): ?string {
		global $wpdb;

		$row = $wpdb->get_row( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $column ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$this->assertNotNull( $row, "Column {$column} exists." );

		return $row->Default; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * Under STRICT_TRANS_TABLES and NO_ZERO_DATE the table is created and its
	 * version recorded.
	 *
	 * @dataProvider tables
	 *
	 * @param class-string $cls     Class.
	 * @param string[]     $columns Datetime columns.
	 */
	public function test_installs_under_strict_mode( string $cls, array $columns ): void {
		global $wpdb;

		$table = $this->reset( $cls );
		$wpdb->query( "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$this->assertTrue( $cls::install() );
		$this->assertSame( $cls::DB_VERSION, get_option( $cls::OPTION_DB_VERSION ) );

		foreach ( $columns as $column ) {
			$this->assertNull( $this->column_default( $table, $column ) );
		}

		$this->reset( $cls );
	}

	/**
	 * A table from before 1.1.1 loses its zero-date default on the upgrade.
	 *
	 * @dataProvider tables
	 *
	 * @param class-string $cls     Class.
	 * @param string[]     $columns Datetime columns.
	 */
	public function test_upgrade_drops_the_zero_date_default( string $cls, array $columns ): void {
		global $wpdb;

		$table = $this->reset( $cls );
		$wpdb->set_sql_mode();

		$definitions = implode(
			', ',
			array_map(
				static fn( string $column ): string => "{$column} datetime NOT NULL DEFAULT '0000-00-00 00:00:00'",
				$columns
			)
		);
		$wpdb->query( "CREATE TABLE {$table} ( id bigint(20) unsigned NOT NULL AUTO_INCREMENT, {$definitions}, PRIMARY KEY  (id) )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
		update_option( $cls::OPTION_DB_VERSION, '1.0.0' );

		$this->assertSame( '0000-00-00 00:00:00', $this->column_default( $table, $columns[0] ) );

		$cls::maybe_install();

		foreach ( $columns as $column ) {
			$this->assertNull( $this->column_default( $table, $column ) );
		}

		$this->assertSame( $cls::DB_VERSION, get_option( $cls::OPTION_DB_VERSION ) );
		$this->reset( $cls );
	}

	/**
	 * When the table is not created, no version is recorded, nothing is
	 * printed, and the next request tries again.
	 *
	 * @dataProvider tables
	 *
	 * @param class-string $cls Class.
	 */
	public function test_a_failed_install_records_no_version( string $cls ): void {
		$this->reset( $cls );
		add_filter( 'dbdelta_create_queries', '__return_empty_array' );

		ob_start();
		$this->assertFalse( $cls::install() );
		$this->assertSame( '', (string) ob_get_clean() );
		$this->assertFalse( get_option( $cls::OPTION_DB_VERSION ) );

		remove_filter( 'dbdelta_create_queries', '__return_empty_array' );
		$this->assertTrue( $cls::install() );
		$this->reset( $cls );
	}
}
