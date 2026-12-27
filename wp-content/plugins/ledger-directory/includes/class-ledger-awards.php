<?php
defined( 'ABSPATH' ) || exit;

/**
 * Awards are a custom post type, so editors write them like any other page.
 * Nominations are not posts. They go in their own table.
 */
class Ledger_Awards {

	const POST_TYPE = 'ledger_award';
	const CLOSES    = '_ledger_closes';

	public static function hooks(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ) );
		add_shortcode( 'ledger_nomination_form', array( __CLASS__, 'form' ) );
		add_action( 'admin_post_ledger_nominate', array( __CLASS__, 'handle_form' ) );
		add_action( 'admin_post_nopriv_ledger_nominate', array( __CLASS__, 'handle_form' ) );
	}

	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Awards', 'ledger-directory' ),
					'singular_name' => __( 'Award', 'ledger-directory' ),
					'add_new_item'  => __( 'Add award', 'ledger-directory' ),
					'edit_item'     => __( 'Edit award', 'ledger-directory' ),
				),
				'public'       => true,
				'has_archive'  => 'awards',
				'rewrite'      => array( 'slug' => 'awards' ),
				'menu_icon'    => 'dashicons-awards',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'excerpt' ),
			)
		);
	}

	public static function closing_date( int $award_id ): string {
		return (string) get_post_meta( $award_id, self::CLOSES, true );
	}

	/** Open means published and on or before its closing date. */
	public static function is_open( int $award_id ): bool {
		if ( self::POST_TYPE !== get_post_type( $award_id ) || 'publish' !== get_post_status( $award_id ) ) {
			return false;
		}
		$closes = self::closing_date( $award_id );
		return '' === $closes || $closes >= current_time( 'Y-m-d' );
	}

	public static function add_meta_box(): void {
		add_meta_box( 'ledger-closes', __( 'Nominations close', 'ledger-directory' ), array( __CLASS__, 'render_meta_box' ), null, 'side' );
	}

	public static function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'ledger_award_meta', 'ledger_award_nonce' );
		printf(
			'<label for="ledger_closes">%s</label><br><input type="date" id="ledger_closes" name="ledger_closes" value="%s">',
			esc_html__( 'Last day for nominations', 'ledger-directory' ),
			esc_attr( self::closing_date( $post->ID ) )
		);
	}

	public static function save_meta( int $post_id ): void {
		$nonce = sanitize_text_field( wp_unslash( $_POST['ledger_award_nonce'] ?? '' ) );
		if ( ! wp_verify_nonce( $nonce, 'ledger_award_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$date = sanitize_text_field( wp_unslash( $_POST['ledger_closes'] ?? '' ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			update_post_meta( $post_id, self::CLOSES, $date );
		} else {
			delete_post_meta( $post_id, self::CLOSES );
		}
	}

	/** [ledger_nomination_form] on an award page. */
	public static function form(): string {
		$award_id = get_the_ID();
		if ( ! $award_id || ! self::is_open( $award_id ) ) {
			return '<p class="ledger-note">' . esc_html__( 'Nominations for this award are closed.', 'ledger-directory' ) . '</p>';
		}
		ob_start();
		?>
		<form class="ledger-form" id="nominate" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php self::notice(); ?>
			<input type="hidden" name="action" value="ledger_nominate">
			<input type="hidden" name="award_id" value="<?php echo esc_attr( (string) $award_id ); ?>">
			<?php wp_nonce_field( 'ledger_nominate_' . $award_id, 'ledger_nonce' ); ?>
			<p class="ledger-trap" aria-hidden="true"><label>Leave this empty <input type="text" name="company_fax" tabindex="-1" autocomplete="off"></label></p>
			<p>
				<label for="ledger-business"><?php esc_html_e( 'Business', 'ledger-directory' ); ?></label>
				<select id="ledger-business" name="business_id" required>
					<option value=""><?php esc_html_e( 'Choose a business', 'ledger-directory' ); ?></option>
					<?php foreach ( Ledger_Businesses::options() as $business ) : ?>
						<option value="<?php echo esc_attr( $business['id'] ); ?>"><?php echo esc_html( $business['name'] . ', ' . $business['city'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="ledger-name"><?php esc_html_e( 'Your name', 'ledger-directory' ); ?></label>
				<input id="ledger-name" name="nominator_name" required maxlength="100" autocomplete="name">
			</p>
			<p>
				<label for="ledger-email"><?php esc_html_e( 'Your email', 'ledger-directory' ); ?></label>
				<input id="ledger-email" name="nominator_email" type="email" required maxlength="190" autocomplete="email">
			</p>
			<p>
				<label for="ledger-reason"><?php esc_html_e( 'Why should they win?', 'ledger-directory' ); ?></label>
				<textarea id="ledger-reason" name="reason" rows="5" required minlength="30" maxlength="1500"></textarea>
			</p>
			<button type="submit"><?php esc_html_e( 'Send nomination', 'ledger-directory' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}

	private static function messages(): array {
		return array(
			'sent'      => __( 'Nomination received. An editor will review it.', 'ledger-directory' ),
			'closed'    => __( 'Nominations for this award are closed.', 'ledger-directory' ),
			'business'  => __( 'Choose a business from the list.', 'ledger-directory' ),
			'person'    => __( 'Enter your name and a valid email address.', 'ledger-directory' ),
			'reason'    => __( 'Give a reason between 30 and 1,500 characters.', 'ledger-directory' ),
			'duplicate' => __( 'You have already nominated this business for this award.', 'ledger-directory' ),
			'database'  => __( 'Your nomination was not saved. Please try again.', 'ledger-directory' ),
			'expired'   => __( 'The form expired. Please send it again.', 'ledger-directory' ),
		);
	}

	private static function notice(): void {
		// Only a known code is shown, never text taken from the address bar.
		$code = sanitize_key( wp_unslash( $_GET['nomination'] ?? '' ) );
		$text = self::messages()[ $code ] ?? '';
		if ( $text ) {
			printf( '<p class="ledger-note %s" role="status">%s</p>', 'sent' === $code ? 'is-ok' : 'is-error', esc_html( $text ) );
		}
	}

	public static function handle_form(): void {
		$post     = wp_unslash( $_POST );
		$award_id = absint( $post['award_id'] ?? 0 );
		$nonce    = sanitize_text_field( $post['ledger_nonce'] ?? '' );

		if ( ! wp_verify_nonce( $nonce, 'ledger_nominate_' . $award_id ) ) {
			self::go_back( $award_id, 'expired' );
		}
		if ( ! empty( $post['company_fax'] ) ) {
			// A bot filled the hidden field. Say thanks and save nothing.
			self::go_back( $award_id, 'sent' );
		}
		$result = Ledger_Nominations::create( $post );
		self::go_back( $award_id, is_wp_error( $result ) ? $result->get_error_code() : 'sent' );
	}

	private static function go_back( int $award_id, string $code ): void {
		$url = self::POST_TYPE === get_post_type( $award_id ) ? get_permalink( $award_id ) : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'nomination', $code, $url ) . '#nominate' );
		exit;
	}
}
