<?php
defined( 'ABSPATH' ) || exit;

/**
 * [ledger_directory]: search form, results and page links. Works without JavaScript.
 */
class Ledger_Directory {

	public static function hooks(): void {
		add_shortcode( 'ledger_directory', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets(): void {
		wp_register_style( 'ledger-directory', plugins_url( 'assets/ledger.css', LEDGER_FILE ), array(), LEDGER_VERSION );
		$post = get_post();
		if ( is_singular( Ledger_Awards::POST_TYPE ) || ( is_singular() && $post && has_shortcode( $post->post_content, 'ledger_directory' ) ) ) {
			wp_enqueue_style( 'ledger-directory' );
		}
	}

	private static function param( string $key ): string {
		$value = wp_unslash( $_GET[ $key ] ?? '' );
		return is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, 100 ) : '';
	}

	public static function render(): string {
		$search   = self::param( 'dir_search' );
		$city     = self::param( 'dir_city' );
		$category = self::param( 'dir_category' );
		$results  = Ledger_Businesses::search(
			array(
				'search'   => $search,
				'city'     => $city,
				'category' => $category,
				'page'     => absint( self::param( 'dir_page' ) ),
			)
		);
		$base     = get_permalink();

		ob_start();
		?>
		<div class="ledger-directory" id="directory">
			<form class="ledger-search" method="get" action="<?php echo esc_url( $base ); ?>#directory">
				<p>
					<label for="dir-search"><?php esc_html_e( 'Name or keyword', 'ledger-directory' ); ?></label>
					<input id="dir-search" type="search" name="dir_search" value="<?php echo esc_attr( $search ); ?>">
				</p>
				<p>
					<label for="dir-city"><?php esc_html_e( 'City', 'ledger-directory' ); ?></label>
					<select id="dir-city" name="dir_city">
						<option value=""><?php esc_html_e( 'All cities', 'ledger-directory' ); ?></option>
						<?php foreach ( Ledger_Businesses::cities() as $option ) : ?>
							<option <?php selected( $city, $option ); ?>><?php echo esc_html( $option ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="dir-category"><?php esc_html_e( 'Category', 'ledger-directory' ); ?></label>
					<select id="dir-category" name="dir_category">
						<option value=""><?php esc_html_e( 'All categories', 'ledger-directory' ); ?></option>
						<?php foreach ( Ledger_Businesses::categories() as $option ) : ?>
							<option value="<?php echo esc_attr( $option['slug'] ); ?>" <?php selected( $category, $option['slug'] ); ?>>
								<?php echo esc_html( sprintf( '%s (%d)', $option['name'], $option['total'] ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
				<button type="submit"><?php esc_html_e( 'Search', 'ledger-directory' ); ?></button>
			</form>

			<p class="ledger-count" role="status">
				<?php
				/* translators: %d: number of businesses found */
				echo esc_html( sprintf( _n( '%d business found', '%d businesses found', $results['total'], 'ledger-directory' ), $results['total'] ) );
				?>
				<?php if ( $search || $city || $category ) : ?>
					<a href="<?php echo esc_url( $base ); ?>#directory"><?php esc_html_e( 'Clear search', 'ledger-directory' ); ?></a>
				<?php endif; ?>
			</p>

			<?php if ( ! $results['items'] ) : ?>
				<p class="ledger-note"><?php esc_html_e( 'No business matches that search. Try fewer words or another city.', 'ledger-directory' ); ?></p>
			<?php endif; ?>

			<ul class="ledger-list">
				<?php foreach ( $results['items'] as $item ) : ?>
					<li>
						<div>
							<h3><?php echo esc_html( $item['name'] ); ?></h3>
							<p><?php echo esc_html( $item['description'] ); ?></p>
							<?php if ( $item['website'] ) : ?>
								<a href="<?php echo esc_url( $item['website'] ); ?>" rel="nofollow noopener"><?php esc_html_e( 'Visit website', 'ledger-directory' ); ?></a>
							<?php endif; ?>
						</div>
						<dl>
							<div><dt><?php esc_html_e( 'City', 'ledger-directory' ); ?></dt><dd><?php echo esc_html( $item['city'] ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Category', 'ledger-directory' ); ?></dt><dd><?php echo esc_html( $item['category'] ); ?></dd></div>
							<?php if ( $item['founded'] ) : ?>
								<div><dt><?php esc_html_e( 'Founded', 'ledger-directory' ); ?></dt><dd><?php echo esc_html( $item['founded'] ); ?></dd></div>
							<?php endif; ?>
						</dl>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $results['pages'] > 1 ) : ?>
				<nav class="ledger-pages" aria-label="<?php esc_attr_e( 'Directory pages', 'ledger-directory' ); ?>">
					<?php
					$filters = array_filter(
						array(
							'dir_search'   => $search,
							'dir_city'     => $city,
							'dir_category' => $category,
						)
					);
					for ( $number = 1; $number <= $results['pages']; $number++ ) {
						$url = add_query_arg( array_map( 'rawurlencode', $filters + array( 'dir_page' => (string) $number ) ), $base );
						printf(
							'<a href="%s#directory"%s>%d</a>',
							esc_url( $url ),
							$number === $results['page'] ? ' aria-current="page"' : '',
							(int) $number
						);
					}
					?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
